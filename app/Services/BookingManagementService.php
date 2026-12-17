<?php
namespace App\Services;

use App\Models\{Booking,User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingManagementService
{
    public function __construct(private MidtransService $midtrans) {}

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['booking'=>$message]);
    }

    public function action(Booking $booking,User $admin,string $action,array $data=[]): void
    {
        abort_unless($admin->isAdmin(),403);
        if ($action==='refresh') {
            abort_unless($booking->source==='online',403);
            $this->midtrans->sync($booking);
            return;
        }
        if ($action==='cancel' && $booking->source==='online' && $booking->status==='pending') {
            $this->midtrans->sync($booking,true);
            if (!in_array($booking->fresh()->status,['cancelled','expired'])) $this->reject('Pembatalan belum dapat dipastikan.');
            return;
        }
        DB::transaction(function () use ($booking,$admin,$action,$data) {
            $booking=Booking::lockForUpdate()->findOrFail($booking->id);
            $payment=$booking->payment()->lockForUpdate()->firstOrFail();
            $start=CarbonImmutable::parse($booking->booking_date->toDateString().' '.$booking->start_time);
            $end=CarbonImmutable::parse($booking->booking_date->toDateString().' '.$booking->end_time);
            switch ($action) {
                case 'pay':
                    if ($booking->source!=='offline' || $booking->status!=='confirmed' || $payment->payment_type!=='manual' || $payment->status!=='unpaid') $this->reject('Pembayaran tidak dapat dicatat secara manual.');
                    $payment->update(['status'=>'paid','payment_method'=>$data['payment_method'],'paid_at'=>now(),'received_by'=>$admin->id]);
                    break;
                case 'complete':
                    if ($booking->status!=='confirmed' || $payment->status!=='paid' || $end->isFuture()) $this->reject('Reservasi harus lunas dan waktu bermain telah berakhir.');
                    $booking->update(['status'=>'completed']);
                    break;
                case 'cancel':
                    if ($booking->status!=='confirmed' || ($payment->status!=='paid' && !($payment->payment_type==='manual' && $payment->status==='unpaid'))) $this->reject('Reservasi tidak dapat dibatalkan.');
                    if (!$start->isFuture()) $this->reject('Reservasi tidak dapat dibatalkan setelah waktu mulai.');
                    $booking->update(['status'=>'cancelled']);
                    if ($payment->status==='unpaid') $payment->update(['status'=>'cancelled']);
                    break;
                case 'refund':
                    if (!in_array($booking->status,['cancelled','expired']) || $payment->status!=='paid' || $payment->refunded_at || $payment->refund_amount>0) $this->reject('Refund tidak dapat dicatat.');
                    $payment->update(['refund_amount'=>$payment->amount,'refunded_at'=>now(),'refund_notes'=>$data['refund_notes']]);
                    break;
                default: abort(404);
            }
        });
    }
}
