<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentController extends Controller
{
    private function owner(Request $request,Booking $booking): void
    {
        abort_unless((int)$booking->user_id===(int)$request->user()->id && $booking->source==='online',404);
    }
    public function token(Request $request,Booking $booking,MidtransService $midtrans)
    {
        $this->owner($request,$booking);
        try { return response()->json(['snap_token'=>$midtrans->token($booking)])->header('Cache-Control','no-store'); }
        catch (ValidationException $e) { throw $e; }
        catch (Throwable $e) { report($e); return response()->json(['message'=>'Midtrans belum dapat dihubungi. Coba kembali.'],503); }
    }
    public function refresh(Request $request,Booking $booking,MidtransService $midtrans)
    {
        $this->owner($request,$booking);
        try { $midtrans->sync($booking); return back()->with('success','Status pembayaran telah diperiksa.'); }
        catch (Throwable $e) { report($e); return back()->with('error','Status pembayaran belum dapat dipastikan.'); }
    }
    public function cancel(Request $request,Booking $booking,MidtransService $midtrans)
    {
        $this->owner($request,$booking);
        abort_unless($booking->status==='pending',409);
        try {
            $midtrans->sync($booking,true);
            return in_array($booking->fresh()->status,['cancelled','expired'])
                ? back()->with('success','Reservasi telah ditutup.')
                : back()->with('error','Reservasi belum dapat dibatalkan.');
        } catch(Throwable $e) { report($e); return back()->with('error','Pembatalan belum dapat dipastikan.'); }
    }
}
