@extends('layouts.app')
@section('title',($item?'Edit ':'Tambah ').$title)
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">@yield('title')</h1>
<form class="panel max-w-3xl space-y-4" method="POST" enctype="multipart/form-data" action="{{ $item?route('admin.master.update',[$module,$item->id]):route('admin.master.store',$module) }}">
@csrf @if($item)@method('PUT')@endif
@foreach($fields as $field)
    @php
        $value = $item?->{$field};
        if($field==='date' && $value) $value=$value->toDateString();
        if(in_array($field,['opening_time','closing_time','start_time','end_time'])) $value=$value?substr($value,0,5):'';
        $value=old($field,$value);
    @endphp
    <label class="block text-sm font-medium">{{ ucfirst(str_replace('_',' ',$field)) }}
        @if(in_array($field,['sport_category_id','court_id','type','is_active']))
            @php
                $options=match($field){'sport_category_id'=>$categories->pluck('name','id'),'court_id'=>$courts->pluck('name','id'),'type'=>['indoor'=>'Indoor','outdoor'=>'Outdoor'],default=>[1=>'Aktif',0=>'Nonaktif']};
            @endphp
            <select class="field mt-1" name="{{ $field }}" required>@foreach($options as $key=>$name)<option value="{{ $key }}" @selected((string)($value??1)===(string)$key)>{{ $name }}</option>@endforeach</select>
        @elseif(in_array($field,['description','reason']))
            <textarea class="field mt-1" name="{{ $field }}" rows="3">{{ $value }}</textarea>
        @elseif($field==='image')
            @if($item?->image)<img class="my-2 h-24 rounded-lg" src="{{ asset('storage/'.$item->image) }}" alt="Foto saat ini">@endif
            <input class="field mt-1" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        @else
            <input class="field mt-1" name="{{ $field }}" value="{{ $value }}" type="{{ match($field){'price_per_hour','stock'=>'number','date'=>'date','opening_time','closing_time','start_time','end_time'=>'time',default=>'text'} }}" @if(in_array($field,['opening_time','closing_time','start_time','end_time']))step="3600"@endif>
        @endif
    </label>
@endforeach
@if($module==='courts')
    <fieldset><legend class="mb-2 font-medium">Fasilitas</legend><input type="hidden" name="facilities_submitted" value="1">
    @php $selected=old('facilities_submitted')?old('facility_ids',[]):($item?->facilities->pluck('id')->all()??[]); @endphp
    <div class="grid gap-2 sm:grid-cols-2">@foreach($facilities as $facility)<label class="flex gap-2"><input type="checkbox" name="facility_ids[]" value="{{ $facility->id }}" @checked(in_array($facility->id,$selected))>{{ $facility->name }}</label>@endforeach</div></fieldset>
@endif
<div class="flex gap-4"><button class="btn">Simpan</button><a class="btn" href="{{ route('admin.master.index',$module) }}">Batal</a></div>
</form>
@endsection
