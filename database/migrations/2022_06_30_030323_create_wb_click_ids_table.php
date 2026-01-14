<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateWbClickIdsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wb_click_ids', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('pid')->default('')->comment('淘宝店铺id');
            $table->string('good_id')->default('')->comment('商品id');
            $table->string('click_id')->default('')->comment('mark_id,点击id');
            $table->integer('wb_app_id')->default(0)->comment('wb_apps表主键id');
            $table->integer('click_time')->default(0)->comment('点击时间');
            $table->bigInteger('tb_order_list_id')->default(0)->comment('tb_order_list表主键id');
            $table->tinyInteger('status')->default(0)->comment('0未使用 1被占用 --是否绑定订单');
            $table->tinyInteger('is_track')->default(0)->comment('0未回传 1已回传 --是否将点击行为回传微博');
            $table->timestamps();
        });
        DB::statement("ALTER TABLE `wb_click_ids` comment '微博click_id收集表'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wb_click_ids');
    }
}
