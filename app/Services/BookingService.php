<?php
namespace App\Services;

use App\Models\{Booking,Court,Equipment,User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\{Collection,Str};
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;

class BookingService
{
    public function __construct(private AvailabilityService $availability) {}

    public static function scheduleRules(): array
    {
        $hour=['required','date_format:H:i','regex:/^([01][0-9]|2[0-3]):00$/'];
        return ['court_id'=>'required|integer|exists:courts,id','booking_date'=>'required|date_format:Y-m-d|after_or_equal:today','start_time'=>$hour,'end_time'=>[...$hour,'after:start_time']];
    }

    public static function checkoutRules(bool $manual=false): array
    {
        return array_merge(self::scheduleRules(),[
            'customer_name'=>'required|string|max:255','customer_phone'=>'required|string|max:20',
            'equipment'=>'nullable|array|max:100','equipment.*'=>'nullable|integer|min:0|max:10000',
            'expected_total'=>'required|integer|min:1','notes'=>'nullable|string|max:500',
        ],$manual?['payment_status'=>'required|in:paid,unpaid','payment_method'=>'nullable|required_if:payment_status,paid|in:cash,bank_transfer']:[]);
    }

    private function reject(string $field,string $message): never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }

    private function schedule(Court $court,array $data,bool $manual): array
    {
        if (!$court->is_active) $this->reject('court_id','Lapangan tidak aktif.');
        $slots=array_values(array_filter($this->availability->slots($court,$data['booking_date'],$manual),fn($s)=>$s['start_time'] >= $data['start_time'] && $s['end_time'] <= $data['end_time']));
        if (!$slots || $slots[0]['start_time'] !== $data['start_time'] || end($slots)['end_time'] !== $data['end_time']) {
            $this->reject('start_time','Pilih jadwal dalam jam operasional.');
        }
        foreach ($slots as $slot) if ($slot['status'] !== 'available') $this->reject('start_time','Jadwal sudah tidak tersedia.');
        return $slots;
    }

    private function equipmentOptions(Collection $items,array $data,array $slots): array
    {
        if ($items->isEmpty()) return [];
        $reserved=DB::table('booking_equipment')->join('bookings','bookings.id','=','booking_equipment.booking_id')
            ->whereIn('booking_equipment.equipment_id',$items->pluck('id'))->where('bookings.booking_date',$data['booking_date'])
            ->whereIn('bookings.status',['pending','confirmed'])->where('bookings.start_time','<',$data['end_time'])->where('bookings.end_time','>',$data['start_time'])
            ->select('booking_equipment.equipment_id','booking_equipment.quantity','bookings.start_time','bookings.end_time')->get()->groupBy('equipment_id');
        return $items->map(function ($item) use ($reserved,$slots) {
            $maximum=0;
            foreach ($slots as $slot) {
                $used=$reserved->get($item->id,collect())->filter(fn($r)=>substr($r->start_time,0,5)<$slot['end_time'] && substr($r->end_time,0,5)>$slot['start_time'])->sum('quantity');
                $maximum=max($maximum,$used);
            }
            return ['id'=>$item->id,'name'=>$item->name,'price'=>$item->price_per_hour,'available'=>max(0,$item->stock-$maximum)];
        })->keyBy('id')->all();
    }

    public function quote(Court $court,array $data,bool $manual=false): array
    {
        $slots=$this->schedule($court,$data,$manual);
        $items=Equipment::where('sport_category_id',$court->sport_category_id)->where('is_active',true)->orderBy('name')->get();
        return ['duration'=>count($slots),'courtSubtotal'=>count($slots)*$court->price_per_hour,'equipment'=>$this->equipmentOptions($items,$data,$slots)];
    }

    public function create(User $actor,array $data,bool $manual=false): Booking
    {
        abort_unless($manual?$actor->isAdmin():$actor->isCustomer(),403);
        $requested=[];
        foreach ($data['equipment']??[] as $id=>$quantity) {
            if (!ctype_digit((string)$id) || (string)(int)$id !== (string)$id || (int)$id<1) $this->reject('equipment','ID peralatan tidak valid.');
            if ((int)$quantity>0) $requested[(int)$id]=(int)$quantity;
        }
        return DB::transaction(function () use ($actor,$data,$manual,$requested) {
            $court=Court::lockForUpdate()->findOrFail($data['court_id']);
            $items=Equipment::whereIn('id',array_keys($requested))->orderBy('id')->lockForUpdate()->get();
            // All booking writers must lock court then equipment before reading allocation.
            $slots=$this->schedule($court,$data,$manual);
            if ($items->count()!==count($requested)) $this->reject('equipment','Peralatan tidak valid.');
            foreach ($items as $item) {
                if (!$item->is_active || (int)$item->sport_category_id !== (int)$court->sport_category_id) $this->reject('equipment','Kategori peralatan tidak sesuai.');
            }
            $options=$this->equipmentOptions($items,$data,$slots);
            $duration=count($slots); $courtSubtotal=$duration*$court->price_per_hour;
            $details=[]; $equipmentSubtotal=0;
            foreach ($items as $item) {
                $quantity=$requested[$item->id];
                if ($quantity>$options[$item->id]['available']) $this->reject('equipment','Stok '.$item->name.' tidak mencukupi.');
                $subtotal=$quantity*$duration*$item->price_per_hour;
                $equipmentSubtotal+=$subtotal;
                $details[]=['equipment_id'=>$item->id,'quantity'=>$quantity,'price_per_hour'=>$item->price_per_hour,'subtotal'=>$subtotal];
            }
            $total=$courtSubtotal+$equipmentSubtotal;
            if ($total !== (int)$data['expected_total']) $this->reject('expected_total','Harga berubah. Periksa kembali checkout.');
            $expires=$manual?null:now()->addMinutes(15);
            $start=CarbonImmutable::parse($data['booking_date'].' '.$data['start_time']);
            if ($start->lte($expires??now())) $this->reject('start_time','Jadwal terlalu dekat atau sudah berlalu.');
            $code='SH-'.Str::ulid(); $paid=$manual && $data['payment_status']==='paid';
            $booking=Booking::create([
                'booking_code'=>$code,'user_id'=>$manual?null:$actor->id,'created_by'=>$actor->id,'court_id'=>$court->id,
                'customer_name'=>$data['customer_name'],'customer_phone'=>$data['customer_phone'],'booking_date'=>$data['booking_date'],
                'start_time'=>$data['start_time'],'end_time'=>$data['end_time'],'duration'=>$duration,'court_price'=>$court->price_per_hour,
                'court_subtotal'=>$courtSubtotal,'equipment_subtotal'=>$equipmentSubtotal,'total_price'=>$total,'source'=>$manual?'offline':'online',
                'status'=>$manual?'confirmed':'pending','expires_at'=>$expires,'notes'=>$data['notes']??null,
            ]);
            $booking->bookingEquipment()->createMany($details);
            $booking->payment()->create(['order_id'=>$manual?null:$code,'payment_type'=>$manual?'manual':'midtrans','amount'=>$total,
                'status'=>$paid?'paid':'unpaid','payment_method'=>$paid?$data['payment_method']:null,'paid_at'=>$paid?now():null,'received_by'=>$paid?$actor->id:null]);
            return $booking;
        },3);
    }
}
