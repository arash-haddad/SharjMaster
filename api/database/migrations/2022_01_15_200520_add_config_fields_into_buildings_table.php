<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConfigFieldsIntoBuildingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->char('locale', 2)->default('en')->after('address');
            $table->boolean('show_expense')->default('0')->after('currency');
            $table->boolean('show_expense_detail')->default('0')->after('show_expence');
            $table->boolean('show_charts')->default('0')->after('show_expense_detail');
            $table->timestamp('report_start_date')->nullable()->after('show_charts');
            $table->string('license_key')->nullable()->after('report_start_date');
            $table->integer('sync_no')->default('0')->after('license_key');
            $table->timestamp('sync_date')->nullable()->after('sync_no');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->dropColumn('locale');
            $table->dropColumn('show_expense');
            $table->dropColumn('show_expense_detail');
            $table->dropColumn('show_charts');
            $table->dropColumn('report_start_date');
            $table->dropColumn('license_key');
            $table->dropColumn('sync_no');
            $table->dropColumn('sync_date');
        });
    }
}
