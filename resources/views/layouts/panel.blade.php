@extends('layouts.app')
@section('body')
<div class="panel-shell">
    <aside class="panel-sidebar">
        <a class="brand panel-brand" href="{{ route('panel.dashboard') }}"><span class="brand-mark">C</span><span>CIBRO <small>ARABICCA CAFFE</small></span></a>
        <p class="sidebar-label">WORKSPACE</p>
        <nav class="panel-nav">
            <a href="{{ route('panel.dashboard') }}" @class(['active' => request()->routeIs('panel.dashboard')])><span>◫</span> Overview</a>
            <a href="{{ route('panel.pos') }}" @class(['active' => request()->routeIs('panel.pos')])><span>▣</span> Cashier POS</a>
            @if(auth()->user()->role === 'ADMIN')<a href="{{ route('panel.menu') }}" @class(['active' => request()->routeIs('panel.menu')])><span>☷</span> Menu & categories</a>@endif
            <a href="{{ route('panel.onsite') }}" @class(['active' => request()->routeIs('panel.onsite')])><span>⌂</span> On-site orders</a>
            <a href="{{ route('panel.transactions') }}" @class(['active' => request()->routeIs('panel.transactions') || request()->routeIs('panel.receipt')])><span>↗</span> Transactions</a>
            <a href="{{ route('panel.inventory') }}" @class(['active' => request()->routeIs('panel.inventory')])><span>▤</span> Inventory</a>
            <a href="{{ route('panel.reports') }}" @class(['active' => request()->routeIs('panel.reports')])><span>▥</span> Reports</a>
            @if(auth()->user()->role === 'ADMIN')<a href="{{ route('panel.users') }}" @class(['active' => request()->routeIs('panel.users')])><span>♙</span> Team access</a>@endif
        </nav>
        <div class="sidebar-bottom"><div class="staff-avatar">{{ strtoupper(substr(auth()->user()->nama_pengguna, 0, 1)) }}</div><div class="staff-ident"><strong>{{ auth()->user()->nama_pengguna }}</strong><small>{{ auth()->user()->role }}</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" aria-label="Logout">↗</button></form></div>
    </aside>
    <main class="panel-main">
        <header class="panel-topbar"><div><span class="topbar-crumb">CIBRO /</span> @yield('section', 'Overview')</div><span class="topbar-date">{{ now()->translatedFormat('l, d F Y') }}</span><button class="mobile-nav-toggle" type="button" data-nav-toggle aria-label="Buka navigasi">☰</button></header>
        <section class="panel-content">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            @yield('content')
        </section>
    </main>
</div>
@endsection
