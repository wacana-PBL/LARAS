<?php

namespace App\Services;

use Composer\CaBundle\CaBundle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class NeonRealtimeService
{
    /**
     * Seal query SQL read-only menggunakan @neon/realtime/server dan NEON_REALTIME_SECRET.
     *
     * @param  array<int, mixed>  $params
     * @return array{capability: string, expiresAt: int|float, queryFingerprint: string}
     */
    public function seal(string $sql, array $params = []): array
    {
        $secret = (string) config('neon.realtime_secret');
        $db = (string) config('neon.realtime_db', 'neondb');

        if ($secret === '') {
            throw new RuntimeException('NEON_REALTIME_SECRET belum dikonfigurasi.');
        }

        $payload = json_encode(['sql' => $sql, 'params' => array_values($params)], JSON_THROW_ON_ERROR);

        $offsetMs = $this->clockOffsetMs();
        $env = array_merge(
            array_filter(getenv() ?: [], is_string(...)),
            [
                'NEON_REALTIME_SECRET' => $secret,
                'NEON_REALTIME_DB' => $db,
                'NEON_REALTIME_CLOCK_OFFSET_MS' => (string) $offsetMs,
                'APP_DEBUG' => config('app.debug') ? 'true' : 'false',
            ]
        );

        $result = Process::path(base_path())
            ->env($env)
            ->input($payload)
            ->timeout(15)
            ->run(['node', base_path('scripts/neon-realtime-seal.mjs')]);

        if (! $result->successful()) {
            throw new RuntimeException('Gagal men-seal live query Neon Realtime: '.trim($result->errorOutput() ?: $result->output()));
        }

        $sealed = json_decode($result->output(), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($sealed) || empty($sealed['capability'])) {
            throw new RuntimeException('Respons seal Neon Realtime tidak valid.');
        }

        if ($offsetMs !== 0 && isset($sealed['expiresAt'])) {
            $sealed['expiresAt'] = (int) $sealed['expiresAt'] - $offsetMs;
        }

        return $sealed;
    }

    /**
     * Hitung selisih jam lokal terhadap Neon Realtime proxy (ms) untuk mencegah penolakan capability karena clock skew.
     */
    private function clockOffsetMs(): int
    {
        $host = parse_url((string) config('neon.realtime_url'), PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return 0;
        }

        return Cache::remember('neon_realtime_clock_offset_'.md5($host), now()->addMinutes(5), function () use ($host) {
            try {
                $response = Http::withOptions([
                    'verify' => CaBundle::getSystemCaRootBundlePath(),
                ])->timeout(5)->head("https://{$host}");

                $serverDate = $response->header('Date');
                $serverEpoch = $serverDate !== '' ? strtotime($serverDate) : false;
                if ($serverEpoch === false) {
                    return 0;
                }

                $offsetMs = ($serverEpoch - time()) * 1000;

                return abs($offsetMs) >= 5000 ? $offsetMs : 0;
            } catch (Throwable) {
                return 0;
            }
        });
    }
}
