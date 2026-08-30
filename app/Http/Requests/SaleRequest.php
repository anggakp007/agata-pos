<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['items' => 'required|array|min:1', 'items.*.product_id' => 'required|exists:products,id', 'items.*.quantity' => 'required|integer|min:1', 'customer_id' => 'nullable|exists:customers,id', 'payment_method' => 'required|in:cash,transfer,credit', 'paid_amount' => 'required|numeric|min:0', 'discount' => 'nullable|numeric|min:0', 'notes' => 'nullable|string'];
    }

    public function withValidator($v)
    {
        $v->after(function ($v) {
            if ($this->payment_method === 'credit' && ! $this->customer_id) {
                $v->errors()->add('customer_id', 'Pelanggan wajib dipilih untuk transaksi hutang.');
            }
        });
    }
}
