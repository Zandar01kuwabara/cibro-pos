@extends('layouts.app')

@section('title', 'Cibro Arabicca Caffe — Specialty Coffee')

@section('body')
<header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">C</span><span>CIBRO <small>ARABICCA CAFFE</small></span></a>
    <nav class="site-nav"><a href="#menu">Menu</a><a href="#story">Our story</a><a href="{{ route('login') }}" class="nav-login">Staff login <span>↗</span></a></nav>
</header>
<main>
    <section class="hero">
        <div class="hero-copy">
            <p class="eyebrow"><span class="eyebrow-line"></span> SPECIALTY COFFEE · MADE WITH CARE</p>
            <h1>A little ritual.<br><em>A lot of soul.</em></h1>
            <p class="hero-intro">Kopi pilihan, diracik perlahan untuk menemani hari yang berarti.</p>
            <a class="button button-light" href="#menu">Explore our menu <span>↓</span></a>
            <div class="hero-note"><span class="tiny-star">✳</span> Brewed fresh, served warm.</div>
        </div>
        <div class="hero-art" aria-label="Ilustrasi secangkir kopi">
            <div class="art-sun"></div><div class="art-stamp">CIBRO<br><small>EST. 2024</small></div>
            <svg class="hero-cup" viewBox="0 0 360 330" role="img" aria-label="Ilustrasi cangkir kopi">
                <ellipse cx="176" cy="292" rx="120" ry="15" fill="#192d24" opacity=".16"/>
                <path d="M75 100h190l-16 138c-3 27-22 44-49 44h-59c-27 0-46-17-49-44L75 100Z" fill="#f7f2e8"/>
                <path d="M264 126h22c28 0 35 50 0 63h-29" fill="none" stroke="#f7f2e8" stroke-width="17" stroke-linecap="round"/>
                <path d="M87 111c45 13 113 12 167 0" fill="none" stroke="#654332" stroke-width="12" stroke-linecap="round"/>
                <path d="M129 110c7-13 25-13 33 0m20 0c8-13 26-13 34 0" fill="none" stroke="#c87545" stroke-width="5" stroke-linecap="round"/>
                <path d="M139 156c-10 15-9 33 1 43 12 12 34 11 45-2 10-13 1-28-14-35-12-5-25 1-30 12 11 1 17 10 14 18" fill="none" stroke="#9c613f" stroke-width="7" stroke-linecap="round"/>
                <path d="M69 275c44 13 165 17 217-2" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" opacity=".75"/>
            </svg>
            <p class="art-caption">a good day<br>starts here.</p>
        </div>
        <div class="hero-bottom"><span>01 — 06</span><span>SCROLL TO DISCOVER</span><span>EST. 2024 · INDONESIA</span></div>
    </section>
    <section class="intro-strip" id="story"><span>ROOTED IN CRAFT</span><p>We believe great coffee is more than a drink — it's a moment worth slowing down for.</p><span>✳ &nbsp; SMALL BATCH, BIG HEART</span></section>
    <section class="menu-section" id="menu">
        <div class="section-heading">
            <div><p class="eyebrow dark-eyebrow">THE GOOD STUFF</p><h2>Find your <em>favorite.</em></h2></div>
            <p>Every cup is a little different.<br>That's the way we like it.</p>
        </div>
        <form class="menu-filters" method="GET" action="{{ route('home') }}">
            <label class="search-box"><span>⌕</span><input type="search" name="q" value="{{ $search }}" placeholder="Cari menu..."></label>
            <select name="kategori" aria-label="Filter kategori">
                <option value="">All menu</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id_kategori }}" @selected($selectedCategory === $category->id_kategori)>{{ $category->nama_kategori }}</option>
                @endforeach
            </select>
            <button class="button button-green" type="submit">Search</button>
        </form>
        <div class="menu-grid">
            @forelse($menus as $index => $menu)
                <article class="menu-card">
                    <a class="menu-art art-{{ $index % 4 }}" href="{{ route('menu.show', $menu) }}" aria-label="Detail {{ $menu->nama_menu }}">
                        <svg viewBox="0 0 240 180" aria-hidden="true"><ellipse cx="119" cy="153" rx="69" ry="9" fill="#4a372b" opacity=".14"/><path d="M64 63h112l-9 71c-2 14-13 22-27 22h-40c-14 0-25-8-27-22l-9-71Z" fill="#fffdf8"/><path d="M176 76h15c19 0 21 29 1 38h-18" fill="none" stroke="#fffdf8" stroke-width="10" stroke-linecap="round"/><ellipse cx="120" cy="64" rx="56" ry="13" fill="#654332"/><path d="M99 62c6-11 19-9 21 2 4-11 17-11 22-2-2 12-10 18-21 18-11 0-18-7-22-18Z" fill="#c87545"/></svg>
                        <span class="art-category">{{ $menu->kategori->nama_kategori }}</span>
                    </a>
                    <div class="menu-card-copy"><div><h3>{{ $menu->nama_menu }}</h3><span class="menu-price">Rp {{ number_format($menu->harga, 0, ',', '.') }}</span></div>
                        @if($menu->status_ketersediaan === 'AVAILABLE')
                            <button class="add-to-cart" type="button" aria-label="Tambah {{ $menu->nama_menu }}" data-add-menu data-id="{{ $menu->id_menu }}" data-name="{{ $menu->nama_menu }}" data-price="{{ $menu->harga }}">+</button>
                        @else
                            <span class="unavailable-label">Habis</span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="empty-state">Belum ada menu yang cocok dengan pencarian ini.</p>
            @endforelse
        </div>
    </section>
</main>
<footer class="site-footer"><a class="brand brand-footer" href="{{ route('home') }}"><span class="brand-mark">C</span><span>CIBRO <small>ARABICCA CAFFE</small></span></a><p>Good coffee, good company.</p><span>© {{ now()->year }} Cibro Arabicca Caffe</span></footer>

<div class="cart-scrim" data-cart-close></div>
<aside class="cart-drawer" aria-label="Keranjang pesanan" aria-hidden="true">
    <div class="cart-head"><div><p class="eyebrow dark-eyebrow">YOUR LITTLE ORDER</p><h2>Your cart <span data-cart-count>(0)</span></h2></div><button class="icon-button" type="button" data-cart-close aria-label="Tutup keranjang">×</button></div>
    <div class="cart-lines" data-cart-lines><p class="empty-cart">Your cart is waiting for something lovely.</p></div>
    <form method="POST" action="{{ route('orders.store') }}" class="cart-checkout" data-order-form>
        @csrf
        <label class="field-label">Nama (opsional)<input name="nama_pelanggan" maxlength="100" placeholder="Nama Anda"></label>
        <div class="cart-total"><span>Subtotal</span><strong data-cart-total>Rp 0</strong></div>
        <p class="cash-note">Dine in · Bayar tunai di kasir saat pesanan dikonfirmasi.</p>
        <button class="button button-green button-full" type="submit">Place dine-in order <span>→</span></button>
    </form>
</aside>
<button class="mobile-cart" type="button" data-cart-open><span>View cart <b data-mobile-count>0</b></span><strong data-mobile-total>Rp 0</strong><span>→</span></button>
@endsection
