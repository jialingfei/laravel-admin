<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePageLinkTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('page_link', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('userid')->nullable()->default(0)->comment('用户id');
            $table->string('key')->nullable()->default('')->comment('key值');
            $table->string('name')->nullable()->default('')->comment('落地页名称');
            $table->string('img_id')->nullable()->default(0)->comment('图片id');
            $table->string('img')->nullable()->default('')->comment('图片');
            $table->string('pid')->default('')->comment('pid');
            $table->string('good_id')->default('')->comment('商品id');
            $table->integer('wb_app_id')->default(0)->comment('微博授权id');
            $table->string('wb_app_name')->default('')->comment('微博名称');
            $table->tinyInteger('skip')->default(0)->comment('0点击跳转 1自动跳转');
            $table->tinyInteger('skip_time')->default(0)->comment('自动跳转时间');
            $table->string('link')->default('')->comment('监测链接');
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
        Schema::dropIfExists('page_link');
    }
}
