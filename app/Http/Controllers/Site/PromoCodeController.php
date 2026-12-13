<?php

namespace App\Http\Controllers\Site;

use App\Exceptions\OrderRejectedException;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\Pricing\PromoCodeService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The "Apply" button: what every package of a game costs with the code. A preview only; ordering checks it again. */
class PromoCodeController extends Controller
{
    public function __invoke(Request $request, string $slug, PromoCodeService $promos): JsonResponse
    {
        $game = Game::query()->active()->where('slug', $slug)->firstOrFail();
        $code = $request->input('code');

        try {
            $promo = $promos->usable(is_string($code) ? $code : '', $request->user());
        } catch (OrderRejectedException $e) {
            return response()->json(['message' => __($e->getMessage())], 422);
        }

        $prices = [];

        foreach ($game->products()->where('status', 'active')->where('is_available', true)->get() as $product) {
            if ($quote = $promos->quote($promo, $product)) {
                $prices['p'.$product->id] = [
                    'raw' => $quote['price'],
                    'price' => Money::display($quote['price'], $product->currency),
                    'discount' => Money::display($quote['discount'], $product->currency),
                ];
            }
        }

        if ($prices === []) {
            return response()->json(['message' => __('This promo code does not work with this game.')], 422);
        }

        return response()->json(['code' => $promo->code, 'prices' => $prices]);
    }
}
