<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // bKash Tokenized Checkout identifiers. transaction_id stays for
            // manual bKash/Nagad payments; on gateway success the gateway
            // TrxID is also copied there for admin visibility.
            $table->string('gateway_payment_id')->nullable()->index()->after('transaction_id');
            $table->string('gateway_trx_id')->nullable()->after('gateway_payment_id');
            $table->string('gateway_status')->nullable()->after('gateway_trx_id');
            $table->timestamp('paid_at')->nullable()->after('gateway_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['gateway_payment_id', 'gateway_trx_id', 'gateway_status', 'paid_at']);
        });
    }
};
