<?php

namespace App\Services\TopUp;

use App\Contracts\CatalogTopUpProvider;
use App\Exceptions\ProviderException;
use App\Exceptions\ProviderTimeoutException;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Server-side client for G2Bulk's documented /v1 API. */
class G2BulkService implements CatalogTopUpProvider
{
    public function providerKey(): string
    {
        return 'g2bulk';
    }

    public function isConfigured(): bool
    {
        return filled(config('g2bulk.api_key'));
    }

    /** @return array{login:string,plan:string,subscriptionActive:bool,planExpiresAt:?string} */
    public function getProfile(): array
    {
        $body = $this->request('GET', '/v1/getMe', [], true);
        $username = trim((string) ($body['username'] ?? ''));
        $firstName = trim((string) ($body['first_name'] ?? ''));
        $userId = trim((string) ($body['user_id'] ?? ''));

        return [
            // Some API responses include an empty username; don't print a blank account label.
            'login' => $username !== '' ? $username : ($firstName !== '' ? $firstName : ($userId !== '' ? $userId : 'G2Bulk account')),
            'plan' => 'G2Bulk',
            'subscriptionActive' => true,
            'planExpiresAt' => null,
        ];
    }

    /** @return array{balance:string,currency:string} */
    public function getBalance(): array
    {
        $body = $this->request('GET', '/v1/getMe', [], true);
        $balance = $this->money($body['balance'] ?? null);

        if ($balance === null) {
            throw new ProviderException('G2Bulk returned an invalid wallet balance.');
        }

        return ['balance' => $balance, 'currency' => 'USD'];
    }

    /** @return list<array{category_id:string,name:string,note:string,image_url:?string}> */
    public function getCategories(): array
    {
        $body = $this->request('GET', '/v1/games');
        $categories = [];

        foreach ((array) ($body['games'] ?? []) as $game) {
            $code = trim((string) ($game['code'] ?? ''));
            $name = trim((string) ($game['name'] ?? ''));

            if ($code === '' || $name === '' || strlen($code) > 64 || ! preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
                continue;
            }

            $categories[$code] = [
                'category_id' => $code,
                'name' => Str::limit($name, 160, ''),
                'note' => 'game',
                'image_url' => $this->publicImageUrl($game['image_url'] ?? null),
            ];
        }

        return array_values($categories);
    }

    private function publicImageUrl(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            $base = preg_replace('~/v1/?$~', '', rtrim((string) config('g2bulk.base_url'), '/'));
            $value = $base.$value;
        }

        $parts = parse_url($value);

