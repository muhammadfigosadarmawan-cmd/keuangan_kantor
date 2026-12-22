<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->string('currency', 3)->default('IDR');
            $table->string('date_format', 20)->default('D_MMMM_YYYY');
            $table->decimal('usd_to_idr_rate', 15, 4)->nullable();
            $table->decimal('sgd_to_idr_rate', 15, 4)->nullable();
            $table->decimal('eur_to_idr_rate', 15, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'avatar_path',
                'currency',
                'date_format',
                'usd_to_idr_rate',
                'sgd_to_idr_rate',
                'eur_to_idr_rate',
            ]);
        });
    }
};
