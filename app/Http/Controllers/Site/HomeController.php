<?php

namespace App\Http\Controllers\Site;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Order;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('site.home', [
            'games' => Game::query()
                ->active()
                ->withStartingPrice()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(12)
                ->get(),
            'recent' => $this->recentTopUps(),
        ]);
    }

    /**
     * The latest completed orders for the "Recent top-ups" list. Only a masked first name, the game,
     * the package and the time leave the server: no player ID, e-mail, price or order number.
     *
     * @return list<array{name:string, game:string, package:string, at:\Illuminate\Support\Carbon}>
     */
    private function recentTopUps(): array
    {
        return Order::query()
            ->where('status', OrderStatus::Completed->value)
            ->whereNotNull('completed_at')
            ->with('user:id,name')
            ->latest('completed_at')
            ->limit(6)
            ->get(['id', 'user_id', 'game_name', 'product_name', 'completed_at'])
            ->map(fn (Order $order) => [
                'name' => self::mask((string) $order->user?->name),
                'game' => $order->game_name,
                'package' => $order->product_name,
                'at' => $order->completed_at,
            ])
            ->all();
    }

    /** "Sokha Chan" becomes "so****". */
    public static function mask(string $name): string
    {
        $first = Str::lower(Str::substr(trim($name), 0, 2));

        return ($first === '' ? '**' : $first).'****';
    }
}
