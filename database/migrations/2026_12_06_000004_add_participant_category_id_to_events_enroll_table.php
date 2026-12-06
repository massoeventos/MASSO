<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddParticipantCategoryIdToEventsEnrollTable extends Migration
{
    public function up()
    {
        Schema::table('events_enroll', function (Blueprint $table) {
            $table->unsignedInteger('participant_category_id')->nullable()->after('payment_detail_id');
            $table->index('participant_category_id');
            $table->foreign('participant_category_id')
                ->references('id')
                ->on('participant_categories')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('events_enroll', function (Blueprint $table) {
            $table->dropForeign(['participant_category_id']);
            $table->dropIndex(['participant_category_id']);
            $table->dropColumn('participant_category_id');
        });
    }
}
