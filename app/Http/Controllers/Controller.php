<?php

namespace App\Http\Controllers;

use App\Contracts\DataStore;
use App\Support\SheetSync;

abstract class Controller
{
    protected function syncSheet(string $tabel, ?DataStore $db = null): void
    {
        $db = $db ?? app(DataStore::class);

        $map = [
            'users'            => 'users',
            'kategori'         => 'categories',
            'toko'             => 'stores',
            'produk'           => 'products',
            'keranjang'        => 'cart_items',
            'pesanan'          => 'orders',
            'rincian'          => 'order_items',
            'rincian_pesanan'  => 'order_items',
            'pembayaran'       => 'payments',
            'pengantaran'      => 'deliveries',
            'pengiriman'       => 'deliveries',
            'kurir_toko'       => 'couriers',
        ];

        $alias = [
            'rincian'     => 'rincian_pesanan',
            'pengantaran' => 'pengiriman',
        ];

        $namaTabel = $map[$tabel] ?? $tabel;
        $namaSheet = $alias[$tabel] ?? $tabel;

        SheetSync::kirimTabel($namaSheet, $db->all($namaTabel));
    }
}