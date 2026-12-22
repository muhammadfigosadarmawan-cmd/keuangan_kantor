<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriTransaksi extends Model
{
    protected $table = 'kategori_transaksi';
    protected $fillable = ['nama'];

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'kategori_id');
    }
}
