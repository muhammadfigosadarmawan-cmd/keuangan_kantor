<?php
namespace App\Support;

use App\Mail\TransaksiBaru;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Kirim email notifikasi transaksi baru.
 * Hosting gratis (Railway) memblokir SMTP, jadi jika MAILTRAP_API_TOKEN diisi
 * email dikirim lewat API HTTPS Mailtrap; jika tidak, memakai mailer Laravel.
 */
class NotifikasiEmail
{
    public static function kirim(Transaksi $t): void
    {
        $tujuan = config('mail.notify_to') ?: config('mail.from.address');
        $token = config('services.mailtrap.token');
        $inbox = config('services.mailtrap.inbox_id');

        if ($token && $inbox) {
            $judul = 'Transaksi baru: '.ucfirst($t->jenis).' Rp '.number_format($t->jumlah, 0, ',', '.');

            Http::timeout(5)->withToken($token)->acceptJson()
                ->post("https://sandbox.api.mailtrap.io/api/send/{$inbox}", [
                    'from' => ['email' => config('mail.from.address'), 'name' => config('mail.from.name')],
                    'to' => [['email' => $tujuan]],
                    'subject' => $judul,
                    'html' => self::isi($t),
                ])->throw();

            return;
        }

        Mail::to($tujuan)->send(new TransaksiBaru($t));
    }

    private static function isi(Transaksi $t): string
    {
        return '<p>'.e($t->deskripsi).'</p><p>Jumlah: Rp '.number_format($t->jumlah, 0, ',', '.').'<br>Tanggal: '.e($t->tanggal).'</p>';
    }
}
