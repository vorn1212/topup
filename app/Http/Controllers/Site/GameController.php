<?php

namespace App\Http\Controllers\Site;

use App\Enums\PackageType;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\Wallet\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Illuminate\Support\Str;

class GameController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $games = Game::query()
            ->active()
            ->withStartingPrice()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        // Search results are not indexed; later pages get their own canonical URL.
        $canonical = ($search === '' && $games->currentPage() > 1)
            ? $games->url($games->currentPage())
            : route('games.index');

        return view('site.games.index', compact('games', 'search', 'canonical'));
    }

    public function show(string $slug): View
    {
        $game = $this->activeGame($slug);

        return view('site.games.show', [
            'game' => $game,
            'packageGroups' => $this->packageGroups($game->products),
            'luckyBoxes' => $this->luckyBoxes($game),
        ]);
    }

    /** Lucky boxes on sale now. Their chances are worked out from the prizes that can be delivered. */
    private function luckyBoxes(Game $game): Collection
    {
        return $game->luckyBoxes()->active()->with('prizes.product')->get()->filter->isSellable()->values();
    }

        public function topUp(Request $request, string $slug, WalletService $wallets): View
    {
        $game = $this->activeGame($slug);
        $user = $request->user();

        // After logging in, bring the visitor back to this exact page.
        if (! $user) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $products = $game->products;
        // After a failed order the form comes back with the same package selected.
        $requested = (int) ($request->old('product_id') ?: $request->query('product'));
        $selected = $products->first(fn ($p) => $p->id === $requested && $p->is_available);

        // A lucky box chosen on the game page (?box=) or before a failed order.
        $luckyBoxes = $this->luckyBoxes($game);
        $requestedBox = (int) ($request->old('lucky_box_id') ?: $request->query('box'));
        $selectedKey = $luckyBoxes->contains('id', $requestedBox) ? 'L'.$requestedBox : $selected?->id;

        return view('site.games.topup', [
            'game' => $game,
            'products' => $products,
            'luckyBoxes' => $luckyBoxes,
            'packageGroups' => $this->packageGroups($products),
            'fields' => $game->fields,
            'selectedId' => $selectedKey,
            'user' => $user,
            'balance' => $user ? $wallets->getBalance($user) : null,
            'orderingReady' => Route::has('orders.store'),
            'validationReady' => filled($game->provider_category_id),
            'validateUrl' => route('games.validate-player', $game->slug),
            // One token per page view: a double click or the back button cannot charge twice.
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    /**
     * Special packages first, then the others. The label is null when the game has only one kind,
     * because a single heading would say nothing.
     *
     * @return list<array{label:?string,products:Collection}>
     */
    private function packageGroups(Collection $products): array
    {
        [$special, $other] = $products->partition(fn ($p) => $p->package_type === PackageType::Special);
        $both = $special->isNotEmpty() && $other->isNotEmpty();

        return collect([[PackageType::Special, $special], [PackageType::Other, $other]])
            ->filter(fn ($group) => $group[1]->isNotEmpty())
            ->map(fn ($group) => ['label' => $both ? $group[0]->label() : null, 'products' => $group[1]])
            ->values()
            ->all();
    }

    private function activeGame(string $slug): Game
    {
        return Game::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'fields',
                'products' => fn ($q) => $q->where('status', 'active'),
            ])
            ->firstOrFail();
    }
}
