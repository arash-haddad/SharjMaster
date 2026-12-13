<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMessagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $platform = \DB::getDoctrineSchemaManager()->getDatabasePlatform();
        $platform->registerDoctrineTypeMapping('enum', 'string');
        
        Schema::create('messages', function (Blueprint $table) {
            $table->bigInteger('id')->primary();
            $table->bigInteger('user_id')->index()->comment('sender user id');
            $table->bigInteger('thread_code')->nullable()->default(null)->index()->comment('a code to detect message threads');
            $table->string('message_title')->nullable()->default(null);
            $table->text('message_body')->nullable()->default(null);
            $table->enum('message_priority', ['low', 'normal', 'high', 'pined'])->default('normal');
            $table->longText('edit_history')->nullable()->default(null);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('messages');
    }
}
