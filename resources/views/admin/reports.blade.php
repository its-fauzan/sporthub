@extends('layouts.app')
@section('title','Laporan')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Laporan SportHub</h1>
<form class="panel mb-6 flex flex-wrap items-end gap-3"><label>Tanggal awal<input class="field" type="date" name="start_date" value="{{ $start }}" required></label><label>Tanggal akhir<input class="field" type="date" name="end_date" value="{{ $end }}" required></label><button class="btn">Tampilkan</button><a class="btn" href="{{ route('admin.reports.index') }}">Reset</a></form>
<h2 class="mb-4 text-xl font-bold">Penerimaan Kas</h2><p class="mb-4 text-sm text-gray-500">Berdasarkan tanggal pembayaran dan refund, bukan laba usaha.</p>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
@foreach(['gross'=>'Total Pembayaran','refund'=>'Total Refund','net'=>'Penerimaan Bersih','court'=>'Sewa Lapangan','equipment'=>'Sewa Peralatan'] as $key=>$label)<div class="panel"><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold text-primary">Rp{{ number_format($financial[$key],0,',','.') }}</p></div>@endforeach
<div class="panel"><p class="text-sm text-gray-500">Pembayaran Diterima</p><p class="mt-2 text-2xl font-bold">{{ $financial['count'] }}</p></div>
</div>
<h2 class="mb-4 mt-8 text-xl font-bold">Ringkasan Reservasi</h2><p class="mb-4 text-sm text-gray-500">Berdasarkan tanggal bermain.</p>
<div class="mb-8 grid gap-3 grid-cols-2 lg:grid-cols-4">@foreach($summary as $key=>$value)<div class="panel"><p class="text-sm text-gray-500">{{ ucfirst($key) }}</p><p class="text-2xl font-bold">{{ $value }}</p></div>@endforeach</div>
<h2 class="mb-4 text-xl font-bold">Laporan Harian</h2>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Sewa Lapangan</th><th>Sewa Peralatan</th><th>Pembayaran</th><th>Refund</th><th>Bersih</th></tr></thead><tbody>@foreach($financial['daily'] as $row)<tr><td>{{ $row['date'] }}</td><td>{{ $row['count'] }}</td>@foreach(['court','equipment','gross','refund','net'] as $key)<td>Rp{{ number_format($row[$key],0,',','.') }}</td>@endforeach</tr>@endforeach</tbody></table></div>
@endsection
