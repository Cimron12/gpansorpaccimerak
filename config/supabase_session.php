<?php
/**
 * SessionHandlerInterface berbasis Supabase (tabel public.app_sessions).
 * Diperlukan agar status login, CSRF token, dan flash message tetap terjaga
 * di lingkungan serverless Vercel (stateless antar request).
 */
class SupabaseSessionHandler implements SessionHandlerInterface
{
    private SupabaseClient $client;
    private int $ttl;

    public function __construct(SupabaseClient $client, int $ttl = 86400)
    {
        $this->client = $client;
        $this->ttl    = max(1800, $ttl);
    }

    #[\ReturnTypeWillChange]
    public function open($path, $name): bool
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function close(): bool
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($id): string
    {
        if (!is_string($id) || $id === '') {
            return '';
        }

        $res = $this->client->select('app_sessions', [
            'select'     => 'payload,expires_at',
            'session_id' => 'eq.' . $id,
            'expires_at' => 'gt.' . gmdate('c'),
            'limit'      => 1,
        ]);

        if (!$res['ok'] || !is_array($res['data']) || empty($res['data'][0])) {
            return '';
        }

        return (string)($res['data'][0]['payload'] ?? '');
    }

    #[\ReturnTypeWillChange]
    public function write($id, $data): bool
    {
        if (!is_string($id) || $id === '') {
            return false;
        }

        $now     = time();
        $payload = [
            'session_id' => $id,
            'payload'    => (string)$data,
            'expires_at' => gmdate('c', $now + $this->ttl),
            'updated_at' => gmdate('c', $now),
        ];

        $res = $this->client->insert('app_sessions', $payload, true, 'session_id');
        return $res['ok'];
    }

    #[\ReturnTypeWillChange]
    public function destroy($id): bool
    {
        if (!is_string($id) || $id === '') {
            return true;
        }

        $res = $this->client->delete('app_sessions', [
            'session_id' => 'eq.' . $id,
        ]);
        return $res['ok'];
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime)
    {
        $res = $this->client->delete('app_sessions', [
            'expires_at' => 'lt.' . gmdate('c'),
        ]);
        return $res['ok'] ? 1 : false;
    }
}
