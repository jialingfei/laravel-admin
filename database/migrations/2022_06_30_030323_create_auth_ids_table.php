<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateAuthIdsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('auth_ids', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('auth_id')->default('',50)->comment('订单侠授权auth_id');
            $table->string('auth_name')->default('',100)->comment('名称');
            $table->tinyInteger('status')->default(0,1)->comment('0启用 1禁用');
            $table->tinyInteger('is_update')->default(0,1)->comment('是否需要更新 0否 1是');
            $table->integer('token_time')->default(0)->comment('token到期时间');
            $table->timestamps();
        });
        DB::statement("ALTER TABLE `auth_ids` comment '订单侠授权信息表'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('auth_ids');
    }
}
