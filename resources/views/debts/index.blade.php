@extends('layouts.app')

@push('styles')
<style>
    .payment-modal .modal-dialog { max-width: 520px; }
    .payment-modal .modal-content { overflow: hidden; border: 0; border-radius: 22px; box-shadow: 0 24px 70px rgba(5, 47, 35, .24); }
    .payment-modal .modal-header { position: relative; padding: 24px 26px 20px; color: #fff; border: 0; background: linear-gradient(125deg, #073f2d, #15915a); }
    .payment-modal .modal-header::after { content: ''; position: absolute; width: 120px; height: 120px; top: -65px; right: 42px; border-radius: 50%; background: rgba(255,255,255,.08); }
    .payment-modal .modal-title-icon { width: 42px; height: 42px; display: grid; place-items: center; flex: 0 0 auto; border-radius: 12px; background: rgba(255,255,255,.15); font-size: 20px; }
    .payment-modal .btn-close { position: relative; z-index: 1; filter: invert(1); opacity: .75; }
    .payment-modal .modal-body { padding: 24px 26px 12px; }
    .payment-modal .balance-box { margin-bottom: 22px; padding: 15px 17px; display: flex; align-items: center; justify-content: space-between; border: 1px solid #ccebdd; border-radius: 14px; background: #eefaf4; }
    .payment-modal .balance-box span { color: #65776e; font-size: 13px; }
    .payment-modal .balance-box strong { color: #087443; font-size: 22px; }
    .payment-modal .form-label { margin-bottom: 7px; color: #43544c; font-size: 13px; font-weight: 600; }
    .payment-modal .input-group-text { color: #168a57; border-color: #dce6e0; background: #f6faf8; }
    .payment-modal .form-control, .payment-modal .form-select { min-height: 48px; border-color: #dce6e0; border-radius: 11px; }
    .payment-modal .input-group .form-control { border-radius: 0 11px 11px 0; }
    .payment-modal textarea.form-control { min-height: 88px; resize: vertical; }
    .payment-modal .form-control:focus, .payment-modal .form-select:focus { border-color: #22a96a; box-shadow: 0 0 0 .22rem rgba(25, 160, 100, .12); }
    .payment-modal .modal-footer { padding: 12px 26px 25px; gap: 10px; border: 0; }
    .payment-modal .btn-pay { min-height: 46px; padding-inline: 22px; border: 0; border-radius: 11px; font-weight: 600; background: linear-gradient(100deg, #1ca969, #138956); box-shadow: 0 8px 18px rgba(19, 137, 86, .2); }
    .payment-modal .btn-cancel { min-height: 46px; padding-inline: 18px; border-radius: 11px; }
    .modal-backdrop.show { opacity: .58; backdrop-filter: blur(3px); }
    @media (max-width: 575px) { .payment-modal .modal-dialog { margin: .75rem; } .payment-modal .modal-content { border-radius: 18px; } .payment-modal .modal-header, .payment-modal .modal-body { padding-left: 20px; padding-right: 20px; } .payment-modal .modal-footer { padding: 10px 20px 22px; } }
</style>
@endpush

@section('content')
@php($isR = $type === 'receivable')
<h2>{{ $isR ? 'Piutang Pelanggan' : 'Hutang Supplier' }}</h2>
<div class="card p-3 my-3"><small>Total Aktif</small><h3 class="text-success">Rp {{ number_format($rows->sum('remaining_amount'), 0, ',', '.') }}</h3></div>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ $isR ? 'Customer' : 'Supplier' }}</th><th>{{ $isR ? 'Invoice' : 'Nomor Pembelian' }}</th><th>Tanggal</th><th>Original</th><th>Paid</th><th>Sisa</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach($rows as $row)
<tr><td>{{ $isR ? $row->customer->name : $row->supplier->name }}</td><td>{{ $isR ? $row->sale->invoice_number : $row->purchase->purchase_number }}</td><td>{{ $row->created_at->format('d/m/Y') }}</td><td>Rp {{ number_format($row->original_amount, 0, ',', '.') }}</td><td>Rp {{ number_format($row->paid_amount, 0, ',', '.') }}</td><td><b>Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</b></td><td><span class="badge text-bg-{{ $row->status === 'paid' ? 'success' : 'warning' }}">{{ $row->status }}</span></td><td>@if($row->remaining_amount > 0)<div class="action-group"><button class="btn btn-icon btn-success" data-bs-toggle="modal" data-bs-target="#pay{{ $row->id }}" title="Bayar {{ $isR ? 'piutang' : 'hutang' }}" aria-label="Bayar {{ $isR ? 'piutang' : 'hutang' }}"><i class="bi bi-wallet2"></i></button></div>@else<span class="text-muted">—</span>@endif</td></tr>
<div class="modal fade payment-modal" id="pay{{ $row->id }}" tabindex="-1" aria-labelledby="payTitle{{ $row->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" action="{{ $isR ? route('receivables.pay', $row) : route('payables.pay', $row) }}">@csrf
<div class="modal-header"><div class="d-flex align-items-center gap-3"><span class="modal-title-icon"><i class="bi bi-cash-coin"></i></span><span><h5 class="modal-title mb-1" id="payTitle{{ $row->id }}">Catat Pembayaran</h5><small class="opacity-75">{{ $isR ? $row->customer->name : $row->supplier->name }}</small></span></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
<div class="modal-body"><div class="balance-box"><span>Sisa {{ $isR ? 'piutang' : 'hutang' }}</span><strong>Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</strong></div><div class="mb-3"><label class="form-label" for="amount{{ $row->id }}">Nominal Pembayaran</label><div class="input-group"><span class="input-group-text">Rp</span><input id="amount{{ $row->id }}" class="form-control" type="number" min="1" max="{{ $row->remaining_amount }}" name="amount" placeholder="0" required></div><small class="text-muted">Maksimal Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</small></div><div class="row g-3"><div class="col-sm-6"><label class="form-label" for="date{{ $row->id }}">Tanggal</label><input id="date{{ $row->id }}" class="form-control" type="date" name="payment_date" value="{{ today()->toDateString() }}" required></div><div class="col-sm-6"><label class="form-label" for="method{{ $row->id }}">Metode</label><select id="method{{ $row->id }}" class="form-select" name="payment_method"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></div></div><div class="mt-3"><label class="form-label" for="notes{{ $row->id }}">Catatan <span class="fw-normal text-muted">(opsional)</span></label><textarea id="notes{{ $row->id }}" class="form-control" name="notes" placeholder="Tambahkan catatan pembayaran..."></textarea></div></div>
<div class="modal-footer"><button type="button" class="btn btn-light btn-cancel" data-bs-dismiss="modal">Batal</button><button class="btn btn-success btn-pay"><i class="bi bi-check2-circle me-1"></i> Simpan Pembayaran</button></div>
</form></div></div>
@endforeach
</tbody></table></div></div>{{ $rows->links() }}
@endsection
