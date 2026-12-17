<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Court,Payment,User};
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function payments(Request $request)
    {
        $data=$request->validate(['search'=>'nullable|string|max:100','status'=>'nullable|in:unpaid,pending,paid,failed,expired,cancelled','type'=>'nullable|in:midtrans,manual']);
        $payments=Payment::with('booking.court')
            ->when(filled($data['search']??null),fn($q)=>$q->whereHas('booking',fn($q)=>$q->where('booking_code','like','%'.$data['search'].'%')->orWhere('customer_name','like','%'.$data['search'].'%')))
            ->when(filled($data['status']??null),fn($q)=>$q->where('status',$data['status']))
            ->when(filled($data['type']??null),fn($q)=>$q->where('payment_type',$data['type']))
            ->latest('id')->paginate(10)->withQueryString();
        return view('admin.payments',compact('payments'));
    }
    public function customers(Request $request)
    {
        $search=$request->validate(['search'=>'nullable|string|max:100'])['search']??'';
        $customers=User::where('role','customer')->withCount('bookings')->when($search,fn($q)=>$q->where(fn($q)=>$q->where('name','like',"%{$search}%")->orWhere('email','like',"%{$search}%")->orWhere('phone','like',"%{$search}%")))->latest('id')->paginate(10)->withQueryString();
        return view('admin.customers',compact('customers'));
    }
    public function customer(User $customer)
    {
        abort_unless($customer->isCustomer(),404);
        $bookings=$customer->bookings()->with('court','payment')->latest('id')->paginate(10);
        return view('admin.customer',compact('customer','bookings')+['admin'=>true]);
    }
    public function schedules(Request $request)
    {
        $data=$request->validate(['date'=>'nullable|date_format:Y-m-d','search'=>'nullable|string|max:100']);
        $date=$data['date']??now()->toDateString();
        $courts=Court::with([
            'bookings'=>fn($q)=>$q->where('booking_date',$date)->whereIn('status',['pending','confirmed','completed']),
            'blockedSchedules'=>fn($q)=>$q->where('date',$date)
        ])->when(filled($data['search']??null),fn($q)=>$q->where('name','like','%'.$data['search'].'%'))->orderBy('name')->get();
        $schedule=$courts->map(function ($court) use ($date) {
            $slots=[];
            for ($hour=(int)substr($court->opening_time,0,2);$hour<(int)substr($court->closing_time,0,2);$hour++) {
                $start=sprintf('%02d:00:00',$hour); $end=sprintf('%02d:00:00',$hour+1);
                $overlap=fn($item)=>substr($item->start_time,0,5)<substr($end,0,5) && substr($item->end_time,0,5)>substr($start,0,5);
                $booking=$court->bookings->first($overlap); $block=$court->blockedSchedules->first($overlap);
                $status=match(true){$booking!==null=>$booking->status,$block!==null=>'blocked',!$court->is_active=>'inactive',$date.' '.$start<=now()->format('Y-m-d H:i:s')=>'past',default=>'available'};
                $slots[]=['start'=>substr($start,0,5),'end'=>substr($end,0,5),'status'=>$status,'booking'=>$booking,'block'=>$block];
            }
            return ['court'=>$court,'slots'=>$slots];
        });
        return view('admin.schedules',compact('schedule','date'));
    }
}
