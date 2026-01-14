<?php


use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateTbOrderListTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tb_order_list', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('tb_auth_id',30)->default('')->comment('订单所属联盟ID');
            $table->decimal('pay_price')->default(0)->comment('买家确认收货的付款金额（不包含运费金额）');
            $table->decimal('pub_share_fee')->default(0)->comment("结算预估收入=结算金额*提成。");
            $table->string('trade_id',30)->default('')->comment('买家通过购物车购买的每个商品对应的订单编号，此订单编号并未在淘宝买家后台透出');
            $table->tinyInteger('tk_order_role')->default(0)->comment('二方：佣金收益的第一归属者； 三方：从其他淘宝客佣金中进行分成的推广者');
            $table->integer('tk_earning_time')->default(0)->comment('订单确认收货后且商家完成佣金支付的时间');
            $table->string('adzone_id',30)->default('')->comment('推广位管理下的推广位名称对应的ID，同时也是pid=mm_1_2_3中的“3”这段数字');
            $table->decimal('pub_share_rate')->default(0)->comment('从结算佣金中分得的收益比率');
            $table->tinyInteger('refund_tag')->default(0)->comment('维权标签，0 含义为非维权 1 含义为维权订单');
            $table->decimal('subsidy_rate')->default(0)->comment('平台给与的补贴比率，如天猫、淘宝、聚划算等');
            $table->decimal('tk_total_rate')->default(0)->comment('提成=收入比率*分成比率。指实际获得收益的比率');
            $table->string('seller_nick',30)->default('')->comment('掌柜旺旺');
            $table->string('pub_id',30)->default('')->comment('推广者的会员id');
            $table->decimal('alimama_rate')->default(0)->comment('推广者赚取佣金后支付给阿里妈妈的技术服务费用的比率');
            $table->string('subsidy_type',10)->default('')->comment('平台出资方，如天猫、淘宝、或聚划算等');
            $table->string('item_img')->default('')->comment('商品图片');
            $table->decimal('pub_share_pre_fee')->default(0)->comment('付款预估收入=付款金额*提成。');
            $table->decimal('alipay_total_price')->default(0)->comment('买家拍下付款的金额（不包含运费金额）');
            $table->string('site_name',50)->default('')->comment('媒体管理下的对应ID的自定义名称');
            $table->decimal('subsidy_fee')->default(0)->comment('补贴金额=结算金额*补贴比率');
            $table->decimal('alimama_share_fee')->default(0)->comment('技术服务费=结算金额*收入比率*技术服务费率。推广者赚取佣金后支付给阿里妈妈的技术服务费用');
            $table->string('order_type',10)->default('')->comment('订单所属平台类型，包括天猫、淘宝、聚划算等');
            $table->integer('tk_create_time')->default(0)->comment('订单创建的时间，该时间同步淘宝，可能会略晚于买家在淘宝的订单创建时间');
            $table->string('flow_source',10)->default('')->comment('产品类型');
            $table->string('terminal_type',10)->default('')->comment('成交平台');
            $table->string('adzone_name',50)->default('')->comment('推广位管理下的自定义推广位名称');
            $table->decimal('total_commission_rate')->default(0)->comment('佣金比率');
            $table->string('item_link')->default('')->comment('商品链接');
            $table->string('site_id',50)->default('')->comment('媒体管理下的ID，同时也是pid=mm_1_2_3中的“2”这段数字');
            $table->string('seller_shop_title',100)->default('')->comment('店铺名称');
            $table->decimal('income_rate')->default(0)->comment('订单结算的佣金比率+平台的补贴比率');
            $table->string('total_commission_fee',10)->default('')->comment('佣金金额=结算金额*佣金比率');
            $table->string('special_id',50)->default('')->comment('会员运营ID');
            $table->string('relation_id',50)->default('')->comment('渠道关系ID会员运营ID');
            $table->integer('tk_deposit_time')->default(0)->comment('预售时期，用户对预售商品支付定金的付款时间，可能略晚于在淘宝付定金时间');
            $table->integer('tb_deposit_time')->default(0)->comment('预售时期，用户对预售商品支付定金的付款时间');
            $table->decimal('deposit_price')->default(0)->comment('预售时期，用户对预售商品支付的定金金额');
            $table->decimal('tk_commission_pre_fee_for_media_platform')->default(0)->comment('预估内容专项服务费');
            $table->decimal('tk_commission_fee_for_media_platform')->default(0)->comment('结算内容专项服务费');
            $table->decimal('tk_commission_rate_for_media_platform')->default(0)->comment('内容专项服务费率');
            $table->string('alsc_id',50)->default('')->comment('口碑子订单号');
            $table->string('alsc_pid',50)->default('')->comment('口碑父订单号');
            $table->text('service_fee_dto_list')->comment('服务费信息');
            $table->string('lx_rid',50)->default('')->comment('激励池对应的rid');
            $table->string('is_lx',5)->default('')->comment('订单是否为激励池订单 1，表征是 0，表征否');

            $table->string('behavior',5)->default('')->comment('客户行为码');
            $table->string('pid',50)->default('')->comment('pid');
            $table->string('good_id',100)->default('')->comment('商品id');
            $table->string('click_id',100)->default('')->comment('mark_id,点击id');
            $table->integer('click_time')->default(0)->comment('点击时间');
            $table->integer('order_create_time')->default(0)->comment('创建时间');
            $table->integer('order_pay_time')->default(0)->comment('订单付款时间');
            $table->integer('order_pay_click_time')->default(0)->comment('淘宝付款时间');
            $table->string('item_name',100)->default('')->comment('商品名称');
            $table->decimal('item_price')->default(0)->comment('商品单价，元');
            $table->decimal('payment_amount')->default(0)->comment('商品付款金额，元');
            $table->tinyInteger('quantity_of_item')->default(0)->comment('商品数量');
            $table->string('category',50)->default('')->comment('类目名称');
            $table->tinyInteger('tk_status')->default(0)->comment('订单状态，3：订单结算，12：订单付款， 13：订单失效，14：订单成功');
            $table->string('order_status',10)->default('')->comment('订单状态，只支持【已付款】');
            $table->string('order_id',50)->default('')->comment('淘宝订单号');
            $table->tinyInteger('c_status')->default(0)->comment('该订单是否绑定click_id，0未，1已绑定');
            $table->tinyInteger('match')->default(0)->comment('是否模糊匹配，0模糊，1精准');
            $table->tinyInteger('status')->default(0)->comment('0未上报 1上报成功');
            $table->bigInteger('wb_click_id')->default(0)->comment('微博click表自增id');
            $table->integer('wb_app_id')->default(0)->comment('微博应用id');
            $table->timestamps();

            $table->unique(['order_id','good_id']);
        });
        DB::statement("ALTER TABLE `tb_order_list` comment '淘宝订单匹配click_id表'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tb_order_list');
    }
}
