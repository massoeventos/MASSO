<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCustomerConsentsTable extends Migration
{
    /**
     * Bitácora auditable (append-only, sin SoftDeletes) de consentimientos
     * otorgados o revocados por cada Customer (privacidad/T&C, marketing
     * propio Masso y cesión a auspiciadores).
     */
    public function up()
    {
        Schema::create('customer_consents', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('customer_id');
            $table->unsignedInteger('payment_id')->nullable();
            $table->unsignedInteger('event_id')->nullable();
            $table->string('consent_type', 40);
            $table->boolean('accepted');
            $table->string('policy_version', 32);
            $table->string('terms_hash', 64)->nullable();
            $table->text('consent_text')->nullable();
            $table->string('lang', 5)->default('esp');
            $table->string('source', 30)->default('checkout');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('accepted_at');
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('restrict');
            $table->foreign('payment_id')->references('id')->on('payments')->onDelete('set null');

            $table->index(['customer_id', 'consent_type', 'accepted_at'], 'cc_customer_type_accepted_idx');
            $table->index(['payment_id'], 'cc_payment_idx');
            $table->index(['event_id', 'consent_type'], 'cc_event_type_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('customer_consents');
    }
}
