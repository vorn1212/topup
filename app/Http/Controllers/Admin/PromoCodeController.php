<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePromoCodeRequest;
use App\Models\Game;
use App\Models\PromoCode;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PromoCodeController extends Controller
{
    public function index(): View
    {
        return view('admin.promo-codes.index', [
            'promos' => PromoCode::query()
                ->with('game:id,name')
                ->withCount('usedOrders')
                ->withSum('usedOrders', 'discount_amount')
                ->latest('id')
                ->paginate(25),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(SavePromoCodeRequest $request, AuditService $audit): RedirectResponse
    {
        $promo = PromoCode::create($request->promo());
        $audit->log('promo.created', $promo, [], $this->snapshot($promo));

        return redirect()->route('admin.promo-codes.index')->with('status', 'Promo code saved.');
    }

    public function edit(PromoCode $promoCode): View
    {
        return $this->form($promoCode);
    }

    public function update(SavePromoCodeRequest $request, PromoCode $promoCode, AuditService $audit): RedirectResponse
    {
        $old = $this->snapshot($promoCode);
        $promoCode->update($request->promo());
        $audit->log('promo.updated', $promoCode, $old, $this->snapshot($promoCode));

        return redirect()->route('admin.promo-codes.index')->with('status', 'Promo code saved.');
    }

    public function toggle(PromoCode $promoCode, AuditService $audit): RedirectResponse
    {
        $promoCode->update(['is_active' => ! $promoCode->is_active]);
        $audit->log('promo.toggled', $promoCode, ['is_active' => ! $promoCode->is_active], ['is_active' => $promoCode->is_active]);

        return back()->with('status', 'Promo code saved.');
    }

    /** Old orders keep the code and the discount they got. */
    public function destroy(PromoCode $promoCode, AuditService $audit): RedirectResponse
    {
        $old = $this->snapshot($promoCode);
        $promoCode->delete();
        $audit->log('promo.deleted', $promoCode, $old);

        return back()->with('status', 'Promo code deleted.');
    }

    private function form(?PromoCode $promo): View
    {
        return view('admin.promo-codes.form', [
            'promo' => $promo,
            'games' => Game::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** @return array<string,mixed> */
    private function snapshot(PromoCode $promo): array
    {
        return collect($promo->refresh()->attributesToArray())->except(['id', 'created_at', 'updated_at'])->all();
    }
}
