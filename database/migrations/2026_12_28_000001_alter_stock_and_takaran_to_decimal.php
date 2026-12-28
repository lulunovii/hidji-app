<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bahans', function (Blueprint $table) {
            $table->decimal('stok_fisik', 12, 2)->default(0)->change();
            $table->decimal('stok_ditahan', 12, 2)->default(0)->change();
            $table->decimal('stok_minimum', 12, 2)->default(0)->change();
        });

        Schema::table('menu_bahans', function (Blueprint $table) {
            $table->decimal('takaran', 12, 2)->change();
        });

        Schema::table('riwayat_stoks', function (Blueprint $table) {
            $table->decimal('jumlah', 12, 2)->change();
            $table->decimal('stok_sebelum', 12, 2)->change();
            $table->decimal('stok_sesudah', 12, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('bahans', function (Blueprint $table) {
            $table->integer('stok_fisik')->default(0)->change();
            $table->integer('stok_ditahan')->default(0)->change();
            $table->integer('stok_minimum')->default(0)->change();
        });

        Schema::table('menu_bahans', function (Blueprint $table) {
            $table->unsignedInteger('takaran')->change();
        });

        Schema::table('riwayat_stoks', function (Blueprint $table) {
            $table->integer('jumlah')->change();
            $table->integer('stok_sebelum')->change();
            $table->integer('stok_sesudah')->change();
        });
    }
};
