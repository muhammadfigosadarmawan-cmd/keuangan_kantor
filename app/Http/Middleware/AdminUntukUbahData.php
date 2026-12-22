<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Role "user" hanya boleh melihat data keuangan. */
class AdminUntukUbahData
{
    public function handle(Request $request, Closure $next)
    {
        $dataKeuangan = $request->is('transaksi*', 'pemasukan*', 'pengeluaran*', 'direktur*', 'komisaris*');

        if ($dataKeuangan && ! $request->isMethodSafe() && $request->user() && ! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang boleh mengubah data.');
        }

        return $next($request);
    }
}
