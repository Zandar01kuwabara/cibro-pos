@extends('layouts.panel')
@section('title', 'Transactions — Cibro')
@section('section', 'Transactions')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow dark-eyebrow">THE SALES LEDGER</p><h1>Every cup, accounted for.</h1><p>Riwayat transaksi dan struk pembayaran.</p></div>
</div>
<form class="filter-bar panel-card" method="GET">
    <label class="field-label">From<input type="date" name="from" value="{{ request('from') }}"></label>
    <label class="field-label">To<input type="date" name="to" value="{{ request('to') }}"></label>
    <button class="button button-green button-small">Apply filter</button>
    <a class="text-link" href="{{ route('panel.transactions') }}">Clear</a>
</form>
<section class="panel-card recent-card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Reference</th><th>Date & time</th><th>Cashier</th><th>Amount</th><th>Status</th><th>Correction</th><th></th></tr></thead>
            <tbody>
            @forelse($transactions as $transaction)
                <tr>
                    <td class="mono">{{ $transaction->nomor_transaksi }}</td>
                    <td>{{ $transaction->waktu_transaksi->format('d M Y · H:i') }}</td>
                    <td>{{ $transaction->kasir->nama_pengguna }}</td>
                    <td class="money">Rp {{ number_format($transaction->total_pembayaran, 0, ',', '.') }}</td>
                    <td><span class="status-pill {{ $transaction->status_transaksi === 'SELESAI' ? 'status-on' : 'status-off' }}">{{ $transaction->status_transaksi }}</span></td>
                    <td>
                        @if($transaction->alasan_koreksi)
                            <small>{{ $transaction->alasan_koreksi }}<br>oleh {{ $transaction->adminKoreksi?->nama_pengguna }} · {{ $transaction->waktu_koreksi?->format('d/m/Y H:i') }}</small>
                        @elseif(auth()->user()->role === 'ADMIN' && $transaction->status_transaksi === 'SELESAI')
                            <button class="text-link" type="button" data-dialog-open="correction-{{ $transaction->id_transaksi }}">Correct / cancel</button>
                            <dialog class="correction-dialog" id="correction-{{ $transaction->id_transaksi }}">
                                <div class="dialog-heading"><div><p class="eyebrow dark-eyebrow">ADMIN AUDIT</p><h2>Correct transaction</h2><small>{{ $transaction->nomor_transaksi }}</small></div><button class="icon-button" type="button" data-dialog-close aria-label="Close dialog">×</button></div>
                                <form method="POST" action="{{ route('panel.transactions.correct', $transaction) }}" data-correction-form>
                                    @csrf
                                    <label class="field-label">Action<select name="action" data-correction-action><option value="adjust">Adjust item quantities</option><option value="cancel">Cancel transaction</option></select></label>
                                    <div class="correction-fields" data-correction-fields>
                                        @foreach($transaction->detail as $index => $line)
                                            <div class="correction-item">
                                                <input type="hidden" name="items[{{ $index }}][id_detail_transaksi]" value="{{ $line->id_detail_transaksi }}">
                                                <span>{{ $line->menu->nama_menu }} <small>· Rp {{ number_format($line->harga_satuan, 0, ',', '.') }} / item</small></span>
                                                <label class="field-label">Qty<input type="number" name="items[{{ $index }}][jumlah]" min="0" max="100" value="{{ $line->jumlah }}" required></label>
                                            </div>
                                        @endforeach
                                        <label class="field-label">Cash received (Rp)<input type="number" name="uang_diterima" min="0" step="1" value="{{ (int) $transaction->uang_diterima }}" required></label>
                                    </div>
                                    <label class="field-label">Correction reason<textarea name="alasan_koreksi" minlength="5" maxlength="1000" required></textarea></label>
                                    <button class="button button-green button-full" type="submit">Save audited correction</button>
                                </form>
                            </dialog>
                        @else
                            <span class="muted-copy">—</span>
                        @endif
                    </td>
                    <td><a class="table-link" href="{{ route('panel.receipt', $transaction) }}">Receipt →</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $transactions->links() }}</div>
</section>
@endsection
