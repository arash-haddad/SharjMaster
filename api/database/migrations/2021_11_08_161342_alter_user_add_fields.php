<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterUserAddFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('building_id')->nullable()->index()->after('role_id');
            $table->bigInteger('local_user_id')->nullable()->index()->after('building_id');
            $table->string('nick_name', 64)->nullable()->after('name');
            $table->string('phone', 32)->nullable()->after('mobile');
            $table->string('type', 16)->nullable()->after('remember_token');
            $table->text('address')->nullable()->after('type');
            $table->boolean('admin')->after('address')->default(false);
            $table->boolean('creator')->after('admin')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('building_id');
            $table->dropColumn('local_user_id');
            $table->dropColumn('nick_name');
            $table->dropColumn('phone');
            $table->dropColumn('type');
            $table->dropColumn('address');
            $table->dropColumn('admin');
            $table->dropColumn('creator');
        });
    }
}
