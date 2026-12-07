<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGroupParticipantColumnsToPaymentsDetailTable extends Migration
{
    public function up()
    {
        Schema::table('payments_detail', function (Blueprint $table) {
            $table->unsignedInteger('customer_id')->nullable()->after('payment_id');
            $table->unsignedInteger('participant_category_id')->nullable()->after('customer_id');
            $table->timestamp('notified_at')->nullable()->after('required_document_file');

            $table->foreign('customer_id')
                ->references('id')
                ->on('customers')
                ->onDelete('restrict');

            $table->foreign('participant_category_id')
                ->references('id')
                ->on('participant_categories')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('payments_detail', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['participant_category_id']);
            $table->dropColumn(['customer_id', 'participant_category_id', 'notified_at']);
        });
    }
}
