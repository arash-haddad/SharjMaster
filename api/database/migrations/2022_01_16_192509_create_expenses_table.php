<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('building_id')->index();
            $table->bigInteger('local_expense_id')->index();
            $table->bigInteger('fund_id')->index();
            $table->bigInteger('expense_category_id')->index();
            $table->bigInteger('debt_category_id')->nullable()->index();
            $table->decimal('expense_fee', 13, 2)->default(0);
            $table->decimal('fund_fee', 13, 2)->default(0);
            $table->timestamp('expense_date')->nullable();
            $table->timestamp('fund_date')->nullable();
            $table->string('fund_name')->nullable();
            $table->string('expense_category_name')->nullable();
            $table->string('debt_category_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['building_id', 'local_expense_id', 'fund_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('expenses');
    }
}
