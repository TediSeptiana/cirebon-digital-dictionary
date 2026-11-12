<aside class="sidebar">
    <a class="brand" href="{{ route('admin.dashboard') }}">
        <span class="mark">📚</span>
        <span>Kamus Cirebon<small>Admin Panel</small></span>
    </a>

    <div class="navlabel">Menu utama</div>
    <nav class="nav">
        <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><span>▦</span>Dashboard</a>
        <a class="{{ request()->routeIs('admin.kosakata*') ? 'active' : '' }}" href="{{ route('admin.kosakata') }}"><span>📖</span>Kelola Kosakata</a>
        <a class="{{ request()->routeIs('admin.tema*') ? 'active' : '' }}" href="{{ route('admin.tema') }}"><span>🗂️</span>Kelola Tema</a>
        <a class="{{ request()->routeIs('admin.validasi*') ? 'active' : '' }}" href="{{ route('admin.validasi') }}"><span>✓</span>Validasi Bahasa</a>
        <a class="{{ request()->routeIs('admin.import*') ? 'active' : '' }}" href="{{ route('admin.import') }}"><span>⇧</span>Import CSV</a>
    </nav>

    <div class="navlabel">Akun</div>
    <nav class="nav">
        <form method="POST" action="{{ route('admin.logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="logout-btn"><span>↪</span>Keluar</button>
        </form>
    </nav>
</aside>
