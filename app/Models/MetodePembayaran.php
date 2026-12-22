<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetodePembayaran extends Model
{
    protected $table = 'metode_pembayaran';
    protected $fillable = ['nama'];

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'metode_id');
    }
}
