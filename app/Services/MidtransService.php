<?php
namespace App\Services;

use App\Models\{Booking,Payment};
use Illuminate\Support\Facades\{DB,Http,Log};
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MidtransService
{
    private function client()
    {
        $key=config('midtrans.server_key');
        if (!$key) throw new RuntimeException('Server Key Midtrans belum tersedia.');
        return Http::withBasicAuth($key,'')->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }

    private function snapUrl(): string
    {
        return config('midtrans.is_production')?'https://app.midtrans.com/snap/v1':'https://app.sandbox.midtrans.com/snap/v1';
    }

    private function coreUrl(string $order,string $action): string
    {
        return (config('midtrans.is_production')?'https://api.midtrans.com/v2/':'https://api.sandbox.midtrans.com/v2/').rawurlencode($order).'/'.$action;
    }

    private function payable(Booking $booking,Payment $payment): void
    {
        if ($booking->source!=='online' || $booking->status!=='pending' || $payment->payment_type!=='midtrans'
            || !in_array($payment->status,['unpaid','pending']) || !$booking->expires_at?->isFuture()) {
            throw ValidationException::withMessages(['payment'=>'Reservasi tidak dapat dibayar.']);
        }
    }

    public function token(Booking $booking): string
    {
        // Persist the attempt marker before remote I/O. A timeout can leave a remote session.
        DB::transaction(function () use ($booking) {
            $locked=Booking::lockForUpdate()->findOrFail($booking->id);
            $payment=$locked->payment()->lockForUpdate()->firstOrFail();
            $this->payable($locked,$payment);
            if ($payment->status==='unpaid') $payment->update(['status'=>'pending']);
        });
        return DB::transaction(function () use ($booking) {
            $locked=Booking::lockForUpdate()->findOrFail($booking->id);
            $payment=$locked->payment()->lockForUpdate()->firstOrFail();
            $this->payable($locked,$payment);
            if ($payment->snap_token) return $payment->snap_token;
            $response=$this->client()->post($this->snapUrl().'/transactions',[
                'transaction_details'=>['order_id'=>$payment->order_id,'gross_amount'=>$payment->amount],
                'customer_details'=>['first_name'=>$locked->customer_name,'email'=>$locked->user->email,'phone'=>$locked->customer_phone],
                'enabled_payments'=>['bca_va','bni_va'],
                'expiry'=>['start_time'=>$locked->expires_at->copy()->subMinutes(15)->format('Y-m-d H:i:s O'),'unit'=>'minute','duration'=>15],
            ])->throw();
            $token=$response->json('token');
            if (!is_string($token) || !$token) throw new RuntimeException('Snap Token tidak tersedia.');
            $payment->update(['snap_token'=>$token]);
            return $token;
        });
    }

    private function status(Payment $payment): ?array
    {
        $response=$this->client()->get($this->coreUrl($payment->order_id,'status'));
        $data=$response->json();
        if (is_array($data) && (string)($data['status_code']??'')==='404' && ($response->successful()||$response->status()===404)) return null;
        $response->throw();
        if (!is_array($data) || empty($data['transaction_status'])) throw new RuntimeException('Respons status Midtrans tidak valid.');
        $amount=(string)($data['gross_amount']??'');
        if (($data['order_id']??null)!==$payment->order_id || !preg_match('/^\d+(?:\.0+)?$/',$amount)
            || explode('.',$amount)[0] !== (string)$payment->amount || ($data['currency']??'IDR')!=='IDR') {
            throw new RuntimeException('Order ID atau nominal Midtrans tidak sesuai.');
        }
        return $data;
    }

    private function finish(Booking $booking,Payment $payment,string $status): void
    {
        $payment->update(['status'=>$status]);
        $booking->update(['status'=>$status]);
    }

    private function apply(Booking $booking,Payment $payment,array $remote): void
    {
        $status=$remote['transaction_status'];
        $details=array_filter(['transaction_id'=>$remote['transaction_id']??null,'payment_method'=>$remote['payment_type']??null],fn($v)=>$v!==null);
        if ($status==='settlement' || ($status==='capture' && ($remote['fraud_status']??null)==='accept')) {
            $payment->update($details+['status'=>'paid','paid_at'=>$payment->paid_at??now()]);
            if ($booking->status==='pending') $booking->update(['status'=>'confirmed']);
            elseif (in_array($booking->status,['cancelled','expired'])) Log::critical('Late payment requires manual refund',['booking_id'=>$booking->id]);
            return;
        }
        if ($booking->status!=='pending') return;
        $payment->update($details);
        if ($status==='pending') $payment->update(['status'=>'pending']);
        elseif ($status==='expire') $this->finish($booking,$payment,'expired');
        elseif ($status==='cancel') $this->finish($booking,$payment,'cancelled');
        // Deny/failure may still permit a retry; never release just for those responses.
    }

    public function sync(Booking $booking,bool $cancel=false): void
    {
        DB::transaction(function () use ($booking,$cancel) {
            $booking=Booking::lockForUpdate()->findOrFail($booking->id);
            $payment=$booking->payment()->lockForUpdate()->firstOrFail();
            if ($payment->payment_type!=='midtrans' || $payment->status==='paid') return;
            $closing=$cancel || ($booking->expires_at && !$booking->expires_at->isFuture());
            // No token attempt has ever been made. The lock excludes starting one concurrently.
            if ($payment->status==='unpaid' && !$payment->snap_token && $booking->status==='pending') {
                if ($closing) $this->finish($booking,$payment,$cancel?'cancelled':'expired');
                return;
            }
            $remote=$this->status($payment);
            if ($remote) $this->apply($booking,$payment,$remote);
            if (!$closing || $booking->status!=='pending') return;
            if (!$remote) {
                if (!$payment->snap_token) {
                    Log::warning('Unknown Snap issuance; hold retained',['booking_id'=>$booking->id]);
                    return;
                }
                $response=$this->client()->post($this->snapUrl().'/transactions/'.rawurlencode($payment->snap_token).'/cancel');
                $closed=($response->successful() && $response->json('canceled_at')) || in_array('token already canceled',(array)$response->json('error_messages',[]),true);
                $remote=$this->status($payment);
                if (!$remote) {
                    if ($closed) $this->finish($booking,$payment,$cancel?'cancelled':'expired');
                    return;
                }
                $this->apply($booking,$payment,$remote);
            }
            if ($booking->status==='pending' && $remote['transaction_status']==='pending') {
                $this->client()->post($this->coreUrl($payment->order_id,$cancel?'cancel':'expire'))->throw();
                if ($latest=$this->status($payment)) $this->apply($booking,$payment,$latest);
            }
        });
    }
}
