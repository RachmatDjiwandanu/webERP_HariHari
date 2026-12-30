<?php

namespace App\Modules\CRM\Http\Requests;

use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Promotion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePromotionRequest extends FormRequest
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
        /** @var Promotion|int|string|null $promotion */
        $promotion = $this->route('promotion');
        $promotionId = $promotion instanceof Promotion ? $promotion->id_promotion : $promotion;

        return [
            'kode_promo' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('promotions', 'kode_promo')->ignore($promotionId, 'id_promotion'),
            ],
            'nama_promo' => ['sometimes', 'required', 'string', 'max:100'],
            'tipe_diskon' => ['sometimes', 'required', 'string', Rule::in(DiscountType::values())],
            'nilai_diskon' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'min_belanja' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'target_pelanggan' => ['sometimes', 'required', 'string', Rule::in(PromotionTarget::values())],
            'tanggal_mulai' => ['sometimes', 'required', 'date'],
            'tanggal_selesai' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'required', 'string', Rule::in(PromotionStatus::values())],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Promotion|null $promotion */
                $promotion = $this->route('promotion');

                $tipeDiskon = $this->input('tipe_diskon', $promotion?->tipe_diskon);
                $nilaiDiskon = $this->input('nilai_diskon', $promotion?->nilai_diskon);

                if (
                    $tipeDiskon === DiscountType::Persen->value
                    && is_numeric($nilaiDiskon)
                    && (float) $nilaiDiskon > 100
                ) {
                    $validator->errors()->add('nilai_diskon', 'Nilai diskon persen tidak boleh melebihi 100.');
                }

                $tanggalMulai = $this->input('tanggal_mulai', $promotion?->tanggal_mulai?->toDateString());
                $tanggalSelesai = $this->input('tanggal_selesai', $promotion?->tanggal_selesai?->toDateString());

                if ($tanggalMulai && $tanggalSelesai && strtotime((string) $tanggalSelesai) < strtotime((string) $tanggalMulai)) {
                    $validator->errors()->add('tanggal_selesai', 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
                }
            },
        ];
    }
}
