<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Days shown in the sales chart and the money cards. */
    public const DAYS = 7;

    public function __invoke(Request $request, ReportService $reports): View
    {
        $user = $request->user();
        $to = Carbon::now()->endOfDay();
        $from = $to->copy()->subDays(self::DAYS - 1)->startOfDay();

        // Money figures (sales, profit, wallets) only for staff who may open the reports.
        $canSeeMoney = $user->can('reports.view');
        $canSeeOrders = $user->can('orders.view');

        $summary = $canSeeMoney ? $reports->summary($from, $to) : null;
        $daily = $canSeeMoney ? $reports->daily($from, $to) : collect();
        $games = $canSeeMoney ? $reports->topGames($from, $to, 5) : collect();

        $orderCounts = $canSeeOrders
            ? Order::query()->toBase()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')
            : collect();
        $count = fn (OrderStatus ...$statuses): int => (int) collect($statuses)->sum(fn (OrderStatus $s) => (int) ($orderCounts[$s->value] ?? 0));

        return view('admin.dashboard', [
            'from' => $from,
            'to' => $to,
            'canSeeMoney' => $canSeeMoney,
            'canSeeOrders' => $canSeeOrders,
            'summary' => $summary,
            'daily' => $daily,
            'games' => $games,
            'currency' => $reports->currency(),
            'orderStats' => [
                'pending' => $count(OrderStatus::Pending, OrderStatus::Processing),
                'completed' => $count(OrderStatus::Completed),
                'failed' => $count(OrderStatus::Failed, OrderStatus::Cancelled, OrderStatus::Refunding, OrderStatus::Refunded),
            ],
            'recentOrders' => $canSeeOrders
                ? Order::query()->with(['user:id,name', 'game:id,slug,logo'])->latest('id')->limit(6)->get()
                : collect(),
            'totalUsers' => User::where('role', UserRole::User->value)->count(),
            'activeUsers' => User::where('role', UserRole::User->value)
                ->where('status', UserStatus::Active->value)->count(),
            'suspendedUsers' => User::where('role', UserRole::User->value)
                ->where('status', UserStatus::Suspended->value)->count(),
            'staff' => User::whereIn('role', UserRole::staffValues())->orderBy('role')->get(),
        ]);
    }
}
