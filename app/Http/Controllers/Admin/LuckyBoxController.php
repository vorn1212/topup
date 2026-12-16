<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveLuckyBoxRequest;
use App\Models\Game;
use App\Models\LuckyBox;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Lucky boxes: one price, one package picked at random after payment. Set up per game. */
class LuckyBoxController extends Controller
{
    public function index(): View
    {
        return view('admin.lucky-boxes.index', [
            'boxes' => LuckyBox::query()
                ->with(['game:id,name', 'prizes.product'])
                ->withCount(['orders as sold_count'])
                ->orderBy('game_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->paginate(25),
        ]);
    }

    public function create(Request $request): View
    {
        $game = Game::query()->find((int) $request->query('game', old('game_id')));

        return $this->form(null, $game);
    }

    public function store(SaveLuckyBoxRequest $request, AuditService $audit): RedirectResponse
    {
        $box = DB::transaction(function () use ($request) {
            $box = LuckyBox::create($request->box());
            $this->savePrizes($box, $request->prizes());

            return $box;
        });

        $audit->log('lucky_box.created', $box, [], $this->snapshot($box));

        return redirect()->route('admin.lucky-boxes.index')->with('status', 'Lucky box saved.');
    }

    public function edit(LuckyBox $luckyBox): View
    {
        return $this->form($luckyBox, $luckyBox->game);
    }

    public function update(SaveLuckyBoxRequest $request, LuckyBox $luckyBox, AuditService $audit): RedirectResponse
    {
        $old = $this->snapshot($luckyBox);

        DB::transaction(function () use ($request, $luckyBox) {
            $luckyBox->update($request->box());
            $this->savePrizes($luckyBox, $request->prizes());
        });

        $audit->log('lucky_box.updated', $luckyBox, $old, $this->snapshot($luckyBox));

        return redirect()->route('admin.lucky-boxes.index')->with('status', 'Lucky box saved.');
    }

    public function toggle(LuckyBox $luckyBox, AuditService $audit): RedirectResponse
    {
        $luckyBox->update(['is_active' => ! $luckyBox->is_active]);
        $audit->log('lucky_box.toggled', $luckyBox, ['is_active' => ! $luckyBox->is_active], ['is_active' => $luckyBox->is_active]);

        return back()->with('status', 'Lucky box saved.');
    }

    /** Old orders keep the box name and the prize they won. */
    public function destroy(LuckyBox $luckyBox, AuditService $audit): RedirectResponse
    {
        $old = $this->snapshot($luckyBox);
        $luckyBox->delete();
        $audit->log('lucky_box.deleted', $luckyBox, $old);

        return back()->with('status', 'Lucky box deleted.');
    }

    /** @param array<int,int> $prizes product id => weight */
    private function savePrizes(LuckyBox $box, array $prizes): void
    {
        $box->prizes()->whereNotIn('product_id', array_keys($prizes))->delete();

        foreach ($prizes as $productId => $weight) {
            $box->prizes()->updateOrCreate(['product_id' => $productId], ['weight' => $weight]);
        }
    }

    private function form(?LuckyBox $box, ?Game $game): View
    {
        return view('admin.lucky-boxes.form', [
            'box' => $box,
            'game' => $game,
            'games' => Game::query()->orderBy('name')->get(['id', 'name']),
            'products' => $game ? $game->products()->get() : collect(),
            'weights' => $box ? $box->prizes()->pluck('weight', 'product_id') : collect(),
        ]);
    }

    /** @return array<string,mixed> */
    private function snapshot(LuckyBox $box): array
    {
        $box->refresh();

        return collect($box->attributesToArray())->except(['id', 'created_at', 'updated_at'])->all()
            + ['prizes' => $box->prizes()->pluck('weight', 'product_id')->all()];
    }
}
