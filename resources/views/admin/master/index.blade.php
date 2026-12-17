@extends('layouts.app')
@section('title',$title)
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h1 class="text-3xl font-bold text-primary">{{ $title }}</h1><a class="btn" href="{{ route('admin.master.create',$module) }}">+ Tambah</a></div>
<form class="mb-5 flex gap-2" action="{{ route('admin.master.index',$module) }}"><input class="field max-w-sm" name="search" type="search" value="{{ $search }}" placeholder="Cari data..."><button class="btn">Cari</button><a class="btn" href="{{ route('admin.master.index',$module) }}">Reset</a></form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>No.</th>@foreach(array_diff($fields,['image','description']) as $field)<th>{{ ucfirst(str_replace('_',' ',$field)) }}</th>@endforeach<th>Aksi</th></tr></thead><tbody>
@forelse($records as $item)
<tr><td>{{ $records->firstItem()+$loop->index }}</td>
@foreach(array_diff($fields,['image','description']) as $field)
<td>@if($field==='is_active'){{ $item->is_active?'Aktif':'Nonaktif' }}@elseif($field==='court_id'){{ $item->court->name }}@elseif($field==='sport_category_id'){{ $item->sportCategory->name }}@elseif($field==='date'){{ $item->date->format('d/m/Y') }}@else{{ $item->{$field} }}@endif</td>
@endforeach
<td><div class="flex gap-3"><a href="{{ route('admin.master.show',[$module,$item->id]) }}">Detail</a><a class="text-blue-700" href="{{ route('admin.master.edit',[$module,$item->id]) }}">Edit</a><form method="POST" action="{{ route('admin.master.destroy',[$module,$item->id]) }}" onsubmit="return confirm('Hapus data?')">@csrf @method('DELETE')<button class="text-red-700">Hapus</button></form></div></td></tr>
@empty<tr><td colspan="{{ count(array_diff($fields,['image','description']))+2 }}" class="text-center">Tidak ada data.</td></tr>@endforelse
</tbody></table></div><div class="mt-5">{{ $records->links() }}</div>
@endsection
