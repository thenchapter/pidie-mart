<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

class SheetSync
{
    public static function kirimTabel(string $namaSheet, array $data): void
    {
        $url = env('SHEETS_WEBAPP_URL');
        $key = env('SHEETS_API_KEY');

        if (! $url) {
            \Log::warning('SHEETS_WEBAPP_URL belum diset di .env');
            return;
        }

        try {
            $res = Http::withOptions(['allow_redirects' => true])
                ->timeout(15)
                ->post($url, [
                    'api_key' => $key,
                    'sheet'   => $namaSheet,
                    'data'    => $data,
                ]);

            if (! $res->successful()) {
                \Log::warning("SheetSync {$namaSheet}: HTTP " . $res->status());
            } else {
                $json = $res->json();
                if (isset($json['ok']) && $json['ok'] === false) {
                    \Log::warning("SheetSync {$namaSheet}: " . ($json['message'] ?? 'unknown'));
                }
            }
        } catch (\Exception $e) {
            \Log::error("SheetSync {$namaSheet} gagal: " . $e->getMessage());
        }
    }

    public static function kirimSemua(array $tabelData): void
    {
        $url = env('SHEETS_WEBAPP_URL');
        $key = env('SHEETS_API_KEY');

        if (! $url) {
            \Log::warning('SHEETS_WEBAPP_URL belum diset di .env');
            return;
        }

        try {
            Http::withOptions(['allow_redirects' => true])
                ->timeout(20)
                ->post($url, [
                    'api_key' => $key,
                    'tabel'   => $tabelData,
                ]);
        } catch (\Exception $e) {
            \Log::error('SheetSync semua gagal: ' . $e->getMessage());
        }
    }
}