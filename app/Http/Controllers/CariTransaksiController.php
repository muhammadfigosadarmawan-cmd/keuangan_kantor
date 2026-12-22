<?php
namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;

class CariTransaksiController extends Controller
{
    public function index()
    {
        return view('cari');
    }

    public function notifikasi()
    {
        $rows = Transaksi::latest('id')->take(5)->get()->map(fn ($t) => [
            'deskripsi' => \Illuminate\Support\Str::limit($t->deskripsi, 28),
            'jenis' => $t->jenis, 'jumlah' => $t->jumlah, 'waktu' => $t->created_at?->diffForHumans(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Notifikasi diambil.', 'data' => $rows]);
    }

    public function data(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'jenis' => 'nullable|in:masuk,keluar']);

        $rows = Transaksi::query()->where('lingkup', 'kantor')
            ->when($r->q, fn ($q, $v) => $q->where('deskripsi', 'like', '%'.$v.'%'))
            ->when($r->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->latest('tanggal')->latest('id')->paginate(10);

        return response()->json(['status' => 'success', 'message' => 'Data berhasil diambil.', 'data' => $rows]);
    }
}
