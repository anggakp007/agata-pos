<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return ['product_id' => 'required|exists:products,id', 'direction' => 'required|in:in,out', 'quantity' => 'required|integer|min:1', 'reason' => 'required|in:Barang rusak,Barang hilang,Selisih stok,Bonus,Koreksi,Lainnya', 'notes' => 'nullable|string'];
    }
}
