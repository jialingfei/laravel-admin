<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateWbAppsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wb_apps', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('app_id')->default('')->comment('应用id');
            $table->integer('userid')->default(0)->comment('用户id');
            $table->string('app_secret')->default('')->comment('应用密钥');
            $table->string('app_name')->default('')->comment('应用名称');
            $table->string('app_number')->default('')->comment('应用账户数字');
            $table->string('app_account')->default('')->comment('微博粉丝通账号');
            $table->string('account_name')->default('')->comment('微博粉丝通名称');
            $table->string('app_password')->default('')->comment('微博粉丝通密码');
            $table->string('access_token')->default('')->comment('token');
            $table->string('expires_in')->default('')->comment('token有效期截止');
            $table->string('refresh_token')->default('')->comment('刷新token');
            $table->string('refresh_expires_in')->default('')->comment('刷新token有效期截止-时间戳');
            $table->string('refresh_end_time')->default('')->comment('刷新token有效期截止-日期格式');
            $table->tinyInteger('status')->default(1)->comment('1正常 2禁用');
            $table->tinyInteger('is_open')->default(0)->comment('是否联调成功0否 1是');
            $table->timestamps();
        });
        DB::statement("ALTER TABLE `wb_apps` comment '微博超级粉丝通应用管理表'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wb_apps');
    }
}
