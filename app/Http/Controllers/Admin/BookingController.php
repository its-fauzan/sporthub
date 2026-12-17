<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Booking,Court};
use App\Services\{BookingService,BookingManagementService};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $data=$request->validate(['search'=>'nullable|string|max:100','status'=>'nullable|in:pending,confirmed,completed,cancelled,expired','source'=>'nullable|in:online,offline','date'=>'nullable|date_format:Y-m-d']);
        $bookings=Booking::with('court','payment')
            ->when(filled($data['search']??null),fn($q)=>$q->where(fn($q)=>$q->where('booking_code','like','%'.$data['search'].'%')->orWhere('customer_name','like','%'.$data['search'].'%')->orWhereHas('court',fn($q)=>$q->where('name','like','%'.$data['search'].'%'))))
            ->when(filled($data['status']??null),fn($q)=>$q->where('status',$data['status']))
            ->when(filled($data['source']??null),fn($q)=>$q->where('source',$data['source']))
            ->when(filled($data['date']??null),fn($q)=>$q->where('booking_date',$data['date']))
            ->latest('id')->paginate(10)->withQueryString();
        return view('bookings.index',['bookings'=>$bookings,'admin'=>true]);
    }
    public function create(Request $request,BookingService $service)
    {
        if ($request->filled('court_id')) {
            $schedule=$request->validate(BookingService::scheduleRules());
            $court=Court::findOrFail($schedule['court_id']);
            try { $quote=$service->quote($court,$schedule,true); }
            catch (ValidationException $e) { return redirect()->route('admin.bookings.create')->withErrors($e->errors())->withInput(); }
            return view('customer.checkout',['court'=>$court,'quote'=>$quote,'schedule'=>$schedule,'manual'=>true]);
        }
        return view('admin.bookings.create',['courts'=>Court::where('is_active',true)->orderBy('name')->get()]);
    }
    public function store(Request $request,BookingService $service)
    {
        $booking=$service->create($request->user(),$request->validate(BookingService::checkoutRules(true)),true);
        return redirect()->route('admin.bookings.show',$booking)->with('success','Reservasi manual berhasil dibuat.');
    }
    public function show(Booking $booking)
    {
        return view('bookings.show',['booking'=>$booking->load('court','payment','bookingEquipment.equipment'),'admin'=>true]);
    }
    public function action(Request $request,Booking $booking,string $action,BookingManagementService $service)
    {
        $data=match($action){
            'pay'=>$request->validate(['payment_method'=>'required|in:cash,bank_transfer']),
            'refund'=>$request->validate(['refund_notes'=>'required|string|max:500','refund_confirmed'=>'accepted|required']),
            default=>[],
        };
        try {
            $service->action($booking,$request->user(),$action,$data);
            return back()->with('success','Tindakan berhasil diproses.');
        } catch(ValidationException $e) { throw $e; }
        catch(Throwable $e) { report($e); return back()->with('error','Tindakan belum dapat diselesaikan.'); }
    }
}
