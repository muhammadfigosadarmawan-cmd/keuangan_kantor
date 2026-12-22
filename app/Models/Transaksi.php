<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Transaksi extends Model
{
    use SoftDeletes;

    // Kategori, metode, dan transaksi tersimpan bersama atau dibatalkan semua.
    public function save(array $options = [])
    {
        return DB::transaction(fn () => parent::save($options));
    }

    protected static function booted()
    {
        static::saving(function (self $t) {
            $t->user_id ??= auth()->id();
            $t->kategori_id = $t->kategori ? KategoriTransaksi::firstOrCreate(['nama' => $t->kategori])->id : null;
            $t->metode_id = $t->bentuk ? MetodePembayaran::firstOrCreate(['nama' => $t->bentuk])->id : null;
        });

        static::created(function (self $t) {
            DB::afterCommit(function () use ($t) {
                try {
                    \Illuminate\Support\Facades\Mail::to(config('mail.notify_to') ?: config('mail.from.address'))->send(new \App\Mail\TransaksiBaru($t));
                } catch (\Throwable $e) {
                    report($e); // gagal kirim email tidak boleh menggagalkan transaksi
                }
            });
        });
    }

    public function user() { return $this->belongsTo(User::class); }
    public function kategoriRef() { return $this->belongsTo(KategoriTransaksi::class, 'kategori_id'); }
    public function metode() { return $this->belongsTo(MetodePembayaran::class, 'metode_id'); }

    protected $table = 'transaksi';

    protected $fillable = [
        'jenis',
        'lingkup',
        'jumlah',
        'tanggal',
        'bentuk',
        'deskripsi',
        'kategori',
        'bukti',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah'  => 'integer',
    ];
}
