<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class DiscordNotifier
{
    private const COLOR_ERROR = 15158332; // rojo
    private const COLOR_WARN  = 16753920; // naranja

    public function __construct(private readonly ?string $webhookUrl) {}

    public function notifyException(Throwable $e, ?Request $request = null): void
    {
        if (!$this->webhookUrl) return;

        $fields = [];

        if ($request) {
            $fields[] = ['name' => 'Endpoint', 'value' => "`{$request->method()} {$request->fullUrl()}`", 'inline' => false];
            $fields[] = ['name' => 'IP', 'value' => $request->ip() ?? 'unknown', 'inline' => true];
            $fields[] = ['name' => 'User', 'value' => $request->user()?->email ?? 'anonimous', 'inline' => true];
        }

        $fields[] = ['name' => 'Exception', 'value' => '`' . class_basename($e) . '`', 'inline' => true];
        $fields[] = ['name' => 'Message', 'value' => $this->truncate($e->getMessage() ?: '(no message)', 1000)];
        $fields[] = ['name' => 'Location', 'value' => $this->truncate($e->getFile() . ':' . $e->getLine(), 1000)];

        $this->send([
            'embeds' => [[
                'title'     => '🚨 Error 500',
                'color'     => self::COLOR_ERROR,
                'fields'    => $fields,
                'timestamp' => now()->toIso8601String(),
            ]],
        ]);
    }

    public function notifyRateLimit(Request $request, ?int $attempts = null): void
    {
        if (!$this->webhookUrl) return;

        // Debounce: evitar spam — máximo 1 notificación por IP+endpoint cada 5 min
        $key = "discord:rl-notified:{$request->ip()}:{$request->path()}";
        if (Cache::has($key)) return;
        Cache::put($key, true, now()->addMinutes(5));

        $fields = [
            ['name' => 'Endpoint', 'value' => "`{$request->method()} /{$request->path()}`", 'inline' => false],
            ['name' => 'IP',  'value' => $request->ip() ?? 'unknown', 'inline' => true],
        ];

        if ($attempts !== null) {
            $fields[] = ['name' => 'Attempts', 'value' => (string) $attempts, 'inline' => true];
        }

        if ($user = $request->user()) {
            $fields[] = ['name' => 'User', 'value' => $user->email, 'inline' => true];
        }

        $this->send([
            'embeds' => [[
                'title'     => '⚠️ Rate limit exceded',
                'color'     => self::COLOR_WARN,
                'fields'    => $fields,
                'timestamp' => now()->toIso8601String(),
            ]],
        ]);
    }

    private function send(array $payload): void
    {
        try {
            Http::timeout(3)->post($this->webhookUrl, $payload);
        } catch (Throwable $e) {
            // Si Discord falla, no rompemos la app
            Log::warning('Discord webhook failed: ' . $e->getMessage());
        }
    }

    private function truncate(string $text, int $maxLength): string
    {
        return mb_strlen($text) > $maxLength
            ? mb_substr($text, 0, $maxLength - 3) . '...'
            : $text;
    }
}