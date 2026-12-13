<?php

namespace App\Http\Requests\Admin;

use App\Enums\PromoType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pricing.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $money = 'regex:/^\d{1,10}(\.\d{1,2})?$/';

        return [
            'code' => [
                'required', 'string', 'min:3', 'max:32', 'regex:/^[A-Z0-9_\-]+$/',
                Rule::unique('promo_codes', 'code')->ignore($this->route('promoCode')?->id),
            ],
            'type' => ['required', Rule::enum(PromoType::class)],
            'value' => array_merge(
                ['required', $money, 'numeric', 'gt:0'],
                $this->input('type') === PromoType::Percent->value ? ['max:100'] : [],
            ),
            'min_price' => ['nullable', $money],
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_uses_per_user' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when(filled($this->input('starts_at')), ['after:starts_at'])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'game_id.required' => __('Choose the game this code is for.'),
            'code.regex' => __('Use only letters, numbers, dashes and underscores.'),
            'value.regex' => __('Enter a number with at most 2 decimals.'),
            'min_price.regex' => __('Enter a number with at most 2 decimals.'),
        ];
    }

    /** @return array<string,mixed> */
    public function promo(): array
    {
        $data = $this->validated();

        foreach (['min_price', 'max_uses', 'max_uses_per_user', 'starts_at', 'expires_at'] as $key) {
            $data[$key] = $data[$key] ?? null;
        }

        $data['is_active'] = $this->boolean('is_active');

        return $data;
    }
}
