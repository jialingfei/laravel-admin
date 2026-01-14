<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAdminTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('admin', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('username')->nullable()->default('')->comment('登录账号');
            $table->string('phone')->nullable()->default('')->comment('手机号');
            $table->string('name')->nullable()->default('')->comment('姓名');
            $table->string('email')->unique()->nullable()->comment('邮箱');
            $table->string('password')->nullable()->default('')->comment('密码');
            $table->string('last_ip')->default('')->comment('最后一次登录IP');
            $table->timestamp('logined_at')->nullable()->comment('最后一次登录时间');
            $table->tinyInteger('status')->default(1)->comment('状态 1正常 2冻结');
            $table->rememberToken();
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
        Schema::dropIfExists('admin');
    }
}
