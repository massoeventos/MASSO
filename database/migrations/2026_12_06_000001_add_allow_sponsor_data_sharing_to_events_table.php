<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddAllowSponsorDataSharingToEventsTable extends Migration
{
    /**
     * Habilita la casilla opcional de cesión de datos a laboratorios y
     * auspiciadores oficiales del congreso en el checkout de este evento.
     */
    public function up()
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('allow_sponsor_data_sharing')->default(false)->after('allow_bank_transfer');
        });
    }

    public function down()
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('allow_sponsor_data_sharing');
        });
    }
}
