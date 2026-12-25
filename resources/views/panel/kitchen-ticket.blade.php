@extends('layouts.panel')
@section('title', 'Kitchen ticket '.$reference.' — Cibro')
@section('section', 'Kitchen ticket')
@section('content')
<div class="page-heading no-print">
    <div><p class="eyebrow dark-eyebrow">BARISTA / KITCHEN</p><h1>One order, coming up.</h1><p>Tiket dapur tanpa informasi pembayaran.</p></div>
    <button class="button button-green" type="button" onclick="window.print()">Print kitchen ticket ↗</button>
</div>
<article class="kitchen-ticket">
    <div class="ticket-brand"><span>CIBRO · BARISTA TICKET</span><strong>{{ $reference }}</strong><small>{{ $placedAt->format('d M Y · H:i') }}</small></div>
    @if($guest)<p class="ticket-guest">DINE IN · {{ $guest }}</p>@endif
    <div class="ticket-lines">
        @foreach($lines as $line)
            <div class="ticket-line"><strong>{{ $line->jumlah }} ×</strong><span>{{ $line->menu->nama_menu }}@if($line->catatan_pesanan)<small>✳ {{ $line->catatan_pesanan }}</small>@endif</span></div>
        @endforeach
    </div>
    <p class="ticket-footer">PLEASE PREPARE FRESH · THANK YOU</p>
</article>
<div class="receipt-actions no-print"><a href="{{ url()->previous() }}" class="back-link">← Back to orders</a><button class="button button-green" type="button" onclick="window.print()">Print ticket <span>↗</span></button></div>
@endsection
