<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role', 20)->default('user'));
        foreach (['kategori_transaksi', 'metode_pembayaran'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('nama', 100)->unique();
                $t->timestamps();
            });
        }
        Schema::table('transaksi', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('kategori_id')->nullable()->constrained('kategori_transaksi')->nullOnDelete();
            $t->foreignId('metode_id')->nullable()->constrained('metode_pembayaran')->nullOnDelete();
            $t->softDeletes();
        });
        // Hubungkan data lama ke tabel baru
        foreach (['kategori' => ['kategori_transaksi', 'kategori_id'], 'bentuk' => ['metode_pembayaran', 'metode_id']] as $col => [$table, $fk]) {
            foreach (DB::table('transaksi')->whereNotNull($col)->distinct()->pluck($col) as $nama) {
                DB::table($table)->insertOrIgnore(['nama' => $nama]);
                DB::table('transaksi')->where($col, $nama)->update([$fk => DB::table($table)->where('nama', $nama)->value('id')]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $t) {
            foreach (['user_id', 'kategori_id', 'metode_id'] as $c) {
                $t->dropConstrainedForeignId($c);
            }
            $t->dropSoftDeletes();
        });
        Schema::dropIfExists('kategori_transaksi');
        Schema::dropIfExists('metode_pembayaran');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
