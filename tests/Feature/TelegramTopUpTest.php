<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\TelegramException;
use App\Jobs\SendTopUpToTelegramJob;
use App\Models\Order;
use App\Services\Notifications\TelegramBot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

class TelegramTopUpTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    private const TOKEN = '123456:TEST-token_abc';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpShop();
        Http::preventStrayRequests();
        config(['services.telegram.bot_token' => self::TOKEN, 'services.telegram.chat_id' => '-100555']);
    }

    private function completedOrder(): Order
    {
        $po = $this->processingOrder();
        $this->moveOrder($po, OrderStatus::Completed);

        return Order::findOrFail($po->order_id);
    }

    private function sendNow(Order $order): void
    {
        (new SendTopUpToTelegramJob($order->id))->handle(app(TelegramBot::class));
    }

    public function test_only_a_completed_top_up_queues_one_message(): void
    {
        $po = $this->processingOrder();
        Queue::assertNotPushed(SendTopUpToTelegramJob::class);

        $this->moveOrder($po, OrderStatus::Completed);
        Queue::assertPushed(SendTopUpToTelegramJob::class, 1);
        Queue::assertPushed(SendTopUpToTelegramJob::class, fn ($job) => $job->orderId === $po->order_id && $job->queue === 'default');

        $this->moveOrder($this->processingOrder('ord-9003'), OrderStatus::Failed);
        Queue::assertPushed(SendTopUpToTelegramJob::class, 1);
    }

    public function test_nothing_is_queued_when_the_order_is_rolled_back_or_the_bot_is_not_set(): void
    {
        $po = $this->processingOrder();

        try {
            DB::transaction(function () use ($po) {
                $this->moveOrder($po, OrderStatus::Completed);
                throw new \RuntimeException('stop');
            });
        } catch (\RuntimeException) {
        }

        config(['services.telegram.chat_id' => '']);
        $this->moveOrder($po, OrderStatus::Completed);

        Queue::assertNotPushed(SendTopUpToTelegramJob::class);
    }

    public function test_the_message_shows_the_order_without_private_details(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        $order = $this->completedOrder();
        $order->game->forceFill(['name' => 'A <b> & B'])->save();
        $order->forceFill(['promo_code' => 'SAVE10', 'discount_amount' => '0.10'])->save();

        $this->sendNow($order);

        Http::assertSent(function (Request $request) use ($order) {
            $text = $request['text'];

            return $request->url() === 'https://api.telegram.org/bot'.self::TOKEN.'/sendMessage'
                && $request['chat_id'] === '-100555'
                && str_contains($text, 'A &lt;b&gt; &amp; B')
                && str_contains($text, '123••••89')
                && str_contains($text, 'SAVE10')
                && str_contains($text, $order->order_number)
                && ! str_contains($text, '123456789')
                && ! str_contains($text, $this->customer->email)
                && ! str_contains($text, e($this->customer->name));
        });
    }

    public function test_a_connection_error_is_tried_again_and_never_shows_the_token(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error for https://api.telegram.org/bot'.self::TOKEN.'/sendMessage'));

        try {
            $this->sendNow($this->completedOrder());
            $this->fail('An exception was expected.');
        } catch (TelegramException $e) {
            $this->assertFalse($e->permanent);
            $this->assertNull($e->getPrevious());
            $this->assertStringNotContainsString(self::TOKEN, (string) $e);
        }
    }

    public function test_a_wrong_chat_is_not_tried_again_and_a_busy_telegram_waits(): void
    {
        $order = $this->completedOrder();

        Http::fakeSequence('api.telegram.org/*')
            ->push(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)
            ->push(['ok' => false, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 30]], 429);

        $job = (new SendTopUpToTelegramJob($order->id))->withFakeQueueInteractions();
        $job->handle(app(TelegramBot::class));
        $job->assertFailed();

        $job = (new SendTopUpToTelegramJob($order->id))->withFakeQueueInteractions();
        $job->handle(app(TelegramBot::class));
        $job->assertReleased(31);
    }

    public function test_the_setup_command_finds_the_chat_then_sends_a_test(): void
    {
        Http::fake([
            '*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'wetopup_bot']]),
            '*/getUpdates' => Http::response(['ok' => true, 'result' => [
                ['my_chat_member' => ['chat' => ['id' => -100777, 'type' => 'channel', 'title' => 'Orders']]],
                ['message' => ['chat' => ['id' => 42, 'type' => 'private']]],
            ]]),
            '*/sendMessage' => Http::response(['ok' => true, 'result' => []]),
        ]);

        config(['services.telegram.chat_id' => null]);
        $this->artisan('telegram:test')->expectsOutputToContain('-100777')->assertSuccessful();

        config(['services.telegram.chat_id' => '-100777']);
        $this->artisan('telegram:test')->expectsOutputToContain('Test message sent')->assertSuccessful();

        config(['services.telegram.bot_token' => null]);
        $this->artisan('telegram:test')->expectsOutputToContain('TELEGRAM_BOT_TOKEN is empty')->assertFailed();
    }
}
