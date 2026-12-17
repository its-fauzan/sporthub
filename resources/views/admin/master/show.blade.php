@extends('layouts.app')
@section('title','Detail '.$title)
@section('content')
<h1 class="mb-5 text-3xl font-bold text-primary">Detail {{ $title }}</h1>
<div class="panel max-w-3xl space-y-4">
@foreach($fields as $field)
<div><p class="text-sm text-gray-500">{{ ucfirst(str_replace('_',' ',$field)) }}</p>
@if($field==='image' && $item->image)<img class="mt-2 h-48 rounded-lg" src="{{ asset('storage/'.$item->image) }}" alt="Foto">
@elseif($field==='sport_category_id'){{ $item->sportCategory->name }}
@elseif($field==='court_id'){{ $item->court->name }}
@elseif($field==='is_active'){{ $item->is_active?'Aktif':'Nonaktif' }}
@else<p class="whitespace-pre-wrap">{{ $item->{$field} ?? '-' }}</p>@endif
</div>@endforeach
@if($module==='courts')<div>Fasilitas: {{ $item->facilities->pluck('name')->join(', ') }}</div>@endif
<a class="btn" href="{{ route('admin.master.edit',[$module,$item->id]) }}">Edit</a><a class="btn" href="{{ route('admin.master.index',$module) }}">Kembali</a>
</div>
@endsection
