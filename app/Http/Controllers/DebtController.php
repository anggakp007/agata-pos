<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Payable;
use App\Models\Receivable;
use App\Services\DebtService;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function receivables(Request $r)
    {
        $rows = Receivable::where('store_id', $r->user()->store_id)->with(['customer', 'sale', 'payments'])->latest()->paginate(20);

        return view('debts.index', ['rows' => $rows, 'type' => 'receivable']);
    }

    public function payables(Request $r)
    {
        $rows = Payable::where('store_id', $r->user()->store_id)->with(['supplier', 'purchase', 'payments'])->latest()->paginate(20);

        return view('debts.index', ['rows' => $rows, 'type' => 'payable']);
    }

    public function payReceivable(PaymentRequest $r, Receivable $receivable, DebtService $s)
    {
        abort_unless($receivable->store_id === $r->user()->store_id, 404);
        $s->payReceivable($receivable, $r->validated(), $r->user());

        return back()->with('success', 'Pembayaran piutang dicatat.');
    }

    public function payPayable(PaymentRequest $r, Payable $payable, DebtService $s)
    {
        abort_unless($payable->store_id === $r->user()->store_id, 404);
        $s->payPayable($payable, $r->validated(), $r->user());

        return back()->with('success','Pembayaran hutang dicatat.');
    }
}
