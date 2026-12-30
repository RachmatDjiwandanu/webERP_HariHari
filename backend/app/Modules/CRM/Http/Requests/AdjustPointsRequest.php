<?php

namespace App\Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustPointsRequest extends FormRequest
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
            'operation' => ['required', 'string', Rule::in(['earn', 'add', 'redeem'])],
            'amount' => ['required_if:operation,earn', 'nullable', 'numeric', 'min:0'],
            'points' => ['required_if:operation,add,redeem', 'nullable', 'integer', 'min:1'],
        ];
    }
}
