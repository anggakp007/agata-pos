<?php

namespace App\Services;

use App\Models\Payable;
use App\Models\PayablePayment;
use App\Models\Receivable;
use App\Models\ReceivablePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtService
{
    public function payReceivable(Receivable $r, array $d, $user)
    {
        return DB::transaction(function () use ($r, $d, $user) {
            $r = Receivable::lockForUpdate()->findOrFail($r->id);
            if ($d['amount'] > $r->remaining_amount) {
                throw ValidationException::withMessages(['amount' => 'Pembayaran melebihi sisa piutang.']);
            }$r->increment('paid_amount', $d['amount']);
            $r->decrement('remaining_amount', $d['amount']);
            $r->refresh();
            $r->update(['status' => $r->remaining_amount <= 0 ? 'paid' : 'partial']);
            $r->sale()->update(['paid_amount' => $r->paid_amount, 'remaining_amount' => $r->remaining_amount, 'payment_status' => $r->status]);

            return ReceivablePayment::create($d + ['receivable_id' => $r->id, 'user_id' => $user->id]);
        });
    }

    public function payPayable(Payable $p, array $d, $user)
    {
        return DB::transaction(function () use ($p, $d, $user) {
            $p = Payable::lockForUpdate()->findOrFail($p->id);
            if ($d['amount'] > $p->remaining_amount) {
                throw ValidationException::withMessages(['amount' => 'Pembayaran melebihi sisa hutang.']);
            }$p->increment('paid_amount', $d['amount']);
            $p->decrement('remaining_amount', $d['amount']);
            $p->refresh();
            $p->update(['status' => $p->remaining_amount <= 0 ? 'paid' : 'partial']);
            $p->purchase()->update(['paid_amount' => $p->paid_amount, 'remaining_amount' => $p->remaining_amount, 'payment_status' => $p->status]);

            return PayablePayment::create($d + ['payable_id' => $p->id, 'user_id' => $user->id]);
        });
    }
}
