<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateXxonlineIncomeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('xxonline_income', function (Blueprint $table) {
            $table->bigInteger('xonline_income_id')->primary();
            $table->bigInteger('xbuilding_id')->index();
            $table->bigInteger('xuser_id')->index();
            $table->integer('xlocal_user_id')->index();
            $table->integer('xlocal_income_id')->index()->nullable();
            $table->integer('xreceipt_type_id')->index();
            $table->integer('xfee')->default(0);
            $table->timestamp('xfee_date')->useCurrent();
            $table->char('xmobile', 16)->nullable();
            $table->char('xreceipt', 64)->nullable();            
            $table->text('xonline_comment')->nullable();
            $table->enum('xonline_income_status', ['pending', 'in-progress', 'failed', 'paid'])->default("pending");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('xxonline_income');
    }
}
