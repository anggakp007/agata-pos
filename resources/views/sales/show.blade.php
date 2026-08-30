@extends('layouts.app')

@push('styles')
<style>
    .receipt-actions { max-width: 600px; margin: 18px auto 0; padding: 13px; display: flex; justify-content: center; gap: 10px; border: 1px solid #e2ebe6; border-radius: 16px; background: rgba(255,255,255,.82); box-shadow: 0 8px 24px rgba(7,63,45,.07); backdrop-filter: blur(8px); }
    .receipt-actions .btn { min-height: 46px; padding: 10px 20px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 11px; font-size: 14px; font-weight: 600; transition: transform .18s ease, box-shadow .18s ease, background .18s ease; }
    .receipt-actions .btn:hover { transform: translateY(-2px); }
    .receipt-actions .btn-print { color: #087443; border: 1px solid #b9dfcd; background: #effaf4; }
    .receipt-actions .btn-print:hover { color: #075c37; border-color: #79c49e; background: #e2f6eb; box-shadow: 0 7px 16px rgba(8,116,67,.12); }
    .receipt-actions .btn-new { min-width: 170px; color: #fff; border: 0; background: linear-gradient(100deg,#1ca969,#138956); box-shadow: 0 7px 16px rgba(19,137,86,.2); }
    .receipt-actions .btn-new:hover { color: #fff; box-shadow: 0 10px 22px rgba(19,137,86,.28); }
    .receipt-actions .btn i { font-size: 17px; }
    @media (max-width: 575px) { .receipt-actions { margin-top: 12px; padding: 10px; } .receipt-actions .btn { flex: 1; padding-inline: 12px; } .receipt-actions .btn-new { min-width: 0; } }
</style>
@endpush

@if(request()->boolean('print'))
@push('scripts')
<script>window.addEventListener('load',()=>window.setTimeout(()=>window.print(),250));</script>
@endpush
@endif

@section('content')
<div class="receipt card p-4 mx-auto" style="max-width:600px">
    <div class="text-center"><h2>AGATA POS</h2><b>{{ auth()->user()->store->name }}</b><div>{{ auth()->user()->store->address }}</div></div>
    <hr>
    <div class="d-flex justify-content-between"><span>{{ $sale->invoice_number }}</span><span>{{ $sale->transaction_date->format('d/m/Y H:i') }}</span></div>
    <div>Kasir: {{ $sale->user->name }}</div><div>Customer: {{ $sale->customer?->name ?? 'Umum' }}</div>
    <hr>
    @foreach($sale->items as $item)
        <div class="d-flex justify-content-between"><span>{{ $item->product->name }}<small class="d-block">{{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }}</small></span><b>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</b></div>
    @endforeach
    <hr>
    @foreach([['Subtotal',$sale->subtotal],['Diskon',$sale->discount],['Total',$sale->grand_total],['Bayar',$sale->paid_amount],['Kembalian',$sale->change_amount],['Sisa',$sale->remaining_amount]] as $summary)
        <div class="d-flex justify-content-between"><span>{{ $summary[0] }}</span><b>Rp {{ number_format($summary[1], 0, ',', '.') }}</b></div>
    @endforeach
    <p class="mt-2">Pembayaran: <b>{{ $sale->payment_method }}</b></p>
    <div class="text-center mt-4"><b>Terima kasih</b><small class="d-block">Powered by AGATA Digital</small></div>
</div>

<div class="receipt-actions no-print">
    <button type="button" onclick="window.print()" class="btn btn-print"><i class="bi bi-printer-fill"></i><span>Cetak Struk</span></button>
    <a href="{{ route('pos') }}" class="btn btn-new"><i class="bi bi-plus-circle-fill"></i><span>Transaksi Baru</span></a>
</div>
@endsection
