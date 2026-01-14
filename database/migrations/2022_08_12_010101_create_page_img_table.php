<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePageImgTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('page_img', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('userid')->nullable()->default(0)->comment('用户id');
            $table->string('img')->nullable()->default('')->comment('图片路径');
            $table->string('name')->nullable()->default('')->comment('简介');
            $table->tinyInteger('status')->nullable()->default(1)->comment('1显示 2隐藏');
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
        Schema::dropIfExists('page_img');
    }
}
