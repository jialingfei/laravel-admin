<?php


use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateTbPidTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tb_pid', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('wb_app_id')->default(0)->comment('wb_apps主键id');
            $table->string('pid')->default('')->comment('pid');
            $table->string('name')->default('')->comment('商家pid名称');
            $table->tinyInteger('status')->default(0)->comment('是否禁用，0正常 1禁用');
            $table->timestamps();
        });
        DB::statement("ALTER TABLE `tb_pid` comment '淘宝pid集合'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tb_pid');
    }
}
