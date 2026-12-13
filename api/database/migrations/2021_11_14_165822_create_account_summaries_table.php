<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountSummariesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('account_summaries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->index();
            $table->bigInteger('building_id')->index();
            $table->bigInteger('dispatch_id')->index();
            $table->bigInteger('unit_id')->index();
            $table->bigInteger('block_id')->index();
            $table->bigInteger('floor_id')->index();
            $table->bigInteger('debt_category_id')->index();
            $table->bigInteger('cycle_id')->nullable()->index();
            $table->bigInteger('index')->index()->comment('user_unit_debt_id');
            $table->decimal('debt', 13, 2);
            $table->decimal('paid', 13, 2);
            $table->decimal('remain', 13, 2);
            $table->integer('debt_day');
            $table->string('full_name');
            $table->string('unit_name');
            $table->string('block_name');
            $table->string('floor_name');
            $table->string('debt_category_name');
            $table->string('cycle_name');
            $table->dateTime('debt_start')->nullable();
            $table->dateTime('debt_end')->nullable();
            $table->dateTime('create_date')->nullable();
            $table->timestamps();
            $table->unique(['building_id', 'index'], 'building_id_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('account_summaries');
    }
}
