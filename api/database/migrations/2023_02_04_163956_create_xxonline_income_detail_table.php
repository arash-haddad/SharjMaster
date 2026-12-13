<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateXxonlineIncomeDetailTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('xxonline_income_detail', function (Blueprint $table) {
            $table->bigInteger('xonline_income_detail_id')->primary();
            $table->bigInteger('xonline_income_id')->index();
            $table->bigInteger('xuser_unit_debt_id')->index();
            $table->double('xdebt_share')->default(0)->comment('total debt before pay');
            $table->double('xshare')->default(0)->comment('selected amount for online pay');
            $table->double('xverified_share')->default(0)->comment('verified amount');
            // $table->enum('xonline_income_detail_status', ['pending', 'verified', 'canceled'])->default("pending");
            $table->timestamp('xverify_date')->nullable()->defualt(null)->comment('verify sign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('xxonline_income_detail');
    }
}
