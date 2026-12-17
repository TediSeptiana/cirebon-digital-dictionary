<footer>
  <div class="wrap footer-inner">
    <a class="brand" href="{{ route('home') }}">
      <img class="brand-mark" src="{{ asset('images/kamus_logo.png') }}" alt="">
      <span>Kamus <em style="color:#ffca43">Cirebon</em><small>Leluhur, Luhung, Lestari</small></span>
    </a>
    <nav class="footer-links">
      <a href="{{ route('home') }}">Beranda</a>
      <a href="{{ route('kamus.index') }}">Daftar A–Z</a>
      <a href="{{ route('kategori') }}">Kategori</a>
      <a href="{{ route('home') }}#tentang">Tentang</a>
    </nav>
    <div class="copyright">© {{ date('Y') }} Kamus Cirebon.</div>
  </div>
</footer>