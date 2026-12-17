<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Admin — Kamus Cirebon' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kamus_logo.png') }}">
    {{-- Memanggil file CSS terpisah --}}
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles') <!-- TAMBAHKAN BARIS INI -->
</head>
<body>
<div class="layout">

    {{-- Panggil Komponen Sidebar --}}
    <x-admin.sidebar />

    <div class="main">
        {{-- Panggil Komponen Topbar --}}
        <x-admin.topbar :title="$topbarTitle ?? 'Dashboard'" />

        <main class="content">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
