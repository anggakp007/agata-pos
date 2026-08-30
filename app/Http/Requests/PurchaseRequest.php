<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return ['supplier_id' => 'required|exists:suppliers,id', 'items' => 'required|array|min:1', 'items.*.product_id' => 'required|exists:products,id', 'items.*.product_unit_id' => 'nullable|exists:product_units,id', 'items.*.quantity' => 'required|integer|min:1', 'items.*.purchase_price' => 'required|numeric|min:0', 'paid_amount' => 'required|numeric|min:0', 'notes' => 'nullable|string'];
    }
}
