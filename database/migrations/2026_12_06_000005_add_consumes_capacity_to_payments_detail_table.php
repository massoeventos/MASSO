<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConsumesCapacityToPaymentsDetailTable extends Migration
{
    public function up()
    {
        Schema::table('payments_detail', function (Blueprint $table) {
            $table->boolean('consumes_capacity')->default(true)->after('status');
        });
    }

    public function down()
    {
        Schema::table('payments_detail', function (Blueprint $table) {
            $table->dropColumn('consumes_capacity');
        });
    }
}
