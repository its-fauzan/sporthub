<?php
namespace App\Services;

use App\Models\{Booking,Payment};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function financial(string $start,string $end): array
    {
        $first=CarbonImmutable::parse($start)->startOfDay();
        $last=CarbonImmutable::parse($end)->startOfDay();
        $exclusive=$last->addDay();
        $paid=DB::table('payments')->join('bookings','bookings.id','=','payments.booking_id')
            ->where('payments.status','paid')->where('paid_at','>=',$first)->where('paid_at','<',$exclusive)
            ->selectRaw('DATE(paid_at) as day, COUNT(*) as count, SUM(amount) as gross, SUM(court_subtotal) as court, SUM(equipment_subtotal) as equipment')
            ->groupByRaw('DATE(paid_at)')->get()->keyBy('day');
        $refunds=Payment::where('status','paid')->where('refund_amount','>',0)->where('refunded_at','>=',$first)->where('refunded_at','<',$exclusive)
            ->selectRaw('DATE(refunded_at) as day, SUM(refund_amount) as refund')->groupByRaw('DATE(refunded_at)')->get()->keyBy('day');
        $daily=[];
        for($day=$first;$day->lte($last);$day=$day->addDay()){
            $key=$day->toDateString();$row=$paid->get($key);$refund=(int)($refunds->get($key)->refund??0);$gross=(int)($row->gross??0);
            $daily[]=['date'=>$key,'count'=>(int)($row->count??0),'gross'=>$gross,'court'=>(int)($row->court??0),'equipment'=>(int)($row->equipment??0),'refund'=>$refund,'net'=>$gross-$refund];
        }
        $result=['daily'=>$daily];foreach(['count','gross','court','equipment','refund','net'] as $key)$result[$key]=array_sum(array_column($daily,$key));
        return $result;
    }
    public function bookingSummary(string $start,string $end): array
    {
        $query=Booking::whereBetween('booking_date',[$start,$end]);
        $statuses=(clone $query)->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count','status');
        $sources=(clone $query)->selectRaw('source, COUNT(*) as count')->groupBy('source')->pluck('count','source');
        $result=['total'=>$query->count()];
        foreach(['pending','confirmed','completed','cancelled','expired'] as $s)$result[$s]=(int)$statuses->get($s,0);
        foreach(['online','offline'] as $s)$result[$s]=(int)$sources->get($s,0);
        return $result;
    }
}
