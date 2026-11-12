<header class="topbar">
    <strong>{{ $title ?? 'Dashboard' }}</strong>
    <div style="display:flex; align-items:center; gap:15px;">
        <a href="{{ route('home') }}" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
        <span class="user">Masuk sebagai <b>{{ Auth::guard('admin')->user()->username }}</b></span>
    </div>
</header>
