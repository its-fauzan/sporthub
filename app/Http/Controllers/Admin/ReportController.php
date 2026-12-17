<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Booking,Court,User};
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function dashboard(ReportService $service)
    {
        $today=now()->toDateString();
        $weekly=$service->financial(now()->subDays(6)->toDateString(),$today);
        $stats=['Penerimaan Hari Ini'=>'Rp'.number_format(end($weekly['daily'])['gross'],0,',','.'),'Reservasi Hari Ini'=>Booking::where('booking_date',$today)->whereIn('status',['pending','confirmed','completed'])->count(),'Lapangan Aktif'=>Court::where('is_active',true)->count(),'Pelanggan Terdaftar'=>User::where('role','customer')->count()];
        $bookings=Booking::with('court','payment')->latest('id')->take(5)->get();
        return view('admin.dashboard',compact('stats','weekly','bookings')+['admin'=>true]);
    }
    public function index(Request $request,ReportService $service)
    {
        $request->merge(['start_date'=>$request->input('start_date',now()->startOfMonth()->toDateString()),'end_date'=>$request->input('end_date',now()->toDateString())]);
        $data=$request->validate(['start_date'=>'required|date_format:Y-m-d','end_date'=>'required|date_format:Y-m-d|after_or_equal:start_date']);
        $start=$data['start_date'];$end=$data['end_date'];
        if (CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end))>365) throw ValidationException::withMessages(['end_date'=>'Maksimal 366 hari.']);
        return view('admin.reports',['start'=>$start,'end'=>$end,'financial'=>$service->financial($start,$end),'summary'=>$service->bookingSummary($start,$end)]);
    }
}
