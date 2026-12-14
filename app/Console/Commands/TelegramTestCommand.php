<?php

namespace App\Console\Commands;

use App\Exceptions\TelegramException;
use App\Services\Notifications\TelegramBot;
use Illuminate\Console\Command;

/** Helps to set the bot up: finds the ID of the channel or group, then sends a test message to it. */
class TelegramTestCommand extends Command
{
    protected $signature = 'telegram:test';

    protected $description = 'Find the Telegram chat ID, or send a test message when it is already set.';

    public function handle(TelegramBot $bot): int
    {
        if (! $bot->hasToken()) {
            $this->error('TELEGRAM_BOT_TOKEN is empty. Get a token from @BotFather, put it in .env, then run: php artisan optimize');

            return self::FAILURE;
        }

        try {
            $this->info('Bot: @'.($bot->call('getMe')['username'] ?? '?'));

            if ($bot->isReady()) {
                $bot->send('✅ <b>'.e(config('app.name')).'</b>: the Telegram bot is working. Completed top-ups will be posted here.');
                $this->info('Test message sent. Check your channel or group.');

                return self::SUCCESS;
            }

            return $this->listChats($bot->call('getUpdates'));
        } catch (TelegramException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    /** @param  array<int,array<string,mixed>>  $updates */
    private function listChats(array $updates): int
    {
        $chats = [];

        foreach ($updates as $update) {
            $chat = $update['my_chat_member']['chat'] ?? $update['channel_post']['chat'] ?? $update['message']['chat'] ?? null;

            if (is_array($chat) && in_array($chat['type'] ?? '', ['group', 'supergroup', 'channel'], true)) {
                $chats[$chat['id']] = [$chat['id'], $chat['type'], $chat['title'] ?? ''];
            }
        }

        if ($chats === []) {
            $this->warn('No channel or group found yet. Add the bot to it as an admin, write /start there, then run this again.');

            return self::FAILURE;
        }

        $this->table(['TELEGRAM_CHAT_ID', 'Type', 'Name'], array_values($chats));
        $this->line('Put the right ID in .env as TELEGRAM_CHAT_ID, run: php artisan optimize, then run this again.');

        return self::SUCCESS;
    }
}
