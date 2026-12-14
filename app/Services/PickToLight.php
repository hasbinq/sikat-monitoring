<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Mengirim perintah ke jembatan serial (bridge/jembatan_esp32.py) yang terhubung ke ESP32.
 * Jembatan berjalan di komputer gudang yang tersambung USB ke maket.
 */
class PickToLight
{
    private function url(string $path): string
    {
        return rtrim((string) config('services.pick_to_light.url'), '/').$path;
    }

    /** @return array{0: bool, 1: string} */
    private function kirim(string $path, array $data = []): array
    {
        if (! config('services.pick_to_light.url')) {
            return [false, 'Alamat jembatan perangkat belum diatur (PTL_BRIDGE_URL).'];
        }
        try {
            $res = Http::timeout(3)->acceptJson()->post($this->url($path), $data);
            if ($res->successful() && $res->json('ok')) {
                return [true, (string) ($res->json('pesan') ?? 'Perintah terkirim.')];
            }
            return [false, (string) ($res->json('pesan') ?? 'Jembatan perangkat menolak perintah.')];
        } catch (\Throwable $e) {
            return [false, 'Jembatan perangkat tidak dapat dihubungi.'];
        }
    }

    public function nyalakan(int $nomorRak): array { return $this->kirim('/nyala', ['rak' => $nomorRak]); }
    public function padamkan(): array { return $this->kirim('/padam'); }
}
