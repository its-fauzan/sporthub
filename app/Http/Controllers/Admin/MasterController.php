<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{SportCategory,Facility,Court,Equipment,BlockedSchedule};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\{Rule,ValidationException};
use Throwable;

class MasterController extends Controller
{
    private const MODULES = [
        'sport-categories'=>[SportCategory::class,'Kategori Olahraga',['name','description','image']],
        'facilities'=>[Facility::class,'Fasilitas',['name','description','icon']],
        'courts'=>[Court::class,'Lapangan',['name','sport_category_id','description','type','image','price_per_hour','opening_time','closing_time','is_active']],
        'equipment'=>[Equipment::class,'Peralatan',['name','sport_category_id','description','image','stock','price_per_hour','is_active']],
        'blocked-schedules'=>[BlockedSchedule::class,'Blokir Jadwal',['court_id','date','start_time','end_time','reason']],
    ];

    private function config(string $module): array
    {
        abort_unless(isset(self::MODULES[$module]),404);
        return self::MODULES[$module];
    }

    public function index(Request $request,string $module)
    {
        [$model,$title,$fields] = $this->config($module);
        $search = $request->validate(['search'=>'nullable|string|max:100'])['search'] ?? '';
        $query = $model::query();
        if (in_array($module,['courts','equipment'])) $query->with('sportCategory');
        if ($module === 'blocked-schedules') {
            $query->with('court')->when($search,fn($q)=>$q->where(fn($q)=>$q->where('reason','like',"%{$search}%")->orWhereHas('court',fn($q)=>$q->where('name','like',"%{$search}%"))));
        } else {
            $query->when($search,fn($q)=>$q->where('name','like',"%{$search}%"));
        }
        $records = $query->latest('id')->paginate(10)->withQueryString();
        return view('admin.master.index',compact('module','title','fields','records','search'));
    }

    public function create(string $module)
    {
        return $this->form($module,null);
    }

    public function show(string $module,int $record)
    {
        [$model,$title,$fields] = $this->config($module);
        $item = $model::findOrFail($record);
        return view('admin.master.show',compact('module','title','fields','item'));
    }

    public function edit(string $module,int $record)
    {
        [$model] = $this->config($module);
        return $this->form($module,$model::findOrFail($record));
    }

    private function form(string $module,$item)
    {
        [, $title,$fields] = $this->config($module);
        $categories = SportCategory::orderBy('name')->get();
        $courts = Court::orderBy('name')->get();
        $facilities = Facility::orderBy('name')->get();
        return view('admin.master.form',compact('module','title','fields','item','categories','courts','facilities'));
    }

    public function store(Request $request,string $module)
    {
        return $this->save($request,$module,null);
    }

    public function update(Request $request,string $module,int $record)
    {
        return $this->save($request,$module,$record);
    }

