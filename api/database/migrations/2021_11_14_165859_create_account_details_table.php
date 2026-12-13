<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('account_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->index();
            $table->bigInteger('building_id')->index();
            $table->bigInteger('dispatch_id')->index();
            $table->bigInteger('unit_id')->nullable()->index();
            $table->bigInteger('block_id')->nullable()->index();
            $table->bigInteger('floor_id')->nullable()->index();
            $table->bigInteger('debt_category_id')->nullable()->index();
            $table->bigInteger('cycle_id')->nullable()->index();
            $table->string('index', 32)->collation('ascii_bin')->index();
            $table->decimal('debtor', 13, 2)->default(0);
            $table->decimal('creditor', 13, 2)->default(0);
            $table->decimal('balance', 13, 2)->nullable()->default(null);
            $table->integer('debt_day')->nullable();
            $table->string('full_name');
            $table->string('unit_name')->nullable();
            $table->string('block_name')->nullable();
            $table->string('floor_name')->nullable();
            $table->string('debt_category_name')->nullable();
            $table->string('cycle_name')->nullable();
            $table->datetime('debt_start')->nullable();
            $table->datetime('debt_end')->nullable();
            $table->datetime('create_date')->nullable();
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
        Schema::dropIfExists('account_details');
    }
}
