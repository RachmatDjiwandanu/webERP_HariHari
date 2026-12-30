<?php

namespace App\Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculatePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode_promo' => ['required_without:id_promotion', 'nullable', 'string', 'max:30'],
            'id_promotion' => ['required_without:kode_promo', 'nullable', 'integer'],
            'total_belanja' => ['required', 'numeric', 'min:0'],
            'id_customer' => ['nullable', 'integer', 'exists:customers,id_customer'],
            'tanggal' => ['nullable', 'date'],
        ];
    }
}