        return filter_var($value, FILTER_VALIDATE_URL)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            ? $value
            : null;
    }

    /** @return array{category_id:string,name:string,offers:list<array{offer_id:string,name:string,price_usd:string}>,fields:list<array{key:string,label:string,type:string}>,skipped:int} */
    public function getOffers(string $categoryId): array
    {
        $this->assertGameCode($categoryId);
        $catalogue = $this->request('GET', '/v1/games/'.rawurlencode($categoryId).'/catalogue');
        $game = (array) ($catalogue['game'] ?? []);
        $offers = [];
        $skipped = 0;

        foreach ((array) ($catalogue['catalogues'] ?? []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $price = $this->money($row['amount'] ?? null);

            // G2Bulk orders refer to catalogue_name, so preserve the exact supplier name as the offer id.
            if ($name === '' || strlen($name) > 255 || $price === null || Money::cmp($price, '0') <= 0) {
                $skipped++;
                continue;
            }

            $offers[$name] = ['offer_id' => $name, 'name' => Str::limit($name, 160, ''), 'price_usd' => $price];
        }

        return [
            'category_id' => $categoryId,
            'name' => Str::limit(trim((string) ($game['name'] ?? $categoryId)), 160, ''),
            'offers' => array_values($offers),
            'fields' => $this->gameFields($categoryId),
            'skipped' => $skipped,
        ];
    }

    /** @return list<array{category_id:string,name:string,fields:list<array<string,string>>}> */
    public function getValidatableGames(): array
    {
        return array_map(fn (array $game) => [
            'category_id' => $game['category_id'],
            'name' => $game['name'],
            'fields' => [],
        ], $this->getCategories());
    }

    /** @param array<string,mixed> $fields @return array{valid:bool,player_name:?string,region:?string} */
    public function validatePlayer(string $categoryId, array $fields): array
    {
        $this->assertGameCode($categoryId);
        $clean = $this->normalizeFields($fields);
        $payload = [
            'game' => $categoryId,
            'user_id' => $clean['player_id'] ?? '',
        ];
        if (filled($clean['server_id'] ?? null)) $payload['server_id'] = $clean['server_id'];
        $body = $this->request('POST', '/v1/games/checkPlayerId', $payload);
        $valid = ($body['valid'] ?? false) === true || strtolower((string) ($body['valid'] ?? '')) === 'valid';

        return ['valid' => $valid, 'player_name' => $valid && is_string($body['name'] ?? null) ? $body['name'] : null, 'region' => null];
    }

    /** @param array<string,mixed> $fields @return array{id:string,status:string,raw:array<string,mixed>} */
    public function createOrder(string $categoryId, string $offerId, array $fields, string $idempotencyKey): array
    {
        $this->assertGameCode($categoryId);

        if (! Str::isUuid($idempotencyKey)) {
            throw new InvalidArgumentException('G2Bulk idempotency keys must be UUIDs.');
        }

        $clean = $this->normalizeFields($fields);
        $payload = ['catalogue_name' => $offerId];

        foreach (['player_id', 'server_id'] as $key) {
            if (filled($clean[$key] ?? null)) {
                $payload[$key] = $clean[$key];
            }
        }

        $body = $this->request('POST', '/v1/games/'.rawurlencode($categoryId).'/order', $payload, true, $idempotencyKey);
        $order = (array) ($body['order'] ?? []);
        $id = (string) ($order['order_id'] ?? $body['order_id'] ?? '');

        if ($id === '' || ! ctype_digit($id)) {
            throw new ProviderException('G2Bulk accepted the request but returned no valid order ID.', 200);
        }

        return ['id' => $id, 'status' => strtolower((string) ($order['status'] ?? 'pending')), 'raw' => $body];
    }

    /** @return array{id:string,status:string,raw:array<string,mixed>} */
    public function getOrder(string $orderId, ?string $categoryId = null): array
    {
        $this->assertGameCode((string) $categoryId);

        if ($orderId === '' || ! ctype_digit($orderId)) {
            throw new InvalidArgumentException('Invalid G2Bulk order ID.');
        }

        $body = $this->request('POST', '/v1/games/order/status', ['order_id' => (int) $orderId, 'game' => $categoryId], true);
        $order = (array) ($body['order'] ?? $body);

        return ['id' => (string) ($order['order_id'] ?? $orderId), 'status' => strtolower((string) ($order['status'] ?? '')), 'raw' => $body];
    }

    /** @param array<string,mixed> $fields @return array<string,string> */
    private function normalizeFields(array $fields): array
    {
        $normalized = [];
        $exact = [];
        foreach ($fields as $key => $value) {
            if (! is_string($key) || ! is_scalar($value)) {
                continue;
            }

            $key = strtolower(str_replace(['-', ' '], '_', $key));
            $target = match ($key) {
                'player_id', 'userid', 'user_id', 'uid', 'openid' => 'player_id',
                'server_id', 'serverid', 'zone_id', 'zoneid' => 'server_id',
                default => null,
            };

            // The exact name (player_id / server_id) wins over an old alias such as zone_id.
            if ($target !== null && ($key === $target || ! isset($exact[$target]))) {
                $normalized[$target] = Str::limit(trim((string) $value), 100, '');
                if ($key === $target) {
                    $exact[$target] = true;
                }
            }
        }

        return $normalized;
    }

    /** @return list<array{key:string,label:string,type:string}> */
    private function gameFields(string $code): array
    {
        $body = $this->request('POST', '/v1/games/fields', ['game' => $code]);
        $fields = (array) ($body['info']['fields'] ?? $body['fields'] ?? []);
        $result = [];

        foreach ($fields as $field) {
            if (! is_string($field)) continue;
            $key = strtolower(trim($field));
            $target = match ($key) {
                'userid', 'user_id', 'uid', 'openid', 'player_id' => 'player_id',
                'serverid', 'server_id', 'zoneid', 'zone_id' => 'server_id',
                default => preg_replace('/[^a-z0-9_]/', '_', $key),
            };
            if ($target === '' || $target === null) continue;
            $label = match ($target) {
                'player_id' => 'User ID',
                'server_id' => 'Server ID',
                default => Str::headline($target),
            };
            $result[$target] = ['key' => $target, 'label' => $label, 'type' => 'text'];
        }

        // Every G2Bulk top-up is sent to a player account, so there is always at least a User ID box.
        if ($result === []) {
            $result['player_id'] = ['key' => 'player_id', 'label' => 'User ID', 'type' => 'text'];
        }

        return array_values($result);
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    private function request(string $method, string $path, array $payload = [], bool $authenticated = false, ?string $idempotencyKey = null): array
    {
        if ($authenticated && ! $this->isConfigured()) {
            throw new ProviderException('G2Bulk API key is not configured (G2BULK_API_KEY).');
        }

        try {
            $client = Http::baseUrl(rtrim((string) config('g2bulk.base_url'), '/'))
                ->acceptJson()->asJson()
                ->connectTimeout((int) config('g2bulk.connect_timeout', 5))
                ->timeout((int) config('g2bulk.timeout', 20));

            if ($authenticated) $client = $client->withHeader('X-API-Key', (string) config('g2bulk.api_key'));
            if ($idempotencyKey !== null) $client = $client->withHeader('X-Idempotency-Key', $idempotencyKey);

            $response = $method === 'GET' ? $client->get($path, $payload) : $client->post($path, $payload);
        } catch (ConnectionException $e) {
            throw new ProviderTimeoutException('Could not reach G2Bulk (timeout or connection error).', $e);
        }

        return $this->parse($response, $method, $path);
    }

    /** @return array<string,mixed> */
    private function parse(Response $response, string $method, string $path): array
    {
        $body = $response->json();
        if ($response->successful() && is_array($body) && ($body['success'] ?? true) !== false) return $body;

        $status = $response->status();
        $message = is_array($body) ? ($body['message'] ?? null) : null;
        if (! is_string($message) && is_array($body['detail'] ?? null)) $message = $body['detail']['message'] ?? null;
        $message = is_string($message) ? $message : "G2Bulk returned HTTP {$status}.";
        $code = is_array($body) && isset($body['error_code']) ? (string) $body['error_code'] : null;
        Log::warning('G2Bulk request failed', ['method' => $method, 'path' => $path, 'status' => $status, 'code' => $code]);

        throw new ProviderException(Str::limit($message, 200, ''), $status, $code);
    }

    private function assertGameCode(string $code): void
    {
        if ($code === '' || strlen($code) > 64 || ! preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
            throw new ProviderException('Invalid G2Bulk game code.', 422, 'invalid_request');
        }
    }

    private function money(mixed $value): ?string
    {
        if (! is_int($value) && ! is_float($value) && ! is_string($value)) return null;
        $value = trim((string) $value);
        if (! preg_match('/^\d{1,10}(?:\.\d+)?$/', $value)) return null;
        $scaled = ceil(((float) $value) * 10000);
        return Money::normalize(number_format($scaled / 10000, 4, '.', ''));
    }
}