    private function rules(string $module,?int $id): array
    {
        $base = ['name'=>'required|string|max:100','description'=>'nullable|string|max:2000','image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'];
        $category = ['sport_category_id'=>'required|integer|exists:sport_categories,id','price_per_hour'=>'required|integer|min:1|max:100000000','is_active'=>'required|boolean'];
        $hour = ['required','date_format:H:i','regex:/^([01][0-9]|2[0-3]):00$/'];
        return match($module) {
            'sport-categories'=>array_merge($base,['name'=>['required','string','max:100',Rule::unique('sport_categories')->ignore($id)]]),
            'facilities'=>['name'=>['required','string','max:100',Rule::unique('facilities')->ignore($id)],'description'=>'nullable|string|max:2000','icon'=>'nullable|string|max:100'],
            'courts'=>array_merge($base,$category,['type'=>'required|in:indoor,outdoor','opening_time'=>$hour,'closing_time'=>[...$hour,'after:opening_time'],'facility_ids'=>'nullable|array','facility_ids.*'=>'integer|distinct|exists:facilities,id']),
            'equipment'=>array_merge($base,$category,['stock'=>'required|integer|min:0|max:10000']),
            'blocked-schedules'=>['court_id'=>'required|integer|exists:courts,id','date'=>'required|date_format:Y-m-d|after_or_equal:today','start_time'=>$hour,'end_time'=>[...$hour,'after:start_time'],'reason'=>'required|string|max:500'],
        };
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['record'=>$message]);
    }

    private function save(Request $request,string $module,?int $id)
    {
        [$model] = $this->config($module);
        $data = $request->validate($this->rules($module,$id));
        $facilityIds = $data['facility_ids'] ?? [];
        unset($data['facility_ids'],$data['image']);
        $newImage = null;
        if (in_array($module,['sport-categories','courts','equipment']) && $request->hasFile('image')) {
            $newImage = $request->file('image')->store($module,'public');
            abort_unless($newImage,500);
            $data['image'] = $newImage;
        }
        try {
            $oldImage = DB::transaction(function () use ($model,$module,$id,$data,$facilityIds,$newImage) {
                if ($module === 'blocked-schedules') {
                    // Lock every affected court before the blocked schedule.
                    $oldCourt = $id ? $model::findOrFail($id)->court_id : null;
                    $ids = array_unique(array_filter([$oldCourt,$data['court_id']]));
                    $locked = Court::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    $court = $locked->get($data['court_id']);
                    if (!$court || $data['start_time'] < substr($court->opening_time,0,5) || $data['end_time'] > substr($court->closing_time,0,5)) {
                        $this->reject('Jadwal blokir harus berada dalam jam operasional.');
                    }
                    $item = $id ? $model::lockForUpdate()->findOrFail($id) : new $model;
                    if ($id && (int)$item->court_id !== (int)$oldCourt) $this->reject('Data berubah, muat ulang.');
                    if ($court->bookings()->where('booking_date',$data['date'])->whereIn('status',['pending','confirmed'])->lockForUpdate()->get()->contains(fn($b)=>substr($b->start_time,0,5)<$data['end_time'] && substr($b->end_time,0,5)>$data['start_time'])
                    || $court->blockedSchedules()->where('date',$data['date'])->when($id,fn($q)=>$q->where('id','!=',$id))->lockForUpdate()->get()->contains(fn($b)=>substr($b->start_time,0,5)<$data['end_time'] && substr($b->end_time,0,5)>$data['start_time'])) {
                        $this->reject('Jadwal bertabrakan dengan reservasi atau blokir lain.');
                    }
                } else {
                    $item = $id ? $model::lockForUpdate()->findOrFail($id) : new $model;
                }
                if ($id && $module === 'courts' && $item->bookings()->whereIn('status',['pending','confirmed'])->exists()) {
                    if ((int)$item->sport_category_id !== (int)$data['sport_category_id'] || substr($item->opening_time,0,5) !== $data['opening_time'] || substr($item->closing_time,0,5) !== $data['closing_time'] || !$data['is_active']) {
                        $this->reject('Lapangan memiliki reservasi aktif.');
                    }
                }
                if ($id && $module === 'equipment' && $item->bookingEquipment()->whereHas('booking',fn($q)=>$q->whereIn('status',['pending','confirmed']))->exists()) {
                    if ((int)$item->sport_category_id !== (int)$data['sport_category_id'] || $data['stock'] < $item->stock || !$data['is_active']) $this->reject('Peralatan memiliki reservasi aktif.');
                }
                $oldImage = $newImage ? $item->image : null;
                foreach (['opening_time','closing_time','start_time','end_time'] as $key) {
                    if (isset($data[$key])) $data[$key] .= ':00';
                }
                $item->fill($data)->save();
                if ($module === 'courts') $item->facilities()->sync($facilityIds);
                return $oldImage;
            },3);
        } catch (Throwable $e) {
            if ($newImage) Storage::disk('public')->delete($newImage);
            throw $e;
        }
        if ($oldImage) Storage::disk('public')->delete($oldImage);
        return redirect()->route('admin.master.index',$module)->with('success','Data berhasil disimpan.');
    }

    public function destroy(string $module,int $record)
    {
        [$model] = $this->config($module);
        $image = DB::transaction(function () use ($model,$record,$module) {
            if ($module === 'blocked-schedules') {
                $oldCourt = $model::findOrFail($record)->court_id;
                Court::lockForUpdate()->findOrFail($oldCourt);
            }
            $item = $model::lockForUpdate()->findOrFail($record);
            if ($module === 'blocked-schedules' && (int)$item->court_id !== (int)$oldCourt) $this->reject('Data berubah, muat ulang.');
            $used = match($module) {
                'sport-categories'=>$item->courts()->exists() || $item->equipment()->exists(),
                'facilities'=>$item->courts()->exists(),
                'courts'=>$item->bookings()->exists(),
                'equipment'=>$item->bookingEquipment()->exists(),
                default=>false,
            };
            if ($used) $this->reject('Data masih digunakan dan tidak dapat dihapus.');
            $image = $item->image ?? null;
            $item->delete();
            return $image;
        },3);
        if ($image) Storage::disk('public')->delete($image);
        return back()->with('success','Data berhasil dihapus.');
    }
}
