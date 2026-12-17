<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\{Court,SportCategory};
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    public function index(Request $request)
    {
        $data=$request->validate(['search'=>'nullable|string|max:100','category'=>'nullable|integer|exists:sport_categories,id','type'=>'nullable|in:indoor,outdoor']);
        $courts=Court::with('sportCategory')->where('is_active',true)
            ->when(filled($data['search']??null),fn($q)=>$q->where('name','like','%'.$data['search'].'%'))
            ->when(filled($data['category']??null),fn($q)=>$q->where('sport_category_id',$data['category']))
            ->when(filled($data['type']??null),fn($q)=>$q->where('type',$data['type']))
            ->orderBy('name')->paginate(12)->withQueryString();
        $categories=SportCategory::orderBy('name')->get();
        return view('customer.courts.index',compact('courts','categories'));
    }
    public function show(Court $court)
    {
        abort_unless($court->is_active,404);
        return view('customer.courts.show',['court'=>$court->load('sportCategory','facilities')]);
    }
    public function availability(Request $request,Court $court,AvailabilityService $service)
    {
        abort_unless($court->is_active,404);
        $data=$request->validate(['date'=>'required|date_format:Y-m-d|after_or_equal:today']);
        return response()->json(['court_id'=>$court->id,'price_per_hour'=>$court->price_per_hour,'slots'=>$service->slots($court,$data['date'])])->header('Cache-Control','no-store');
    }
}
