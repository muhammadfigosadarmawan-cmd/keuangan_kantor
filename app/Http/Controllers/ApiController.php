<?php
namespace App\Http\Controllers;

use App\Http\Requests\TransaksiRequest;
use App\Models\{Transaksi, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ApiController extends Controller
{
    private function ok($data = null, string $message = 'Berhasil.', int $code = 200)
    {
        return response()->json(['status' => 'success', 'message' => $message, 'data' => $data], $code);
    }

    public function login(Request $r)
    {
        $v = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $v['email'])->first();
        abort_unless($user && Hash::check($v['password'], $user->password), 401, 'Email atau password salah.');

        return $this->ok(['token' => $user->createToken('api')->plainTextToken, 'user' => $user], 'Login berhasil.');
    }

    public function register(Request $r)
    {
        $v = $r->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::create(['name' => $v['name'], 'email' => $v['email'], 'password' => Hash::make($v['password'])]);

        return $this->ok(['token' => $user->createToken('api')->plainTextToken, 'user' => $user], 'Registrasi berhasil.', 201);
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logout berhasil.');
    }

    public function index()
    {
        return $this->ok(Transaksi::with(['user:id,name', 'kategoriRef', 'metode'])->where('lingkup', 'kantor')->latest('tanggal')->paginate(10));
    }

    public function show(Transaksi $transaksi)
    {
        abort_unless($transaksi->lingkup === 'kantor', 404);

        return $this->ok($transaksi->load(['kategoriRef', 'metode']));
    }

    public function store(TransaksiRequest $r)
    {
        $this->admin($r);

        return $this->ok(Transaksi::create($r->validated() + ['lingkup' => 'kantor']), 'Transaksi disimpan.', 201);
    }

    public function update(TransaksiRequest $r, Transaksi $transaksi)
    {
        $this->admin($r);
        abort_unless($transaksi->lingkup === 'kantor', 404);
        $transaksi->update($r->validated());

        return $this->ok($transaksi, 'Transaksi diperbarui.');
    }

    public function destroy(Request $r, Transaksi $transaksi)
    {
        $this->admin($r);
        abort_unless($transaksi->lingkup === 'kantor', 404);
        $transaksi->delete();

        return $this->ok(null, 'Transaksi dihapus.');
    }

    private function admin(Request $r): void
    {
        abort_unless($r->user()->isAdmin(), 403, 'Hanya admin.');
    }
}
