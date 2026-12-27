<?php

namespace App\Http\Controllers;

use App\Contracts\DataStore;
use App\Services\OrderService;
use App\Support\Auth;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OwnerController extends Controller
{
    public function __construct(private DataStore $db, private OrderService $orders) {}

    public function dashboard()
    {
        $orders = array_reverse($this->db->all('orders'));
        $users  = collect($this->db->all('users'))->keyBy('id');
        $couriers = collect($this->db->all('couriers'))->keyBy('id');

        return view('owner.dashboard', compact('orders', 'users', 'couriers'));
    }

    public function order($id)
    {
        $order = $this->db->find('orders', $id);
        if (! $order) abort(404);

        $buyer = $this->db->find('users', $order['buyer_id']);
        $items = $this->db->where('order_items', ['order_id' => $id]);
        $payment = $this->db->where('payments', ['order_id' => $id])[0] ?? null;
        $delivery = $this->db->where('deliveries', ['order_id' => $id])[0] ?? null;
        $couriers = $this->db->all('couriers');

        return view('owner.order', compact('order', 'buyer', 'items', 'payment', 'delivery', 'couriers'));
    }

    public function orderAction(Request $r, $id)
    {
        $order = $this->db->find('orders', $id);
        if (! $order) return back()->with('error', 'Pesanan tidak ditemukan.');

        try {
            $this->orders->ownerAction($order, $r->input('action'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->syncSheet('pesanan');
        $this->syncSheet('produk');

        return back()->with('ok', 'Status pesanan diperbarui.');
    }

    public function assign(Request $r, $id)
    {
        $order = $this->db->find('orders', $id);
        if (! $order) return back()->with('error', 'Pesanan tidak ditemukan.');

        $courier = $this->db->find('couriers', $r->input('courier_id'));
        if (! $courier) return back()->with('error', 'Kurir tidak ditemukan.');

        try {
            $this->orders->assignCourier($order, $courier);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->syncSheet('pengantaran');
        return back()->with('ok', 'Kurir ditugaskan.');
    }

    public function verifyPayment(Request $r, $id)
    {
        $payment = $this->db->find('payments', $id);
        if (! $payment) return back()->with('error', 'Pembayaran tidak ditemukan.');

        $this->db->update('payments', $id, [
            'status'     => $r->input('action') === 'lunas' ? 'lunas' : 'belum_bayar',
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->syncSheet('pembayaran');
        return back()->with('ok', 'Pembayaran diperbarui.');
    }

    public function products()
    {
        $products = $this->db->all('products');
        $kategori = collect($this->db->all('categories'))->keyBy('id');

        return view('owner.products', compact('products', 'kategori'));
    }

    public function productStore(Request $r)
    {
        $data = $r->validate([
            'name'        => 'required|string|max:120',
            'category_id' => 'required|string',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'description' => 'nullable|string',
            'photo_url'   => 'nullable|url|max:500',
        ]);

        $this->db->insert('products', [
            'id'          => 'PRD-' . Str::upper(Str::random(6)),
            'store_id'    => null,
            'category_id' => $data['category_id'],
            'name'        => $data['name'],
            'description' => $data['description'] ?? '',
            'price'       => (float) $data['price'],
            'stock'       => (int) $data['stock'],
            'photo'       => $data['photo_url'] ?? null,
            'is_active'   => true,
            'created_at'  => now()->toDateTimeString(),
            'updated_at'  => now()->toDateTimeString(),
        ]);

        $this->syncSheet('produk');
        return back()->with('ok', 'Produk ditambahkan.');
    }

    public function productUpdate(Request $r, $id)
    {
        $product = $this->db->find('products', $id);
        if (! $product) return back()->with('error', 'Produk tidak ditemukan.');

        $data = $r->validate([
            'name'        => 'required|string|max:120',
            'category_id' => 'required|string',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'description' => 'nullable|string',
            'photo_url'   => 'nullable|url|max:500',
            'foto_mode'   => 'nullable|in:link,keep',
        ]);

        $update = [
            'name'        => $data['name'],
            'category_id' => $data['category_id'],
            'price'       => (float) $data['price'],
            'stock'       => (int) $data['stock'],
            'description' => $data['description'] ?? '',
            'updated_at'  => now()->toDateTimeString(),
        ];

        if (($data['foto_mode'] ?? 'keep') === 'link' && ! empty($data['photo_url'])) {
            $update['photo'] = $data['photo_url'];
        }

        $this->db->update('products', $id, $update);

        $this->syncSheet('produk');
        return back()->with('ok', 'Produk diperbarui.');
    }

    public function productDelete($id)
    {
        $this->db->delete('products', $id);

        $this->syncSheet('produk');
        return back()->with('ok', 'Produk dihapus.');
    }

    public function categoryStore(Request $r)
    {
        $data = $r->validate([
            'name'   => 'required|string|max:80',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $this->db->insert('categories', [
            'id'         => 'CAT-' . Str::upper(Str::random(6)),
            'name'       => $data['name'],
            'nama'       => $data['name'],
            'sort_order' => (int) ($data['urutan'] ?? 0),
            'urutan'     => (int) ($data['urutan'] ?? 0),
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->syncSheet('kategori');
        return back()->with('ok', 'Kategori ditambahkan.');
    }

    public function couriers()
    {
        $couriers = collect($this->db->all('couriers'))->map(function ($c) {
            $u = $this->db->find('users', $c['user_id'] ?? '');
            $c['user_name'] = $u['name'] ?? '-';
            $c['email']     = $u['email'] ?? '-';
            $c['phone']     = $u['phone'] ?? ($c['phone'] ?? '-');
            $c['is_active'] = $c['is_active'] ?? true;
            return $c;
        })->values()->all();

        return view('owner.couriers', compact('couriers'));
    }

    public function courierStore(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|string|min:3|max:100',
            'email'    => 'required|email|max:150',
            'phone'    => ['required', 'regex:/^(\+?62|0)8[\d\s\-]{7,14}$/'],
            'password' => 'required|string|min:8',
        ]);

        if ($this->db->where('users', ['email' => strtolower($data['email'])])) {
            return back()->withInput()->withErrors(['email' => 'Email sudah terdaftar.']);
        }

        $user = $this->db->insert('users', [
            'name'          => $data['name'],
            'email'         => strtolower($data['email']),
            'phone'         => $data['phone'],
            'password_hash' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'role'          => 'kurir',
            'store_id'      => null,
            'is_active'     => true,
            'created_at'    => now()->toDateTimeString(),
            'updated_at'    => now()->toDateTimeString(),
        ]);

        $this->db->insert('couriers', [
            'user_id'    => $user['id'],
            'name'       => $user['name'],
            'phone'      => $user['phone'],
            'is_active'  => true,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->syncSheet('users');
        $this->syncSheet('kurir_toko');
        return back()->with('ok', 'Kurir ditambahkan.');
    }

    public function profile()
    {
        $store = $this->db->all('stores')[0] ?? null;

        return view('owner.profile', compact('store'));
    }

    public function profileUpdate(Request $r)
    {
        $store = $this->db->all('stores')[0] ?? null;
        if (! $store) return back()->with('error', 'Data toko belum tersedia.');

        $data = $r->validate([
            'name'              => 'required|string|max:150',
            'description'       => 'nullable|string|max:500',
            'address'           => 'required|string|max:255',
            'kecamatan'         => 'required|string|max:100',
            'latitude'          => 'required|numeric|between:-90,90',
            'longitude'         => 'required|numeric|between:-180,180',
            'open_time'         => 'required|string|max:5',
            'close_time'        => 'required|string|max:5',
            'delivery_base_fee' => 'required|numeric|min:0',
            'delivery_base_km'  => 'required|numeric|min:0',
            'delivery_per_km'   => 'required|numeric|min:0',
            'delivery_max_km'   => 'required|numeric|min:1|max:100',
        ]);

        $data['updated_at'] = now()->toDateTimeString();
        $this->db->update('stores', $store['id'], $data);

        $this->syncSheet('toko');
        return back()->with('ok', 'Profil toko diperbarui.');
    }
}