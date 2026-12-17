<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title','SportHub') — SportHub</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-gray-800">
<header class="bg-primary text-white">
    <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4">
        <a href="{{ route('home') }}" class="text-2xl font-bold">Sport<span class="text-secondary">Hub</span></a>
        <div class="flex flex-wrap items-center gap-4 text-sm">
            <a href="{{ route('home') }}">Beranda</a>
            @if(Route::has('courts.index'))<a href="{{ route('courts.index') }}">Lapangan</a>@endif
            @auth
                @if(auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}">Dashboard</a>
                @elseif(Route::has('customer.bookings.index'))<a href="{{ route('customer.bookings.index') }}">Pesanan Saya</a>@endif
                <a href="{{ route('profile.edit') }}">Profil</a>
                <form action="{{ route('logout') }}" method="POST">@csrf<button>Keluar</button></form>
            @else
                <a href="{{ route('login') }}">Masuk</a><a href="{{ route('register') }}" class="rounded-lg bg-secondary px-3 py-2 font-semibold text-primary">Daftar</a>
            @endauth
        </div>
    </nav>
</header>
<div class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-8 lg:flex-row">
    @if(auth()->user()?->isAdmin() && request()->is('admin/*'))
        <aside class="panel h-fit w-full lg:w-56 lg:shrink-0">
            <p class="mb-3 text-xs font-bold uppercase text-gray-500">Admin Panel</p>
            <nav class="grid gap-1 text-sm">
                <a class="rounded-lg px-3 py-2 hover:bg-green-50" href="{{ route('admin.dashboard') }}">Dashboard</a>
                @foreach(['sport-categories'=>'Kategori Olahraga','facilities'=>'Fasilitas','courts'=>'Lapangan','equipment'=>'Peralatan','blocked-schedules'=>'Blokir Jadwal'] as $key=>$label)
                    <a class="rounded-lg px-3 py-2 hover:bg-green-50" href="{{ route('admin.master.index',$key) }}">{{ $label }}</a>
                @endforeach
                @foreach(['admin.bookings.index'=>'Reservasi','admin.schedules.index'=>'Jadwal','admin.payments.index'=>'Pembayaran','admin.customers.index'=>'Pelanggan','admin.reports.index'=>'Laporan'] as $name=>$label)
                    @if(Route::has($name))<a class="rounded-lg px-3 py-2 hover:bg-green-50" href="{{ route($name) }}">{{ $label }}</a>@endif
                @endforeach
            </nav>
        </aside>
    @endif
    <main class="min-w-0 flex-1">
        @if(session('success'))<div class="mb-4 rounded-lg bg-green-100 p-4 text-green-800">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="mb-4 rounded-lg bg-red-100 p-4 text-red-800">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="mb-4 rounded-lg bg-red-100 p-4 text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        @yield('content')
    </main>
</div>
<footer class="mx-auto max-w-7xl px-5 py-8 text-center text-sm text-gray-500">SportHub &copy; {{ date('Y') }} · Reservasi Lapangan Olahraga</footer>
@stack('scripts')
</body>
</html>
