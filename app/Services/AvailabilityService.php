<?php
namespace App\Services;

use App\Models\Court;
use Carbon\CarbonImmutable;

class AvailabilityService
{
    public function slots(Court $court,string $date,bool $manual=false): array
    {
        $open = CarbonImmutable::parse($date.' '.$court->opening_time);
        $close = CarbonImmutable::parse($date.' '.$court->closing_time);
        $now = CarbonImmutable::now();
        $bookings = $court->bookings()->where('booking_date',$date)->whereIn('status',['pending','confirmed'])->get();
        $blocks = $court->blockedSchedules()->where('date',$date)->get();
        $slots = [];
        for ($time=$open; $time->addHour()->lte($close); $time=$time->addHour()) {
            $start=$time->format('H:i:s'); $end=$time->addHour()->format('H:i:s');
            $overlap=fn($row)=>substr($row->start_time,0,5) < substr($end,0,5) && substr($row->end_time,0,5) > substr($start,0,5);
            $status=match(true) {
                !$court->is_active=>'inactive',
                $time->lte($now)=>'past',
                $bookings->contains($overlap)=>'booked',
                $blocks->contains($overlap)=>'blocked',
                !$manual && $time->lte($now->addMinutes(15))=>'too_soon',
                default=>'available'
            };
            $slots[]=['start_time'=>$time->format('H:i'),'end_time'=>$time->addHour()->format('H:i'),'status'=>$status,'price'=>$court->price_per_hour];
        }
        return $slots;
    }
}
