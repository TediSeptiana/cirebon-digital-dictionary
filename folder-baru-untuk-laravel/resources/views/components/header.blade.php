<header class="topbar">
  <div class="wrap nav">
    <a class="brand" href="{{ route('home') }}" aria-label="Kamus Cirebon beranda">
      <img class="brand-mark" src="{{ asset('images/kamus_logo.png') }}" alt="">
      <span>Kamus <em>Cirebon</em><small>Leluhur, Luhung, Lestari</small></span>
    </a>
    <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="navLinks">☰ Menu</button>
    <nav class="nav-links" id="navLinks">
      <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">⌂ Beranda</a>
      <a class="{{ request()->routeIs('kamus.index') || request()->routeIs('kamus.show') ? 'active' : '' }}" href="{{ route('kamus.index') }}">Aa Daftar A–Z</a>
      <a class="{{ request()->routeIs('kategori*') ? 'active' : '' }}" href="{{ route('kategori') }}">▦ Kategori</a>
      <a href="{{ route('home') }}#tentang">ⓘ Tentang</a>
      <a class="admin-link" href="{{ url('/admin') }}">♙ Masuk Admin</a>
    </nav>
  </div>
</header>