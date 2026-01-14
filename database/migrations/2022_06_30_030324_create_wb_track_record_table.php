<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateWbTrackRecordTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wb_track_record', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('order_list_id')->default(0)->comment('订单表id');
            $table->tinyInteger('status')->default(0)->comment('0上报失败 1上报成功');
            $table->text('remark')->comment('备注');
            $table->timestamps();
        });
        DB::statement("ALTER TABLE `wb_track_record` comment '微博线索上报记录表'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wb_track_record');
    }
}
