<?php

namespace App\Services\Notifications;

use App\Exceptions\TelegramException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Talks to the Telegram Bot API. The token is part of every URL, so a connection error is never passed on as it is:
 * its text contains the URL, and it would end up in the log and in the failed jobs table.
 */
class TelegramBot
{
    public function hasToken(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    /** Both the bot and the channel or group are set. Without them the shop simply sends nothing. */
    public function isReady(): bool
    {
        return $this->hasToken() && filled(config('services.telegram.chat_id'));
    }

    /** @param  string  $html  text in Telegram's small HTML subset; customer text must already be escaped */
    public function send(string $html): void
    {
        $this->call('sendMessage', [
            'chat_id' => trim((string) config('services.telegram.chat_id')),
            'text' => $html,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ]);
    }

    /**
     * @param  array<string,mixed>  $data
     * @return mixed the "result" of Telegram's answer
     */
    public function call(string $method, array $data = []): mixed
    {
        $token = trim((string) config('services.telegram.bot_token'));

        if (preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token) !== 1) {
            throw new TelegramException('TELEGRAM_BOT_TOKEN is missing or does not look like a bot token.', permanent: true);
        }

        try {
            $response = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(10)
                ->post('https://api.telegram.org/bot'.$token.'/'.$method, $data);
        } catch (ConnectionException) {
            throw new TelegramException('Telegram could not be reached.');
        }

        if ($response->successful() && $response->json('ok') === true) {
            return $response->json('result');
        }

        $status = $response->status();
        $message = 'Telegram refused the request (HTTP '.$status.'): '.Str::limit((string) $response->json('description'), 200);

        // A group that became a supergroup has a new ID.
        if ($newId = $response->json('parameters.migrate_to_chat_id')) {
            $message .= ' The new TELEGRAM_CHAT_ID is '.$newId.'.';
        }

        throw new TelegramException(
            $message,
            permanent: $status >= 400 && $status < 500 && $status !== 429,
            retryAfter: (int) $response->json('parameters.retry_after'),
        );
    }
}
