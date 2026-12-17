@extends('layouts.app')
@section('title','Katalog Lapangan')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Temukan Lapangan Favoritmu</h1>
<form class="panel mb-6 flex flex-wrap gap-3">
<input class="field flex-1" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama lapangan...">
<select class="field sm:w-48" name="category"><option value="">Semua Kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name }}</option>@endforeach</select>
<select class="field sm:w-40" name="type"><option value="">Semua Jenis</option>@foreach(['indoor','outdoor'] as $type)<option value="{{ $type }}" @selected(request('type')===$type)>{{ ucfirst($type) }}</option>@endforeach</select>
<button class="btn">Cari</button><a class="btn" href="{{ route('courts.index') }}">Reset</a>
</form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Foto</th><th>Lapangan</th><th>Kategori</th><th>Jenis</th><th>Harga/Jam</th><th>Aksi</th></tr></thead><tbody>
@forelse($courts as $court)
<tr><td>@if($court->image)<img class="h-14 w-24 rounded object-cover" src="{{ asset('storage/'.$court->image) }}" alt="{{ $court->name }}">@else<span class="text-gray-400">Belum ada foto</span>@endif</td><td class="font-semibold">{{ $court->name }}</td><td>{{ $court->sportCategory->name }}</td><td>{{ ucfirst($court->type) }}</td><td>Rp{{ number_format($court->price_per_hour,0,',','.') }}</td><td><a class="btn" href="{{ route('courts.show',$court) }}">Detail</a></td></tr>
@empty<tr><td colspan="6" class="text-center">Lapangan tidak ditemukan.</td></tr>@endforelse
</tbody></table></div><div class="mt-5">{{ $courts->links() }}</div>
@endsection
