<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="{{ $description ?? 'Jelajahi kosakata Bahasa Cirebon dengan cara yang menyenangkan.' }}">
  <title>{{ $title ?? 'Kamus Cirebon — Ayo Jelajahi!' }}</title>
  <link rel="icon" type="image/png" href="{{ asset('images/kamus_logo.png') }}">
  <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=999">
  @stack('styles')
</head>
<body>
  <x-header />

  <main>
    {{ $slot }}
  </main>

  <x-footer />

  <script>
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');
if (menuToggle && navLinks) {
      menuToggle.addEventListener('click', () => {
        const opened = navLinks.classList.toggle('open');
        menuToggle.setAttribute('aria-expanded', String(opened));
      });
    }
  </script>
  @stack('scripts')
</body>
</html>
