<?php

namespace App\Services;

use App\Contracts\DataStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleSheetService implements DataStore
{
    private const TABLES = [
        'users'       => 'users',
        'categories'  => 'kategori',
        'stores'      => 'toko',
        'products'    => 'produk',
        'addresses'   => 'alamat',
        'cart_items'  => 'keranjang',
        'orders'      => 'pesanan',
        'order_items' => 'rincian_pesanan',
        'payments'    => 'pembayaran',
        'couriers'    => 'kurir_toko',
        'deliveries'  => 'pengiriman',
    ];

    private const PREFIX = [
        'users'       => 'USR',
        'categories'  => 'CAT',
        'stores'      => 'STR',
        'products'    => 'PRD',
        'addresses'   => 'ADR',
        'cart_items'  => 'CIT',
        'orders'      => 'ORD',
        'order_items' => 'OIT',
        'payments'    => 'PAY',
        'couriers'    => 'CUR',
        'deliveries'  => 'DLV',
    ];

    private function request(
        string $action,
        string $table,
        array $extra = []
    ): array {
        $sheet = self::TABLES[$table] ?? null;

        if (! $sheet) {
            throw new RuntimeException(
                "Tabel tidak terdaftar: {$table}"
            );
        }

        $url = config('services.sheets.webapp_url');
        $key = config('services.sheets.api_key');

        if (! $url || ! $key) {
            throw new RuntimeException(
                'Konfigurasi Google Sheets belum lengkap.'
            );
        }

        $response = Http::withOptions([
            'allow_redirects' => true,
        ])
            ->timeout(45)
            ->asJson()
            ->post($url, array_merge([
                'action'  => $action,
                'sheet'   => $sheet,
                'api_key' => $key,
            ], $extra));

        if (! $response->successful()) {
            throw new RuntimeException(
                'Google Sheets gagal diakses. HTTP: '
                . $response->status()
            );
        }

        $result = $response->json();

        if (! is_array($result)) {
            throw new RuntimeException(
                'Respons Google Apps Script tidak valid.'
            );
        }

        if (! ($result['ok'] ?? false)) {
            throw new RuntimeException(
                $result['message']
                    ?? 'Terjadi kesalahan pada Google Sheets.'
            );
        }

        return $result;
    }

    // ================= READ =================

    public function all(string $table): array
    {
        $result = $this->request('read', $table);

        return $result['data'] ?? [];
    }

    public function find(
        string $table,
        string $id
    ): ?array {
        foreach ($this->all($table) as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    public function where(
        string $table,
        array $conditions
    ): array {
        return array_values(array_filter(
            $this->all($table),
            function ($row) use ($conditions) {
                foreach ($conditions as $key => $value) {
                    if (
                        ! array_key_exists($key, $row)
                        || (string) $row[$key] !== (string) $value
                    ) {
                        return false;
                    }
                }

                return true;
            }
        ));
    }

    // ================= INSERT =================

    public function insert(
        string $table,
        array $row
    ): array {
        $prefix = self::PREFIX[$table] ?? 'ROW';

        $now = now('Asia/Jakarta')->toDateTimeString();

        $row = [
            'id' => $prefix . '-' . Str::upper(Str::random(8)),
        ] + $row + [
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $result = $this->request('insert', $table, [
            'row' => $row,
        ]);

        return $result['data'];
    }

    // ================= UPDATE =================

    public function update(
        string $table,
        string $id,
        array $changes
    ): ?array {
        unset($changes['id']);

        $changes['updated_at'] =
            now('Asia/Jakarta')->toDateTimeString();

        $result = $this->request('update', $table, [
            'id'      => $id,
            'changes' => $changes,
        ]);

        return $result['data'] ?? null;
    }

    // ================= DELETE =================

    public function delete(
        string $table,
        string $id
    ): bool {
        $result = $this->request('delete', $table, [
            'id' => $id,
        ]);

        return (bool) ($result['deleted'] ?? false);
    }

    // ================= LOCK =================

    public function lock(
        string $name,
        callable $fn
    ): mixed {
        return Cache::lock('pm-' . $name, 30)
            ->block(15, $fn);
    }
}