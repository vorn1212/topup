<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveLuckyBoxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pricing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            // The game is chosen once, when the box is made: its prizes are that game's packages.
            'game_id' => [$this->route('luckyBox') ? 'prohibited' : 'required', 'integer', 'exists:games,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
            'weights' => ['required', 'array', 'max:500'],
            'weights.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'price.regex' => __('Enter a number with at most 2 decimals.'),
            'weights.required' => __('Give at least one package a chance.'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $prizes = $this->prizes();

            if ($prizes === []) {
                $validator->errors()->add('weights', __('Give at least one package a chance.'));

                return;
            }

            $products = Product::query()->where('game_id', $this->gameId())->whereKey(array_keys($prizes))->get();

            if ($products->count() !== count($prizes)) {
                $validator->errors()->add('weights', __('Every prize must be a package of this game.'));

                return;
            }

            // On average a box may not cost more than it sells for. One prize may (the jackpot).
            $total = array_sum($prizes);
            $sum = $products->reduce(fn ($carry, $p) => Money::add($carry, Money::mul((string) $p->provider_cost, (string) $prizes[$p->id])), '0');

            if (Money::cmp(Money::div($sum, (string) $total), (string) $this->input('price')) > 0) {
                $validator->errors()->add('price', __('The average prize costs :cost. Raise the price or give cheaper prizes a bigger chance.', [
                    'cost' => Money::display(Money::div($sum, (string) $total)),
                ]));
            }
        }];
    }

    public function gameId(): int
    {
        return (int) ($this->route('luckyBox')?->game_id ?? $this->input('game_id'));
    }

    /** @return array<int,int> product id => weight, only the packages that were given a chance */
    public function prizes(): array
    {
        return collect((array) $this->input('weights', []))
            ->mapWithKeys(fn ($weight, $id) => [(int) $id => (int) $weight])
            ->filter(fn ($weight, $id) => $id > 0 && $weight > 0)
            ->all();
    }

    /** @return array<string,mixed> */
    public function box(): array
    {
        $data = collect($this->validated())->only(['name', 'description', 'price', 'sort_order'])->all();
        $data['description'] = $data['description'] ?? null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $this->boolean('is_active');

        if (! $this->route('luckyBox')) {
            $data['game_id'] = $this->gameId();
        }

        return $data;
    }
}
