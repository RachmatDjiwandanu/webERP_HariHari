<?php

namespace App\Modules\CRM\Http\Requests;

use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('kode_promo')) {
            $this->merge([
                'kode_promo' => strtoupper(trim((string) $this->input('kode_promo'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode_promo' => ['required', 'string', 'max:30', Rule::unique('promotions', 'kode_promo')],
            'nama_promo' => ['required', 'string', 'max:100'],
            'tipe_diskon' => ['required', 'string', Rule::in(DiscountType::values())],
            'nilai_diskon' => ['required', 'numeric', 'gt:0'],
            'min_belanja' => ['nullable', 'numeric', 'min:0'],
            'target_pelanggan' => ['required', 'string', Rule::in(PromotionTarget::values())],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['sometimes', 'string', Rule::in(PromotionStatus::values())],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    $this->input('tipe_diskon') === DiscountType::Persen->value
                    && is_numeric($this->input('nilai_diskon'))
                    && (float) $this->input('nilai_diskon') > 100
                ) {
                    $validator->errors()->add('nilai_diskon', 'Nilai diskon persen tidak boleh melebihi 100.');
                }
            },
        ];
    }
}
