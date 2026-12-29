<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->string('midtrans_order_id')->nullable()->after('bukti_bayar')->index();
            $table->string('midtrans_transaction_id')->nullable()->after('midtrans_order_id');
            $table->text('midtrans_qr_url')->nullable()->after('midtrans_transaction_id');
            $table->text('midtrans_qr_string')->nullable()->after('midtrans_qr_url');
            $table->string('midtrans_status', 40)->nullable()->after('midtrans_qr_string');
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropIndex(['midtrans_order_id']);
            $table->dropColumn([
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_qr_url',
                'midtrans_qr_string',
                'midtrans_status',
            ]);
        });
    }
};
