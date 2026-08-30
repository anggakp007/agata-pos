<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return ['amount' => 'required|numeric|gt:0', 'payment_method' => 'required|in:cash,transfer', 'payment_date' => 'required|date', 'notes' => 'nullable|string'];
    }
}
