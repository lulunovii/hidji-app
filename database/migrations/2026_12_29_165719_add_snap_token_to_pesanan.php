<?php

use App\Models\Pesanan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table((new Pesanan)->getTable(), function (Blueprint $table) {
            $table->string('snap_token')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table((new Pesanan)->getTable(), function (Blueprint $table) {
            $table->dropColumn('snap_token');
        });
    }
};