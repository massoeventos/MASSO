<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomerIdToEventInputValuesTable extends Migration
{
    public function up()
    {
        Schema::table('event_input_values', function (Blueprint $table) {
            $table->unsignedInteger('customer_id')->nullable()->after('payment_id');

            $table->foreign('customer_id')
                ->references('id')
                ->on('customers')
                ->onDelete('cascade');

            // Crear primero el nuevo índice compuesto que empieza con payment_id
            // para que MySQL no bloquee el borrado del índice único previo usado por la FK.
            $table->unique(['payment_id', 'event_input_id', 'customer_id'], 'event_input_values_payment_input_customer_unique');
        });

        Schema::table('event_input_values', function (Blueprint $table) {
            $table->dropUnique('event_input_values_payment_input_unique');
        });
    }

    public function down()
    {
        Schema::table('event_input_values', function (Blueprint $table) {
            $table->unique(['payment_id', 'event_input_id'], 'event_input_values_payment_input_unique');
        });

        Schema::table('event_input_values', function (Blueprint $table) {
            $table->dropUnique('event_input_values_payment_input_customer_unique');
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });
    }
}
