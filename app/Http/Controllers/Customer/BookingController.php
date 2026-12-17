<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\{Booking,Court};
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function checkout(Request $request,BookingService $service)
    {
        $schedule=$request->validate(BookingService::scheduleRules());
        $court=Court::findOrFail($schedule['court_id']);
        try { $quote=$service->quote($court,$schedule); }
        catch (ValidationException $e) { return redirect()->route('courts.show',$court)->withErrors($e->errors()); }
        return view('customer.checkout',['court'=>$court,'schedule'=>$schedule,'quote'=>$quote,'manual'=>false]);
    }
    public function store(Request $request,BookingService $service)
    {
        $booking=$service->create($request->user(),$request->validate(BookingService::checkoutRules()));
        return redirect()->route('customer.bookings.show',$booking->booking_code)->with('success','Reservasi berhasil dibuat.');
    }
    public function index(Request $request)
    {
        $data=$request->validate(['search'=>'nullable|string|max:100','status'=>'nullable|in:pending,confirmed,completed,cancelled,expired']);
        $bookings=$request->user()->bookings()->with('court','payment')
            ->when(filled($data['search']??null),fn($q)=>$q->where(fn($q)=>$q->where('booking_code','like','%'.$data['search'].'%')->orWhereHas('court',fn($q)=>$q->where('name','like','%'.$data['search'].'%'))))
            ->when(filled($data['status']??null),fn($q)=>$q->where('status',$data['status']))->latest('id')->paginate(10)->withQueryString();
        return view('bookings.index',['bookings'=>$bookings,'admin'=>false]);
    }
    public function show(Request $request,Booking $booking)
    {
        abort_unless((int)$booking->user_id===(int)$request->user()->id,404);
        return view('bookings.show',['booking'=>$booking->load('court','payment','bookingEquipment.equipment'),'admin'=>false]);
    }
}
