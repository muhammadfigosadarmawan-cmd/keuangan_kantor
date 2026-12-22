<?php
namespace App\Mail;

use App\Models\Transaksi;
use Illuminate\Mail\Mailable;

class TransaksiBaru extends Mailable
{
    public function __construct(public Transaksi $transaksi) {}

    public function build()
    {
        $t = $this->transaksi;

        return $this->subject('Transaksi baru: '.ucfirst($t->jenis).' Rp '.number_format($t->jumlah, 0, ',', '.'))
            ->html('<p>'.e($t->deskripsi).'</p><p>Jumlah: Rp '.number_format($t->jumlah, 0, ',', '.').'<br>Tanggal: '.e($t->tanggal).'</p>');
    }
}
