<?php

namespace App\Http\Controllers;

use App\Contracts\DataStore;
use App\Support\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private DataStore $db) {}

    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = $this->db->where('users', ['email' => mb_strtolower($data['email'])])[0] ?? null;

        if (! $user || ! Hash::check($data['password'], $user['password_hash'])) {
            return back()->withInput($r->only('email'))->with('error', 'Email atau kata sandi salah.');
        }
        if (! $user['is_active']) {
            return back()->with('error', 'Akun Anda dinonaktifkan.');
        }
        Auth::login($user);

        return redirect()->intended($this->home($user));
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:120',
            'phone' => ['required', 'regex:/^[0-9+\- ]{9,16}$/'],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $email = mb_strtolower($data['email']);
        if ($this->db->where('users', ['email' => $email])) {
            return back()->withInput()->withErrors(['email' => 'Email ini sudah terdaftar.']);
        }

        $user = $this->db->insert('users', [
            'name' => $data['name'], 'email' => $email, 'phone' => $data['phone'],
            'password_hash' => Hash::make($data['password']), 'role' => 'pembeli',
            'store_id' => null, 'is_active' => true,
        ]);
        Auth::login($user);

        $this->syncSheet('users');

        return redirect($this->home($user))->with('ok', 'Akun berhasil dibuat. Selamat datang di Pidie Mart!');
    }

    public function logout()
    {
        Auth::logout();

        return redirect()->route('home');
    }

    private function home(array $u): string
    {
        return match ($u['role']) {
            'admin', 'pemilik' => route('admin.dashboard'),
            'kurir'            => route('courier.index'),
            default            => route('home'),
        };
    }
}