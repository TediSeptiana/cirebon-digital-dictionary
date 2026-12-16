<x-layouts.app :title="$code . ' — ' . $title . ' — Kamus Cirebon'">
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/error.css') }}">
    @endpush

    <section class="error-page">
        <div class="error-card">
            <span class="error-code">{{ $code }}</span>
            <span class="error-eyebrow">Kamus Bahasa Cirebon</span>
            <h1>{{ $title }}</h1>
            <p>{{ $message }}</p>

            <div class="error-actions">
                @if (request()->is('admin*'))
                    <a class="error-btn primary" href="{{ route('admin.dashboard') }}">Kembali ke admin</a>
                @else
                    <a class="error-btn primary" href="{{ route('home') }}">Kembali ke beranda</a>
                    <a class="error-btn secondary" href="{{ route('pencarian') }}">Cari kosakata</a>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
