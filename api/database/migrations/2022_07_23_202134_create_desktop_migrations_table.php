<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDesktopMigrationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('desktop_migrations', function (Blueprint $table) {
            $table->bigInteger('migrate_id')->unique()->default(null);
            $table->string('title')->nullable()->default(null);
            $table->string('status', 32)->default('pending');
            $table->timestamp('runat')->nullable()->default(null);
            $table->string('batch', 32)->nullable()->default(null);
            $table->string('system_version')->nullable()->default(null);
            $table->longText('sql')->nullable()->default(null);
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
        Schema::dropIfExists('desktop_migrations');
    }
}
