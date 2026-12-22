<?php
namespace Database\Seeders;

use App\Models\{Transaksi, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        User::firstOrCreate(['email' => 'admin@demo.com'], ['name' => 'Admin Demo', 'password' => Hash::make('password123')])
            ->forceFill(['role' => 'admin'])->save();
        if (! Transaksi::exists()) {
            $this->call(LaporanDemoSeeder::class);
        }
    }
}
