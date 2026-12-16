<?php

namespace App\Jobs;

use App\Exceptions\TelegramException;
use App\Models\Order;
use App\Services\Notifications\TelegramBot;
use App\Services\TopUp\PlayerFields;
use App\Support\Money;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Posts a completed top-up to the shop's Telegram channel or group. It runs on the queue, so a slow or broken
 * Telegram never delays or breaks an order.
 */
class SendTopUpToTelegramJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 4;

    public int $timeout = 30;

    /** @var list<int> */
    public array $backoff = [15, 60, 300];

    public function __construct(public int $orderId)
    {
        $this->onQueue('default');
    }

    /** Queue the message once the order is really saved. Never throws. */
    public static function afterCompletion(Order $order): void
    {
        if (! app(TelegramBot::class)->isReady()) {
            return;
        }

        $id = (int) $order->id;

        DB::afterCommit(function () use ($id) {
            try {
                self::dispatch($id);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    public function handle(TelegramBot $bot): void
    {
        $order = Order::query()->with(['game', 'product'])->find($this->orderId);

        if (! $order || ! $bot->isReady()) {
            return;
        }

        try {
            $bot->send(self::message($order));
        } catch (TelegramException $e) {
            if ($e->permanent) {
                $this->fail($e);
            } elseif ($e->retryAfter > 0 && $this->attempts() < $this->tries) {
                $this->release($e->retryAfter + 1);
            } else {
                throw $e;
            }
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Telegram message not sent', ['order' => $this->orderId, 'error' => $exception->getMessage()]);
    }

    /** The channel may be public: no name, e-mail or profit, and the in-game ID is partly hidden. */
    public static function message(Order $order): string
    {
        $lines = [
            '✅ <b>Top-up completed</b>',
            '',
            '🎮 Game: <b>'.e($order->game?->name ?? '-').'</b>',
            '💎 Package: <b>'.e($order->product?->name ?? '-').'</b>',
            '👤 Player ID: <code>'.e(self::mask(PlayerFields::identity((array) $order->player_fields))).'</code>',
            '💵 Paid: <b>'.e(Money::display((string) $order->selling_price)).'</b>',
        ];

        if (filled($order->lucky_box_name)) {
            $lines[] = '🎁 Lucky box: '.e($order->lucky_box_name);
        }

        if (filled($order->promo_code)) {
            $lines[] = '🏷 Promo code: '.e($order->promo_code).' (−'.e(Money::display((string) $order->discount_amount)).')';
        }

        $lines[] = '🧾 Order: <code>'.e($order->order_number).'</code>';
        $lines[] = '🕒 '.($order->completed_at ?? now())->format('Y-m-d H:i');

        return implode("\n", $lines);
    }

    /** 123456789 becomes 123••••89; a short ID shows less. */
    private static function mask(?string $id): string
    {
        $length = mb_strlen((string) $id);

        if ($length === 0) {
            return '-';
        }

        return $length < 7
            ? mb_substr($id, 0, 1).'••••'
            : mb_substr($id, 0, 3).'••••'.mb_substr($id, -2);
    }
}
