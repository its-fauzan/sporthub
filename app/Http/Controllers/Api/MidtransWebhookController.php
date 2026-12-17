<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Throwable;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request,MidtransService $midtrans)
    {
        $data=$request->validate(['order_id'=>'required|string|max:100','status_code'=>'required|string|max:10','gross_amount'=>'required|string|max:30','signature_key'=>'required|string|max:128']);
        $key=config('midtrans.server_key');
        abort_unless($key,503);
        $signature=hash('sha512',$data['order_id'].$data['status_code'].$data['gross_amount'].$key);
        abort_unless(hash_equals($signature,$data['signature_key']),403);
        $payment=Payment::with('booking')->where('payment_type','midtrans')->where('order_id',$data['order_id'])->first();
        if (!$payment) return response()->json(['message'=>'Order not registered']);
        try { $midtrans->sync($payment->booking); return response()->json(['message'=>'Notification processed']); }
        catch(Throwable $e) { report($e); return response()->json(['message'=>'Notification processing failed'],503); }
    }
}
