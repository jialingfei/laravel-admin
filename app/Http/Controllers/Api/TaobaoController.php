<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Common\Utils;
use App\Http\Controllers\Controller;
use App\Mail\TokenMail;
use App\Models\AuthIdsModel;
use App\Models\ClickIdsKsTbModel;
use App\Models\TbOrderListModel;
use App\Models\UcClickIdsModel;
use App\Models\WbAppsModel;
use App\Models\WbClickIdsModel;
use App\Models\GoogleTranslateModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

/**
 * 淘宝接口
 * Class TaobaoController
 * @package App\Http\Controllers\Api
 */
class TaobaoController extends Controller{


    private $apikey;
    private $getTokenInfoUrl;

    function __construct()
    {
        $this->tbUrl = config('param.taobao.tb_url');#获取订单列表接口地址-即将下线
        $this->tbOrderUrl = config('param.taobao.tb_order_url');#获取淘宝客订单地址
        $this->tbTurnUrl = config('param.taobao.tb_turn_url');#淘宝高佣转链地址接口
        $this->getInfoUrl = config('param.taobao.tb_get_info_url');#获取订单侠平台用户信息
        $this->getTokenInfoUrl = config('param.taobao.tb_get_info_token_url');#获取订单侠平台用户授权
        $this->apikey = config('param.taobao.apikey');#apikey
        #维易
        $this->wyOrderUrl = config('param.taobao.wy_order_url');
        $this->wyApikey = config('param.taobao.wy_apikey');
    }


    /**
     * 获取淘宝订单接口 -订单侠
     */
    public function orderlistnew(){
        $time = time();
        $start_time = date("Y-m-d H:i:s",$time-60*10);
        $end_time = date("Y-m-d H:i:s",$time);

        #$start_time = "2024-04-15 02:00:00";
        #$end_time = "2024-04-15 04:59:59";


        $tb_auth_ids = AuthIdsModel::where('status',0)->get();

        #授权到订单侠中tb_auth_id
        foreach($tb_auth_ids as $k => $v){
            $param = [];
            $param['apikey'] = $this->apikey;
            $param['start_time'] = $start_time;
            $param['end_time'] = $end_time;
            $param['page_size'] = 100;
            $param['page_no'] = 1;
            $param['query_type'] = 4;#查询时间类型，1：按照订单淘客创建时间查询，2:按照订单淘客付款时间查询，3:按照订单淘客结算时间查询，4:按照订单更新时间；

            if ($v['type'] == 1){
                $param['tb_auth_id'] = $v['auth_id'];
            }
            if ($v['type'] == 2){
                $param['access_token'] = $v['access_token'];
            }

            $request = Http::post($this->tbOrderUrl,$param);

            if ($request->getStatusCode() != 200){
                #订单请求失败
                $message = "[订单侠-http]获取订单新接口-[tb_auth_id:".$v['auth_id'].",公司:".$v['auth_name']."]请求失败";
                Log::info($message);
                continue;
            }

            $requestRes = json_decode($request->getBody()->getContents(),true);
            #print_r($requestRes);die;
            if (isset($requestRes['code']) && $requestRes['code'] != 200){
                if ($requestRes['code'] == 4013){
                    if ($v['type'] == 1){
                        AuthIdsModel::where("auth_id",$v['auth_id'])->update(['status'=>2]);
                    }
                    if ($v['type'] == 2){
                        AuthIdsModel::where("access_token",$v['access_token'])->update(['status'=>2]);
                    }
                }
                $message = "[订单侠-淘宝数据拉取]新接口-[tb_auth_id:".$v['auth_id'].",公司:".$v['auth_name']."]-时间:".date("Y-m-d H:i:s",time()).',第1页,数据拉取失败,订单侠返回数据:'.$requestRes['msg'].'原始:'.json_encode($requestRes);
                Log::info($message);continue;
            }
            $order_status = [12];#支付完订单  3：订单结算，12：订单付款， 13：订单失效，14：订单成功

            if (!is_array($requestRes['data'])){
                continue;
            }
            #print_r($requestRes);die;

            #处理订单
            foreach($requestRes['data'] as $key => $value){
                #if (in_array($value['tk_status'],$order_status)){
                    $in_data['behavior'] = 2001;#
                    $in_data['good_id'] = $value['item_id']??'';#商品id
                    $in_data['click_time'] = isset($value['click_time']) ? strtotime($value['click_time']) : 0;#点击时间
                    $in_data['order_create_time'] = isset($value['tk_create_time']) ? strtotime($value['tk_create_time']) : 0;#创建时间
                    $in_data['order_pay_time'] = isset($value['tb_paid_time']) ? strtotime($value['tb_paid_time']) : 0;#付款时间
                    $in_data['order_pay_click_time'] = isset($value['tk_paid_time']) ? strtotime($value['tk_paid_time']) : 0;#付款时间
                    $in_data['modified_time'] = isset($value['modified_time']) ? strtotime($value['modified_time']) : 0;#更新时间
                    $in_data['item_name'] = $value['item_title']??'';#商品名称
                    $in_data['item_price'] = $value['item_price']??0;#商品单价
                    $in_data['payment_amount'] = $value['alipay_total_price']??0;#商品付款金额
                    $in_data['quantity_of_item'] = $value['item_num']??0;#商品数量
                    $in_data['category'] = $value['item_category_name']??'';#类目名称
                    $in_data['tk_status'] = $value['tk_status']??0;#订单状态
                    $tb_status = ['3'=>'订单结算','12'=>'订单付款', '13' =>'订单失效','14' =>'订单成功'];
                    $in_data['order_status'] = $tb_status[$in_data['tk_status']]??'未知';#订单状态
                    $in_data['order_id'] = $value['trade_parent_id']??'';#订单id  字段唯一
                    $in_data['created_at'] = date("Y-m-d H:i:s",time());
                    $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                    $in_data['tb_auth_id'] = $v['auth_id'];
                    $in_data['pay_price'] = $value['pay_price']??0;
                    $in_data['pub_share_fee'] = $value['pub_share_fee']??0;
                    $in_data['trade_id'] = $value['trade_id']??'';
                    $in_data['tk_order_role'] = $value['tk_order_role']??0;
                    $in_data['tk_earning_time'] = isset($value['tk_earning_time']) ? strtotime($value['tk_earning_time']) : 0;
                    $in_data['pid'] = "mm_".$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'];
                    $in_data['adzone_id'] = $value['adzone_id'];
                    $in_data['pub_share_rate'] = $value['pub_share_rate']??0;
                    $in_data['refund_tag'] = $value['refund_tag']??0;
                    $in_data['subsidy_rate'] = $value['subsidy_rate']??0;
                    $in_data['tk_total_rate'] = $value['tk_total_rate']??0;
                    $in_data['seller_nick'] = $value['seller_nick']??'';
                    $in_data['pub_id'] = $value['pub_id']??'';
                    $in_data['alimama_rate'] = $value['alimama_rate']??0;
                    $in_data['subsidy_type'] = $value['subsidy_type']??'';
                    $in_data['item_img'] = $value['item_img']??'';
                    $in_data['pub_share_pre_fee'] = $value['pub_share_pre_fee']??0;
                    $in_data['alipay_total_price'] = $value['alipay_total_price']??0;
                    $in_data['site_name'] = $value['site_name']??'';
                    $in_data['subsidy_fee'] = $value['subsidy_fee']??0;
                    $in_data['alimama_share_fee'] = $value['alimama_share_fee']??0;
                    $in_data['order_type'] = $value['order_type']??'';
                    $in_data['tk_create_time'] = strtotime($value['tk_create_time']);
                    $in_data['flow_source'] = $value['flow_source']??'';
                    $in_data['terminal_type'] = $value['terminal_type']??'';
                    $in_data['adzone_name'] = $value['adzone_name']??'';
                    $in_data['total_commission_rate'] = $value['total_commission_rate']??0;
                    $in_data['item_link'] = $value['item_link']??'';
                    $in_data['site_id'] = $value['site_id']??'';
                    $in_data['seller_shop_title'] = $value['seller_shop_title']??'';
                    $in_data['income_rate'] = $value['income_rate']??0;
                    $in_data['total_commission_fee'] = $value['total_commission_fee']??'';
                    $in_data['special_id'] = $value['special_id']??0;
                    $in_data['relation_id'] = $value['relation_id']??0;
                    $in_data['tk_deposit_time'] = ($value['tk_deposit_time'] != '--') ? strtotime($value['tk_deposit_time']) : $value['tk_deposit_time'];
                    $in_data['deposit_price'] = $value['deposit_price']??0;
                    $in_data['tk_commission_pre_fee_for_media_platform'] = $value['tk_commission_pre_fee_for_media_platform']??0;
                    $in_data['tk_commission_fee_for_media_platform'] = $value['tk_commission_fee_for_media_platform']??0;
                    $in_data['tk_commission_rate_for_media_platform'] = $value['tk_commission_rate_for_media_platform']??0;
                    $in_data['alsc_id'] = $value['alsc_id']??0;
                    $in_data['alsc_pid'] = $value['alsc_pid']??0;
                    $in_data['service_fee_dto_list'] = isset($value['service_fee_dto_list'])?json_encode($value['service_fee_dto_list']):'';
                    $in_data['lx_rid'] = $value['lx_rid']??0;
                    $in_data['is_lx'] = $value['is_lx']??0;

                    $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                    # 1代表定金订单，2代表尾款订单，0代表常规订单
                    if ($value['deposit_price'] == 0){
                        $in_data['tb_order_type'] = 0;
                    }
                    if ($value['deposit_price'] > 0){
                        $in_data['tb_order_type'] = 1;
                        if ($value['deposit_price'] != $in_data['alipay_total_price']){
                            $in_data['tb_order_type'] = 2;
                        }
                    }

                    #Db::table("tb_order_list")->insertOrIgnore($in_data);
                    $info = TbOrderListModel::where("order_id",$in_data['order_id'])->where("item_name",$in_data['item_name'])->first();
                    if ($info){
                        TbOrderListModel::where("order_id",$in_data['order_id'])->where("item_name",$in_data['item_name'])->update($in_data);
                    }else{
                        TbOrderListModel::create($in_data);
                    }
                    #Db::table("tb_order_list")->updateOrInsert(['order_id'=>$in_data['order_id'],'good_id'=>$in_data['good_id']],$in_data);
                #}
            }

            #还有下一页
            $i = 1;
            while($requestRes['has_next'] == 1){
                $param['position_index'] = $requestRes['position_index'];
                $param['page_no'] = ++$i;
                $request = Http::post($this->tbOrderUrl,$param);
                if ($request->getStatusCode() != 200){
                    #订单请求失败
                    $message = "[订单侠-http]获取订单新接口-[tb_auth_id:".$v['auth_id'].",公司:".$v['auth_name']."]第".$i."页,请求失败";
                    Log::info($message);
                    continue;
                }

                $requestRes = json_decode($request->getBody()->getContents(),true);
                if (isset($requestRes['code']) && $requestRes['code'] != 200){
                    $message = "[订单侠-淘宝数据拉取]新接口-[tb_auth_id:".$v['auth_id'].",公司:".$v['auth_name']."]-时间:".date("Y-m-d H:i:s",time()).',第'.$i.'页,数据拉取失败,订单侠返回数据:'.$requestRes['msg'];
                    Log::info($message);continue;
                }

                #处理订单
                foreach($requestRes['data'] as $key => $value){
                    #if (in_array($value['tk_status'],$order_status)){
                        $in_data['behavior'] = 2001;#
                        $in_data['good_id'] = $value['item_id'];#商品id
                        $in_data['click_time'] = strtotime($value['click_time']);#点击时间
                        $in_data['order_create_time'] = strtotime($value['tk_create_time']);#创建时间
                        $in_data['order_pay_time'] = strtotime($value['tb_paid_time']);#付款时间
                        $in_data['order_pay_click_time'] = strtotime($value['tk_paid_time']);#付款时间
                        $in_data['item_name'] = $value['item_title']??'';#商品名称
                        $in_data['item_price'] = $value['item_price']??0;#商品单价
                        $in_data['payment_amount'] = $value['alipay_total_price']??0;#商品付款金额
                        $in_data['quantity_of_item'] = $value['item_num']??0;#商品数量
                        $in_data['category'] = $value['item_category_name']??'';#类目名称
                        $in_data['tk_status'] = $value['tk_status']??0;#订单状态
                        $tb_status = ['3'=>'订单结算','12'=>'订单付款', '13' =>'订单失效','14' =>'订单成功'];
                        $in_data['order_status'] = $tb_status[$in_data['tk_status']]??'未知';#订单状态
                        $in_data['order_id'] = $value['trade_parent_id'];#订单id  字段唯一
                        $in_data['created_at'] = date("Y-m-d H:i:s",time());
                        $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                        $in_data['tb_auth_id'] = $v['auth_id'];
                        $in_data['pay_price'] = $value['pay_price']??0;
                        $in_data['pub_share_fee'] = $value['pub_share_fee'];
                        $in_data['trade_id'] = $value['trade_id'];
                        $in_data['tk_order_role'] = $value['tk_order_role'];
                        $in_data['tk_earning_time'] = isset($value['tk_earning_time']) ? strtotime($value['tk_earning_time']) : 0;
                        $in_data['adzone_id'] = $value['adzone_id'];
                        $in_data['pub_share_rate'] = $value['pub_share_rate'];
                        $in_data['refund_tag'] = $value['refund_tag'];
                        $in_data['subsidy_rate'] = $value['subsidy_rate'];
                        $in_data['tk_total_rate'] = $value['tk_total_rate'];
                        $in_data['seller_nick'] = $value['seller_nick'];
                        $in_data['pub_id'] = $value['pub_id'];
                        $in_data['alimama_rate'] = $value['alimama_rate'];
                        $in_data['subsidy_type'] = $value['subsidy_type'];
                        $in_data['item_img'] = $value['item_img'];
                        $in_data['pub_share_pre_fee'] = $value['pub_share_pre_fee'];
                        $in_data['alipay_total_price'] = $value['alipay_total_price'];
                        $in_data['site_name'] = $value['site_name'];
                        $in_data['subsidy_fee'] = $value['subsidy_fee'];
                        $in_data['alimama_share_fee'] = $value['alimama_share_fee'];
                        $in_data['order_type'] = $value['order_type'];
                        $in_data['tk_create_time'] = strtotime($value['tk_create_time']);
                        $in_data['flow_source'] = $value['flow_source'];
                        $in_data['terminal_type'] = $value['terminal_type'];
                        $in_data['adzone_name'] = $value['adzone_name'];
                        $in_data['total_commission_rate'] = $value['total_commission_rate'];
                        $in_data['item_link'] = $value['item_link'];
                        $in_data['site_id'] = $value['site_id'];
                        $in_data['seller_shop_title'] = $value['seller_shop_title'];
                        $in_data['income_rate'] = $value['income_rate'];
                        $in_data['total_commission_fee'] = $value['total_commission_fee'];
                        $in_data['special_id'] = $value['special_id']??0;
                        $in_data['relation_id'] = $value['relation_id']??0;
                        $in_data['tk_deposit_time'] = ($value['tk_deposit_time'] != '--') ? strtotime($value['tk_deposit_time']) : $value['tk_deposit_time'];
                        $in_data['deposit_price'] = $value['deposit_price'];
                        $in_data['tk_commission_pre_fee_for_media_platform'] = $value['tk_commission_pre_fee_for_media_platform'];
                        $in_data['tk_commission_fee_for_media_platform'] = $value['tk_commission_fee_for_media_platform'];
                        $in_data['tk_commission_rate_for_media_platform'] = $value['tk_commission_rate_for_media_platform'];
                        $in_data['alsc_id'] = $value['alsc_id']??0;
                        $in_data['alsc_pid'] = $value['alsc_pid']??0;
                        $in_data['service_fee_dto_list'] = isset($value['service_fee_dto_list'])?json_encode($value['service_fee_dto_list']):'';
                        $in_data['lx_rid'] = $value['lx_rid']??0;
                        $in_data['is_lx'] = $value['is_lx']??0;

                        $in_data['updated_at'] = date("Y-m-d H:i:s",time());


                        #Db::table("tb_order_list")->insertOrIgnore($in_data);
                        #Db::table("tb_order_list")->updateOrInsert(['order_id'=>$in_data['order_id'],'good_id'=>$in_data['good_id']],$in_data);
                        $info = TbOrderListModel::where("order_id",$in_data['order_id'])->where("item_name",$in_data['item_name'])->first();
                        if ($info){
                            TbOrderListModel::where("order_id",$in_data['order_id'])->where("item_name",$in_data['item_name'])->update($in_data);
                        }else{
                            TbOrderListModel::create($in_data);
                        }

                    #}
                }

            }

        }

    }


##==============================微博-匹配=====================================

    /**
     * 进行匹配微博表中click_id
     * 每10分钟匹配一次
     */
    public function orderToClick(){
        #普通订单&定金订单

        $time = strtotime("-1 day");
        #$time = strtotime("-1 hour");
        #$time = 1684354654;

        $data = Db::table("tb_order_list")->where("modified_time",">",$time)->where("alipay_total_price","<>",0)->where("c_status",0)->where("tb_order_type","<",2)->where("order_pay_time",">",0)->groupBy(["order_id"])->get([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item")
        ]);

        $str = '';
        $accurateData = [];#精准匹配数
        $vagueData = [];#模糊匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = 'mm_'.$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'].'_'.$value['click_time'];#拼接参数格式  媒体管理下的ID_推广位管理下的推广位名称对应的ID_商品id_点击时间
            $redisData = Redis::smembers($redisKey);
            #有值
            $reCount = count($redisData);
            if ($reCount){

                $resData = json_decode($redisData[0],true);

                #仅有一条记录为精准匹配
                if ($reCount == 1){
                    $value['match'] = 1;#精准匹配
                }

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['wb_click_id'] = $update['wb_click_id'] = $resData['id'];
                $value['wb_app_id']   = $update['wb_app_id']   = $resData['wb_app_id']??0;
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']  = $update['platform'] = 1;#1微博 2阿里汇川

                TbOrderListModel::where("order_id",$value['order_id'])->update($update);

                $wbData['status'] = 1;
                $wbData['tb_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                WbClickIdsModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_to_wb";
                Redis::rpush($tbKey,json_encode($value));
                #删除微博缓存
                Redis::srem($redisKey,json_encode(['click_id'=>$resData['click_id'],'id'=>$resData['id'],'wb_app_id'=>$resData['wb_app_id']]));

                $accurateData[] = $value['id'];#精准匹配数据
                unset($data[$key]);
            }
        }

        #向上追溯30分钟
        foreach ($data as $key => $value){
            $value = (array)$value;
            for ($i = 1;$i <= 60*30; $i++){
                $redisKey = 'mm_'.$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'].'_'.($value['click_time']-$i);
                $redisData = Redis::smembers($redisKey);
                #有值
                $reCount = count($redisData);
                if ($reCount){
                    $resData = json_decode($redisData[0],true);

                    $value['click_id']    = $update['click_id']    = $resData['click_id'];
                    $value['wb_click_id'] = $update['wb_click_id'] = $resData['id'];
                    $value['wb_app_id']   = $update['wb_app_id']   = $resData['wb_app_id']??0;
                    $value['c_status']    = $update['c_status']    = 1;
                    $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                    $value['platform']    = $update['platform'] = 1;#1微博 2阿里汇川
                    #TbOrderListModel::where("id",$value['id'])->update($value);
                    #$update['click_id'] = $resData['click_id'];
                    #$update['wb_click_id'] = $resData['id'];
                    #$update['wb_app_id'] = $resData['wb_app_id']??0;
                    #$update['c_status'] = 1;
                    #$update['updated_at'] = date("Y-m-d H:i:s",time());
                    TbOrderListModel::where("order_id",$value['order_id'])->update($update);

                    $wbData['status'] = 1;
                    $wbData['tb_order_list_id'] = $value['id'];
                    $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                    WbClickIdsModel::where("id",$resData['id'])->update($wbData);

                    #存入缓存
                    $tbKey = "order_to_wb";
                    Redis::rpush($tbKey,json_encode($value));
                    #删除微博缓存
                    Redis::srem($redisKey,json_encode(['click_id'=>$resData['click_id'],'id'=>$resData['id'],'wb_app_id'=>$resData['wb_app_id']]));
                    $vagueData[] = $value['id'];#模糊匹配数
                    unset($data[$key]);
                    break;
                }
            }
        }

        #尾款订单
        $balanceData = [];
        $balancePayment = Db::table("tb_order_list")->where("modified_time",">",$time)->where("c_status",1)->where("tb_order_type",2)->groupBy(['order_id'])->get([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item"),
            DB::raw("sum(deposit_price) as deposit_price"),#定金
            DB::raw("sum(alipay_total_price) as alipay_total_price")#总金额
        ]);

        #写入缓存
        foreach($balancePayment as $key => $value){
            $value = (array)$value;
            $update_1['updated_at'] = date("Y-m-d H:i:s",time());
            $update_1['c_status'] = 2;#该订单是否绑定click_id，0未，1已绑定，2尾款订单是否绑定
            TbOrderListModel::where("order_id",$value['order_id'])->update($update_1);

            $value['payment_amount'] = $value['alipay_total_price'] - $value['deposit_price'];#需要上报的尾款金额

            #存入缓存
            $tbKey = "order_to_wb";
            Redis::rpush($tbKey,json_encode($value));
            $balanceData[] = $value['id'];#尾款订单
            unset($balancePayment[$key]);
        }

        $msg = "[淘宝订单匹配微博click]"."精准匹配数:".count($accurateData).",模糊匹配数:".count($vagueData).",尾款匹配数:".count($balanceData).";精准匹配数据:".json_encode($accurateData).",模糊匹配数据:".json_encode($vagueData).",尾款订单匹配数据:".json_encode($balanceData);
        Log::info($msg);

    }

    /**
     * 手动关联匹配淘宝&微博
     */
    public function manualOrderToClick(Request $request){
        $order_id = $request->get("order_id")??0;
        $wb_id = $request->get("wb_id")??0;

        #进行匹配
        if (!$order_id || !$wb_id){
            echo "请输入订单表自增id&微博表自增id";die;
        }

        #查询订单信息
        $o_id = TbOrderListModel::where("id",$order_id)->groupBy(["order_id"])->value('order_id');

        $orderInfo = Db::table("tb_order_list")->where("order_id",$o_id)->groupBy(["order_id"])->first([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item"),
            DB::raw("sum(deposit_price) as deposit_price"),#定金
            DB::raw("sum(alipay_total_price) as alipay_total_price")#总金额
        ]);
        $orderInfo = get_object_vars($orderInfo);

        #$orderInfo = TbOrderListModel::where("id",$order_id)->first()->toarray();
        if ( ($orderInfo['c_status'] == 1 && $orderInfo['tb_order_type'] < 2) || ($orderInfo['c_status'] == 2 && $orderInfo['tb_order_type'] == 2) ){
            echo "该订单已经匹配";die;
        }
        #通过订单查询是否有匹配的微博id
        $wbInfo = WbClickIdsModel::where("id",$wb_id)->first();
        if ($wbInfo['status'] == 1){
            echo "该微博id已被匹配";die;
        }
        #普通订单&&定金订单
        if ($orderInfo['tb_order_type'] < 2){
            #进行匹配
            $orderInfo['click_id'] = $update['click_id'] = $wbInfo['click_id'];
            $orderInfo['wb_click_id'] = $update['wb_click_id'] = $wbInfo['id'];
            $orderInfo['wb_app_id'] = $update['wb_app_id'] = $wbInfo['wb_app_id']??0;
            $orderInfo['c_status'] = $update['c_status'] = 1;
            $update['updated_at'] = date("Y-m-d H:i:s",time());

            TbOrderListModel::where("order_id",$orderInfo['order_id'])->update($update);

            $wbData['status'] = 1;
            $wbData['tb_order_list_id'] = $orderInfo['id'];
            WbClickIdsModel::where("id",$wbInfo['id'])->update($wbData);
        }
        #尾款订单
        if ($orderInfo['tb_order_type'] == 2){
            $update_1['updated_at'] = date("Y-m-d H:i:s",time());
            $update_1['c_status'] = 2;#该订单是否绑定click_id，0未，1已绑定，2尾款订单是否绑定
            TbOrderListModel::where("order_id",$orderInfo['order_id'])->update($update_1);

            $orderInfo['payment_amount'] = $orderInfo['alipay_total_price'] - $orderInfo['deposit_price'];#尾款金额
        }

        #存入缓存
        $tbKey = "order_to_wb";
        Redis::rpush($tbKey,json_encode($orderInfo));

    }


##==============================快手-匹配=====================================

    /**
     * 淘宝匹配快手
     */
    public function orderKsToClick(){
        #普通订单&定金订单
        $time = strtotime("-1 hour");
        $shop_name = ['清素洁旗舰店'];
        $data = Db::table("tb_order_list")->where("modified_time",">",$time)->where("alipay_total_price","<>",0)->where("c_status",0)->where("tb_order_type","<",2)->where("order_pay_time",">",0)->whereIn("seller_shop_title",$shop_name)->groupBy(["order_id"])->get([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item")
        ]);

        $str = '';
        $accurateData = [];#精准匹配数
        $vagueData = [];#模糊匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = 'click_id_ks_to_tb_mm_'.$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'].'_'.$value['click_time'];#拼接参数格式  媒体管理下的ID_推广位管理下的推广位名称对应的ID_商品id_点击时间
            $redisData = Redis::smembers($redisKey);

            #有值
            $reCount = count($redisData);
            if ($reCount){
                $resData = json_decode($redisData[0],true);

                #仅有一条记录为精准匹配
                if ($reCount == 1){
                    $value['match'] = $update['match'] = 1;#精准匹配
                }

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['click_ids'] = $update['click_ids'] = $resData['id']??0;
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']  = $update['platform'] = 4;#1微博 2阿里汇川 3头条 4快手

                TbOrderListModel::where("order_id",$value['order_id'])->update($update);

                $wbData['status'] = 1;
                $wbData['tb_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                ClickIdsKsTbModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_ks_to_tb";
                Redis::rpush($tbKey,json_encode($value));
                #删除微博缓存
                Redis::srem($redisKey,json_encode(['click_id'=>$resData['click_id'],'id'=>$resData['id']]));

                $accurateData[] = $value['id'];#精准匹配数据
                unset($data[$key]);
            }
        }

        #向上追溯30分钟
        foreach ($data as $key => $value){
            $value = (array)$value;
            for ($i = 1;$i <= 60*30; $i++){
                $redisKey = 'click_id_ks_to_tb_mm_'.$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'].'_'.($value['click_time']-$i);
                $redisData = Redis::smembers($redisKey);
                #有值
                $reCount = count($redisData);
                if ($reCount){
                    $resData = json_decode($redisData[0],true);

                    $value['click_id']    = $update['click_id']    = $resData['click_id'];
                    $value['click_ids'] = $update['click_ids'] = $resData['id']??0;
                    $value['c_status']    = $update['c_status']    = 1;
                    $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                    $value['platform']    = $update['platform'] = 4;#1微博 2阿里汇川 3头条 4快手
                    TbOrderListModel::where("order_id",$value['order_id'])->update($update);

                    $wbData['status'] = 1;
                    $wbData['tb_order_list_id'] = $value['id'];
                    $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                    ClickIdsKsTbModel::where("id",$resData['id'])->update($wbData);

                    #存入缓存
                    $tbKey = "order_ks_to_tb";
                    Redis::rpush($tbKey,json_encode($value));
                    #删除微博缓存
                    Redis::srem($redisKey,json_encode(['click_id'=>$resData['click_id'],'id'=>$resData['id']]));
                    $vagueData[] = $value['id'];#模糊匹配数
                    unset($data[$key]);
                    break;
                }
            }
        }

        #尾款订单
        $balanceData = [];
        $balancePayment = Db::table("tb_order_list")->where("modified_time",">",$time)->where("c_status",1)->where("tb_order_type",2)->groupBy(['order_id'])->get([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item"),
            DB::raw("sum(deposit_price) as deposit_price"),#定金
            DB::raw("sum(alipay_total_price) as alipay_total_price")#总金额
        ]);

        #写入缓存
        foreach($balancePayment as $key => $value){
            $value = (array)$value;
            $update_1['updated_at'] = date("Y-m-d H:i:s",time());
            $update_1['c_status'] = 2;#该订单是否绑定click_id，0未，1已绑定，2尾款订单是否绑定
            TbOrderListModel::where("order_id",$value['order_id'])->update($update_1);

            $value['payment_amount'] = $value['alipay_total_price'] - $value['deposit_price'];#需要上报的尾款金额

            #存入缓存
            $tbKey = "order_ks_to_tb";
            Redis::rpush($tbKey,json_encode($value));
            $balanceData[] = $value['id'];#尾款订单
            unset($balancePayment[$key]);
        }

        $msg = "[淘宝订单匹配快手click]"."精准匹配数:".count($accurateData).",模糊匹配数:".count($vagueData).",尾款匹配数:".count($balanceData).";精准匹配数据:".json_encode($accurateData).",模糊匹配数据:".json_encode($vagueData).",尾款订单匹配数据:".json_encode($balanceData);
        Log::info($msg);
    }

##==============================阿里汇川-匹配=====================================

    /**
     * 进行匹配uc表中click_id
     * 每3分钟匹配一次
     */
    public function orderUcToClick(){
        #普通订单&定金订单
        $time = strtotime("-1 hour");
        $data = Db::table("tb_order_list")->where("modified_time",">",$time)->where("alipay_total_price","<>",0)->where("c_status",0)->where("tb_order_type","<",2)->groupBy(["order_id"])->get([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item")
        ]);

        $str = '';
        $accurateData = [];#精准匹配数
        $vagueData = [];#模糊匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = 'uc_mm_'.$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'].'_'.$value['click_time'];#拼接参数格式  媒体管理下的ID_推广位管理下的推广位名称对应的ID_商品id_点击时间
            $redisData = Redis::smembers($redisKey);
            #有值
            $reCount = count($redisData);
            if ($reCount){

                $resData = json_decode($redisData[0],true);

                #仅有一条记录为精准匹配
                if ($reCount == 1){
                    $value['match'] = 1;#精准匹配
                }

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['wb_click_id'] = $update['wb_click_id'] = $resData['id'];
                $value['wb_app_id']   = $update['wb_app_id']   = $resData['uc_app_id']??0;#
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']  = $update['platform'] = 2;#1微博 2阿里汇川
                $uc_link = UcClickIdsModel::where("id",$resData['id'])->value("link");
                $value['uc_link'] = $update['uc_link'] = $uc_link;

                TbOrderListModel::where("order_id",$value['order_id'])->update($update);

                $wbData['status'] = 1;
                $wbData['tb_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                UcClickIdsModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_to_uc";
                Redis::rpush($tbKey,json_encode($value));
                #删除微博缓存
                Redis::srem($redisKey,json_encode(['click_id'=>$resData['click_id'],'id'=>$resData['id'],'uc_app_id'=>$resData['uc_app_id']]));

                $accurateData[] = $value['id'];#精准匹配数据
                unset($data[$key]);
            }
        }

        #向上追溯30分钟
        foreach ($data as $key => $value){
            $value = (array)$value;
            for ($i = 1;$i <= 60*30; $i++){
                $redisKey = 'uc_mm_'.$value['pub_id'].'_'.$value['site_id'].'_'.$value['adzone_id'].'_'.($value['click_time']-$i);
                $redisData = Redis::smembers($redisKey);
                #有值
                $reCount = count($redisData);
                if ($reCount){
                    $resData = json_decode($redisData[0],true);

                    $value['click_id']    = $update['click_id']    = $resData['click_id'];
                    $value['wb_click_id'] = $update['wb_click_id'] = $resData['id'];
                    $value['wb_app_id']   = $update['wb_app_id']   = $resData['uc_app_id']??0;
                    $value['c_status']    = $update['c_status']    = 1;
                    $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                    $value['platform']    = $update['platform'] = 2;#1微博 2阿里汇川
                    $uc_link = UcClickIdsModel::where("id",$resData['id'])->value("link");
                    $value['uc_link'] = $update['uc_link'] = $uc_link;

                    TbOrderListModel::where("order_id",$value['order_id'])->update($update);

                    $wbData['status'] = 1;
                    $wbData['tb_order_list_id'] = $value['id'];
                    $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                    UcClickIdsModel::where("id",$resData['id'])->update($wbData);

                    #存入缓存
                    $tbKey = "order_to_uc";
                    Redis::rpush($tbKey,json_encode($value));
                    #删除微博缓存
                    Redis::srem($redisKey,json_encode(['click_id'=>$resData['click_id'],'id'=>$resData['id'],'uc_app_id'=>$resData['uc_app_id']]));
                    $vagueData[] = $value['id'];#模糊匹配数
                    unset($data[$key]);
                    break;
                }
            }
        }

        #尾款订单
        $balanceData = [];
        $balancePayment = Db::table("tb_order_list")->where("modified_time",">",$time)->where("c_status",1)->where("tb_order_type",2)->groupBy(['order_id'])->get([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item"),
            DB::raw("sum(deposit_price) as deposit_price"),#定金
            DB::raw("sum(alipay_total_price) as alipay_total_price")#总金额
        ]);

        #写入缓存
        foreach($balancePayment as $key => $value){
            $value = (array)$value;
            $update_1['updated_at'] = date("Y-m-d H:i:s",time());
            $update_1['c_status'] = 2;#该订单是否绑定click_id，0未，1已绑定，2尾款订单是否绑定
            TbOrderListModel::where("order_id",$value['order_id'])->update($update_1);

            $value['payment_amount'] = $value['alipay_total_price'] - $value['deposit_price'];#需要上报的尾款金额

            #存入缓存
            $tbKey = "order_to_uc";
            Redis::rpush($tbKey,json_encode($value));
            $balanceData[] = $value['id'];#尾款订单
            unset($balancePayment[$key]);
        }

        $msg = "[淘宝订单匹配uc-click]"."精准匹配数:".count($accurateData).",模糊匹配数:".count($vagueData).",尾款匹配数:".count($balanceData).";精准匹配数据:".json_encode($accurateData).",模糊匹配数据:".json_encode($vagueData).",尾款订单匹配数据:".json_encode($balanceData);
        Log::info($msg);

    }

    /**
     * 手动关联匹配淘宝&uc
     */
    public function manualOrderUcToClick(Request $request){
        $order_id = $request->get("order_id")??0;
        $uc_id = $request->get("uc_id")??0;

        #进行匹配
        if (!$order_id || !$uc_id){
            echo "请输入订单表自增id&uc表自增id";die;
        }

        #查询订单信息
        $o_id = TbOrderListModel::where("id",$order_id)->groupBy(["order_id"])->value('order_id');

        $orderInfo = Db::table("tb_order_list")->where("order_id",$o_id)->groupBy(["order_id"])->first([
            '*',
            DB::raw("sum(item_price) as item_price"),
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(quantity_of_item) as quantity_of_item"),
            DB::raw("sum(deposit_price) as deposit_price"),#定金
            DB::raw("sum(alipay_total_price) as alipay_total_price")#总金额
        ]);
        $orderInfo = get_object_vars($orderInfo);

        #$orderInfo = TbOrderListModel::where("id",$order_id)->first()->toarray();
        if ( ($orderInfo['c_status'] == 1 && $orderInfo['tb_order_type'] < 2) || ($orderInfo['c_status'] == 2 && $orderInfo['tb_order_type'] == 2) ){
            echo "该订单已经匹配";die;
        }
        #通过订单查询是否有匹配的uc-id
        $ucInfo = UcClickIdsModel::where("id",$uc_id)->first();
        if ($ucInfo['status'] == 1){
            echo "该uc-id已被匹配";die;
        }
        #普通订单&&定金订单
        if ($orderInfo['tb_order_type'] < 2){
            #进行匹配
            $orderInfo['click_id'] = $update['click_id'] = $ucInfo['click_id'];
            $orderInfo['wb_click_id'] = $update['wb_click_id'] = $ucInfo['id'];
            $orderInfo['wb_app_id'] = $update['wb_app_id'] = $ucInfo['uc_app_id']??0;
            $orderInfo['c_status'] = $update['c_status'] = 1;
            $update['updated_at'] = date("Y-m-d H:i:s",time());
            $update['platform'] = 2;

            $orderInfo['uc_link'] = $update['uc_link'] = $ucInfo['link'];
            TbOrderListModel::where("order_id",$orderInfo['order_id'])->update($update);

            $ucData['status'] = 1;
            $ucData['tb_order_list_id'] = $orderInfo['id'];
            UcClickIdsModel::where("id",$ucInfo['id'])->update($ucData);
        }
        #尾款订单
        if ($orderInfo['tb_order_type'] == 2){
            $update_1['updated_at'] = date("Y-m-d H:i:s",time());
            $update_1['c_status'] = 2;#该订单是否绑定click_id，0未，1已绑定，2尾款订单是否绑定
            TbOrderListModel::where("order_id",$orderInfo['order_id'])->update($update_1);

            $orderInfo['payment_amount'] = $orderInfo['alipay_total_price'] - $orderInfo['deposit_price'];#尾款金额
        }

        #存入缓存
        $tbKey = "order_to_uc";
        Redis::rpush($tbKey,json_encode($orderInfo));

    }

##==============================方法-未用=====================================

    /**
     * 维易淘宝客订单拉取-暂时不用
     * 官网： http://wsd.591hufu.com/doc/xinbantaokedingdanapi
     * 订单时间不超过3小时 ，如618、双11、年货节等大促期间预估时间段不可超过20分钟
     */
    public function WYorderlist(){
        $time = time();
        $start_time = date("Y-m-d H:i:s",$time-60*20);
        $end_time = date("Y-m-d H:i:s",$time);

        #$start_time = "2022-07-06 14:00:00";
        #$end_time = "2022-07-06 14:30:00";
        $vekey = $this->wyApikey;
        $param['start_time'] = $start_time;
        $param['end_time'] = $end_time;
        $param['vekey'] = $vekey;
        $param['page_size'] = 100;
        $param['page_no'] = 1;

        $request = Http::get($this->wyOrderUrl,$param);
        if ($request->getStatusCode() != 200){
            Log::info("[维易淘宝客http]请求失败");die;
        }
        $requestRes = json_decode($request->getBody()->getContents(),true);
        if (isset($requestRes['error']) && $requestRes['error'] != 0){
            Log::info("[维易淘宝客-淘宝数据拉取]拉取第1页订单失败,报错信息:".json_encode($requestRes['msg']));die;
        }
        $reList = $requestRes['data']['results']['publisher_order_dto']??[];
        $order_status = [12,14];#支付完订单  3：订单结算，12：订单付款， 13：订单失效，14：订单成功

        foreach($reList as $key => $value){
            if (in_array($value['tk_status'],$order_status)){
                $in_data['behavior'] = 2001;#
                #$in_data['pid'] = $v->pid;#pid
                $in_data['good_id'] = $value['item_id'];#商品id
                $in_data['click_time'] = strtotime($value['click_time']);#点击时间
                $in_data['order_create_time'] = strtotime($value['tk_create_time']);#创建时间
                $in_data['order_pay_time'] = strtotime($value['tb_paid_time']);#付款时间
                $in_data['order_pay_click_time'] = strtotime($value['tk_paid_time']);#付款时间
                $in_data['item_name'] = $value['item_title'];#商品名称
                $in_data['item_price'] = $value['item_price'];#商品单价
                $in_data['payment_amount'] = $value['alipay_total_price'];#商品付款金额
                $in_data['quantity_of_item'] = $value['item_num'];#商品数量
                $in_data['category'] = $value['item_category_name'];#类目名称
                $in_data['tk_status'] = $value['tk_status'];#订单状态
                $in_data['order_status'] = '已付款';#订单状态
                $in_data['order_id'] = $value['trade_parent_id'];#订单id  字段唯一
                $in_data['c_status'] = 0;#该订单是否绑定click_id，0未，1已绑定
                $in_data['status'] = 0;#0未使用 1已使用
                $in_data['created_at'] = date("Y-m-d H:i:s",time());
                $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                $in_data['tb_auth_id'] = $value['tb_auth_id']??0;#维易不返回
                $in_data['pay_price'] = $value['pay_price']??0;
                $in_data['pub_share_fee'] = $value['pub_share_fee'];
                $in_data['trade_id'] = $value['trade_id'];
                $in_data['tk_order_role'] = $value['tk_order_role'];
                $in_data['tk_earning_time'] = isset($value['tk_earning_time']) ? strtotime($value['tk_earning_time']):0;
                $in_data['adzone_id'] = $value['adzone_id'];
                $in_data['pub_share_rate'] = $value['pub_share_rate'];
                $in_data['refund_tag'] = $value['refund_tag'];
                $in_data['subsidy_rate'] = $value['subsidy_rate'];
                $in_data['tk_total_rate'] = $value['tk_total_rate'];
                $in_data['seller_nick'] = $value['seller_nick'];
                $in_data['pub_id'] = $value['pub_id'];
                $in_data['alimama_rate'] = $value['alimama_rate'];
                $in_data['subsidy_type'] = $value['subsidy_type'];
                $in_data['item_img'] = $value['item_img'];
                $in_data['pub_share_pre_fee'] = $value['pub_share_pre_fee'];
                $in_data['alipay_total_price'] = $value['alipay_total_price'];
                $in_data['site_name'] = $value['site_name'];
                $in_data['subsidy_fee'] = $value['subsidy_fee'];
                $in_data['alimama_share_fee'] = $value['alimama_share_fee'];
                $in_data['order_type'] = $value['order_type'];
                $in_data['tk_create_time'] = strtotime($value['tk_create_time']);
                $in_data['flow_source'] = $value['flow_source'];
                $in_data['terminal_type'] = $value['terminal_type'];
                $in_data['adzone_name'] = $value['adzone_name'];
                $in_data['total_commission_rate'] = $value['total_commission_rate'];
                $in_data['item_link'] = $value['item_link'];
                $in_data['site_id'] = $value['site_id'];
                $in_data['seller_shop_title'] = $value['seller_shop_title'];
                $in_data['income_rate'] = $value['income_rate'];
                $in_data['total_commission_fee'] = $value['total_commission_fee'];
                $in_data['special_id'] = $value['special_id']??0;
                $in_data['relation_id'] = $value['relation_id']??0;
                $in_data['tk_deposit_time'] = ($value['tk_deposit_time'] != '--') ? strtotime($value['tk_deposit_time']) : $value['tk_deposit_time'];
                $in_data['deposit_price'] = $value['deposit_price'];
                $in_data['tk_commission_pre_fee_for_media_platform'] = $value['tk_commission_pre_fee_for_media_platform'];
                $in_data['tk_commission_fee_for_media_platform'] = $value['tk_commission_fee_for_media_platform'];
                $in_data['tk_commission_rate_for_media_platform'] = $value['tk_commission_rate_for_media_platform'];
                $in_data['alsc_id'] = $value['alsc_id']??0;
                $in_data['alsc_pid'] = $value['alsc_pid']??0;
                $in_data['service_fee_dto_list'] = isset($value['service_fee_dto_list'])?json_encode($value['service_fee_dto_list']):'';
                $in_data['lx_rid'] = $value['lx_rid']??0;
                $in_data['is_lx'] = $value['is_lx']??0;

                Db::table("tb_order_list")->insertOrIgnore($in_data);
            }
        }
        #有下一页
        $i = 1;
        while ($requestRes['data']['has_next'] == 1){
            $param['position_index'] = $requestRes['data']['position_index'];
            $param['page_no'] = ++$i;
            $request = Http::get($this->wyOrderUrl,$param);
            if ($request->getStatusCode() != 200){
                Log::info("[维易淘宝客http]第".$i."页请求失败");die;
            }
            $requestRes = json_decode($request->getBody()->getContents(),true);
            if (isset($requestRes['error']) && $requestRes['error'] != 0){
                Log::info("[维易淘宝客-淘宝数据拉取]拉取第".$i."页订单失败,报错信息:".json_encode($requestRes['msg']));die;
            }
            $reList = $requestRes['data']['results']['publisher_order_dto']??[];
            foreach($reList as $key => $value){
                if (in_array($value['tk_status'],$order_status)){
                    $in_data['behavior'] = 2001;#
                    #$in_data['pid'] = $v->pid;#pid
                    $in_data['good_id'] = $value['item_id'];#商品id
                    $in_data['click_time'] = strtotime($value['click_time']);#点击时间
                    $in_data['order_create_time'] = strtotime($value['tk_create_time']);#创建时间
                    $in_data['order_pay_time'] = strtotime($value['tb_paid_time']);#付款时间
                    $in_data['order_pay_click_time'] = strtotime($value['tk_paid_time']);#付款时间
                    $in_data['item_name'] = $value['item_title'];#商品名称
                    $in_data['item_price'] = $value['item_price'];#商品单价
                    $in_data['payment_amount'] = $value['alipay_total_price'];#商品付款金额
                    $in_data['quantity_of_item'] = $value['item_num'];#商品数量
                    $in_data['category'] = $value['item_category_name'];#类目名称
                    $in_data['tk_status'] = $value['tk_status'];#订单状态
                    $in_data['order_status'] = '已付款';#订单状态
                    $in_data['order_id'] = $value['trade_parent_id'];#订单id  字段唯一
                    $in_data['c_status'] = 0;#该订单是否绑定click_id，0未，1已绑定
                    $in_data['status'] = 0;#0未使用 1已使用
                    $in_data['created_at'] = date("Y-m-d H:i:s",time());
                    $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                    $in_data['tb_auth_id'] = $value['tb_auth_id']??0;#维易不返回
                    $in_data['pay_price'] = $value['pay_price']??0;
                    $in_data['pub_share_fee'] = $value['pub_share_fee'];
                    $in_data['trade_id'] = $value['trade_id'];
                    $in_data['tk_order_role'] = $value['tk_order_role'];
                    $in_data['tk_earning_time'] = isset($value['tk_earning_time']) ? strtotime($value['tk_earning_time']):0;
                    $in_data['adzone_id'] = $value['adzone_id'];
                    $in_data['pub_share_rate'] = $value['pub_share_rate'];
                    $in_data['refund_tag'] = $value['refund_tag'];
                    $in_data['subsidy_rate'] = $value['subsidy_rate'];
                    $in_data['tk_total_rate'] = $value['tk_total_rate'];
                    $in_data['seller_nick'] = $value['seller_nick'];
                    $in_data['pub_id'] = $value['pub_id'];
                    $in_data['alimama_rate'] = $value['alimama_rate'];
                    $in_data['subsidy_type'] = $value['subsidy_type'];
                    $in_data['item_img'] = $value['item_img'];
                    $in_data['pub_share_pre_fee'] = $value['pub_share_pre_fee'];
                    $in_data['alipay_total_price'] = $value['alipay_total_price'];
                    $in_data['site_name'] = $value['site_name'];
                    $in_data['subsidy_fee'] = $value['subsidy_fee'];
                    $in_data['alimama_share_fee'] = $value['alimama_share_fee'];
                    $in_data['order_type'] = $value['order_type'];
                    $in_data['tk_create_time'] = strtotime($value['tk_create_time']);
                    $in_data['flow_source'] = $value['flow_source'];
                    $in_data['terminal_type'] = $value['terminal_type'];
                    $in_data['adzone_name'] = $value['adzone_name'];
                    $in_data['total_commission_rate'] = $value['total_commission_rate'];
                    $in_data['item_link'] = $value['item_link'];
                    $in_data['site_id'] = $value['site_id'];
                    $in_data['seller_shop_title'] = $value['seller_shop_title'];
                    $in_data['income_rate'] = $value['income_rate'];
                    $in_data['total_commission_fee'] = $value['total_commission_fee'];
                    $in_data['special_id'] = $value['special_id']??0;
                    $in_data['relation_id'] = $value['relation_id']??0;
                    $in_data['tk_deposit_time'] = ($value['tk_deposit_time'] != '--') ? strtotime($value['tk_deposit_time']) : $value['tk_deposit_time'];
                    $in_data['deposit_price'] = $value['deposit_price'];
                    $in_data['tk_commission_pre_fee_for_media_platform'] = $value['tk_commission_pre_fee_for_media_platform'];
                    $in_data['tk_commission_fee_for_media_platform'] = $value['tk_commission_fee_for_media_platform'];
                    $in_data['tk_commission_rate_for_media_platform'] = $value['tk_commission_rate_for_media_platform'];
                    $in_data['alsc_id'] = $value['alsc_id']??0;
                    $in_data['alsc_pid'] = $value['alsc_pid']??0;
                    $in_data['service_fee_dto_list'] = isset($value['service_fee_dto_list'])?json_encode($value['service_fee_dto_list']):'';
                    $in_data['lx_rid'] = $value['lx_rid']??0;
                    $in_data['is_lx'] = $value['is_lx']??0;

                    Db::table("tb_order_list")->insertOrIgnore($in_data);
                }
            }
        }
    }

    /**
     * 淘宝通过商品进行转链 未用
     */
    public function tbGoodTurnUrl(Request $request){
        $requestData = $request->only('pid','good_id');
        $data = [
            'pid'     => 'required',
            'good_id' => 'required',
        ];
        $validate = Validator::make($requestData,$data);
        if ($validate->fails()) {
            return ajax_return_error((string)Utils::getError($validate->errors()->all(),0,''));
        }
        #调取订单侠高佣接口
        $param['apikey'] = $this->apikey;
        $param['id'] = $requestData['good_id'];
        $param['pid'] = $requestData['pid'];
        $param['shorturl'] = true;
        $request = Http::get($this->tbTurnUrl,$param);
        if ($request->getStatusCode() != 200){
            $message = "[http]http请求失败";
            Log::info($message);die;
        }
        $requestRes = json_decode($request->getBody()->getContents(),true);
        if (isset($requestRes['code']) && $requestRes['code'] != 200){
            $message = "[订单侠]时间:".date("Y-m-d H:i:s",time()).",订单侠高佣转链接口失败";
            Log::info($message);die;
        }
        #进行重定向
        return redirect($requestRes['data']['item_url']);
    }
    /**
     * 重新生成淘宝上报缓存 -未用
     */
    public function setTbToClickRedis(){
        $tbKey = 'order_to_wb';
        Redis::del($tbKey);
        $data = Db::table("tb_order_list")->where("status",0)->where("c_status",1)->get();
        foreach ($data as $key => $value){
            Redis::rpush($tbKey,json_encode($value));
        }
        echo "缓存生成成功";
    }

    /**
     * 拉取指定时间订单
     */
    public function manualOrderList(Request $request){
        $start_time = $request->get("start_time")??0;
        $end_time = $request->get("end_time")??0;

        $param['apikey'] = $this->apikey;
        $param['start_time'] = $start_time;
        $param['end_time'] = $end_time;
        $param['page_size'] = 100;#页大小
        $param['page_no'] = 1;#第几页
        if (!$start_time || !$end_time){
            echo "输入开始时间/结束时间";die;
        }

        #查询所有pid
        $pidList = Db::table("tb_pid")->where("status",0)->get();

        $request = Http::post($this->tbUrl,$param);

        if ($request->getStatusCode() != 200){
            #订单请求失败
            $message = "[订单侠-http]手动请求，请求失败";
            Log::info($message);die;
        }

        $requestRes = json_decode($request->getBody()->getContents(), true);

        if (isset($requestRes['code']) && $requestRes['code'] != 200){
            $message = "[订单侠-淘宝数据拉取]手动请求,时间:".date("Y-m-d H:i:s",time()).',第1页,数据拉取失败,订单侠返回数据:'.$requestRes['msg'];
            Log::info($message);die;
        }
#print_r($requestRes);die;
        $order_status = [12,14];#支付完订单  3：订单结算，12：订单付款， 13：订单失效，14：订单成功
        #判断是否有下一页
        $total_num = $requestRes['total_results'];#总条数
        $total_page = ceil($total_num/$param['page_size']);

        #循环处理订单
        foreach ($requestRes['data'] as $key => $value){
            if (in_array($value['tk_status'],$order_status)){

                $in_data['behavior'] = 2001;#
                #$in_data['pid'] = $v->pid;#pid
                $in_data['good_id'] = $value['item_id'];#商品id
                $in_data['click_time'] = strtotime($value['click_time']);#点击时间
                $in_data['order_create_time'] = strtotime($value['tk_create_time']);#创建时间
                $in_data['order_pay_time'] = strtotime($value['tb_paid_time']);#付款时间
                $in_data['order_pay_click_time'] = strtotime($value['tk_paid_time']);#付款时间
                $in_data['item_name'] = $value['item_title'];#商品名称
                $in_data['item_price'] = $value['item_price'];#商品单价
                $in_data['payment_amount'] = $value['alipay_total_price'];#商品付款金额
                $in_data['quantity_of_item'] = $value['item_num'];#商品数量
                $in_data['category'] = $value['item_category_name'];#类目名称
                $in_data['tk_status'] = $value['tk_status'];#订单状态
                $in_data['order_status'] = '已付款';#订单状态
                $in_data['order_id'] = $value['trade_parent_id'];#订单id  字段唯一
                $in_data['c_status'] = 0;#该订单是否绑定click_id，0未，1已绑定
                $in_data['status'] = 0;#0未使用 1已使用
                $in_data['created_at'] = date("Y-m-d H:i:s",time());
                $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                $in_data['tb_auth_id'] = $value['tb_auth_id'];
                $in_data['pay_price'] = $value['pay_price'];
                $in_data['pub_share_fee'] = $value['pub_share_fee'];
                $in_data['trade_id'] = $value['trade_id'];
                $in_data['tk_order_role'] = $value['tk_order_role'];
                $in_data['tk_earning_time'] = strtotime($value['tk_earning_time']);
                $in_data['adzone_id'] = $value['adzone_id'];
                $in_data['pub_share_rate'] = $value['pub_share_rate'];
                $in_data['refund_tag'] = $value['refund_tag'];
                $in_data['subsidy_rate'] = $value['subsidy_rate'];
                $in_data['tk_total_rate'] = $value['tk_total_rate'];
                $in_data['seller_nick'] = $value['seller_nick'];
                $in_data['pub_id'] = $value['pub_id'];
                $in_data['alimama_rate'] = $value['alimama_rate'];
                $in_data['subsidy_type'] = $value['subsidy_type'];
                $in_data['item_img'] = $value['item_img'];
                $in_data['pub_share_pre_fee'] = $value['pub_share_pre_fee'];
                $in_data['alipay_total_price'] = $value['alipay_total_price'];
                $in_data['site_name'] = $value['site_name'];
                $in_data['subsidy_fee'] = $value['subsidy_fee'];
                $in_data['alimama_share_fee'] = $value['alimama_share_fee'];
                $in_data['order_type'] = $value['order_type'];
                $in_data['tk_create_time'] = strtotime($value['tk_create_time']);
                $in_data['flow_source'] = $value['flow_source'];
                $in_data['terminal_type'] = $value['terminal_type'];
                $in_data['adzone_name'] = $value['adzone_name'];
                $in_data['total_commission_rate'] = $value['total_commission_rate'];
                $in_data['item_link'] = $value['item_link'];
                $in_data['site_id'] = $value['site_id'];
                $in_data['seller_shop_title'] = $value['seller_shop_title'];
                $in_data['income_rate'] = $value['income_rate'];
                $in_data['total_commission_fee'] = $value['total_commission_fee'];
                $in_data['special_id'] = $value['special_id'];
                $in_data['relation_id'] = $value['relation_id'];
                $in_data['tk_deposit_time'] = ($value['tk_deposit_time'] != '--') ? strtotime($value['tk_deposit_time']) : $value['tk_deposit_time'];
                $in_data['deposit_price'] = $value['deposit_price'];
                $in_data['tk_commission_pre_fee_for_media_platform'] = $value['tk_commission_pre_fee_for_media_platform'];
                $in_data['tk_commission_fee_for_media_platform'] = $value['tk_commission_fee_for_media_platform'];
                $in_data['tk_commission_rate_for_media_platform'] = $value['tk_commission_rate_for_media_platform'];
                $in_data['alsc_id'] = $value['alsc_id'];
                $in_data['alsc_pid'] = $value['alsc_pid'];
                $in_data['service_fee_dto_list'] = isset($value['service_fee_dto_list'])?json_encode($value['service_fee_dto_list']):'';
                $in_data['lx_rid'] = $value['lx_rid'];
                $in_data['is_lx'] = $value['is_lx'];

                $in_data['updated_at'] = date("Y-m-d H:i:s",time());



                Db::table("tb_order_list")->insertOrIgnore($in_data);
            }
        }
        #如果有下一页
        if ($total_page > 1){
            for ($i = 2;$i <= $total_page;$i++){

                #请求接口
                $param['page_no'] = $i;
                $request = Http::post($this->tbUrl,$param);

                if ($request->getStatusCode() != 200){
                    #订单请求失败
                    $message = "[订单侠-http]手动请求,第".$i."页请求失败";
                    Log::info($message);die;
                }

                $requestRes = json_decode($request->getBody()->getContents(), true);
                if (isset($requestRes['code']) && $requestRes['code'] != 200){
                    $message = "[订单侠-淘宝数据拉取]手动请求,时间:".date("Y-m-d H:i:s",time()).',第'.$i.'页,数据拉取失败,订单侠返回数据:'.$requestRes['msg'];
                    Log::info($message);die;
                }
                foreach ($requestRes['data'] as $key => $value){
                    if (in_array($value['tk_status'],$order_status)) {
                        $in_data['behavior'] = 2001;#
                        #$in_data['pid'] = $v->pid;#pid
                        $in_data['good_id'] = $value['item_id'];#商品id
                        $in_data['click_time'] = strtotime($value['click_time']);#点击时间
                        $in_data['order_create_time'] = strtotime($value['tk_create_time']);#创建时间
                        $in_data['order_pay_time'] = strtotime($value['tb_paid_time']);#付款时间
                        $in_data['order_pay_click_time'] = strtotime($value['tk_paid_time']);#付款时间
                        $in_data['item_name'] = $value['item_title'];#商品名称
                        $in_data['item_price'] = $value['item_price'];#商品单价
                        $in_data['payment_amount'] = $value['alipay_total_price'];#商品付款金额
                        $in_data['quantity_of_item'] = $value['item_num'];#商品数量
                        $in_data['category'] = $value['item_category_name'];#类目名称
                        $in_data['tk_status'] = $value['tk_status'];#订单状态
                        $in_data['order_status'] = '已付款';#订单状态
                        $in_data['order_id'] = $value['trade_parent_id'];#订单id  字段唯一
                        $in_data['c_status'] = 0;#该订单是否绑定click_id，0未，1已绑定
                        $in_data['status'] = 0;#0未使用 1已使用
                        $in_data['created_at'] = date("Y-m-d H:i:s",time());
                        $in_data['updated_at'] = date("Y-m-d H:i:s",time());

                        $in_data['tb_auth_id'] = $value['tb_auth_id'];
                        $in_data['pay_price'] = $value['pay_price'];
                        $in_data['pub_share_fee'] = $value['pub_share_fee'];
                        $in_data['trade_id'] = $value['trade_id'];
                        $in_data['tk_order_role'] = $value['tk_order_role'];
                        $in_data['tk_earning_time'] = strtotime($value['tk_earning_time']);
                        $in_data['adzone_id'] = $value['adzone_id'];
                        $in_data['pub_share_rate'] = $value['pub_share_rate'];
                        $in_data['refund_tag'] = $value['refund_tag'];
                        $in_data['subsidy_rate'] = $value['subsidy_rate'];
                        $in_data['tk_total_rate'] = $value['tk_total_rate'];
                        $in_data['seller_nick'] = $value['seller_nick'];
                        $in_data['pub_id'] = $value['pub_id'];
                        $in_data['alimama_rate'] = $value['alimama_rate'];
                        $in_data['subsidy_type'] = $value['subsidy_type'];
                        $in_data['item_img'] = $value['item_img'];
                        $in_data['pub_share_pre_fee'] = $value['pub_share_pre_fee'];
                        $in_data['alipay_total_price'] = $value['alipay_total_price'];
                        $in_data['site_name'] = $value['site_name'];
                        $in_data['subsidy_fee'] = $value['subsidy_fee'];
                        $in_data['alimama_share_fee'] = $value['alimama_share_fee'];
                        $in_data['order_type'] = $value['order_type'];
                        $in_data['tk_create_time'] = strtotime($value['tk_create_time']);
                        $in_data['flow_source'] = $value['flow_source'];
                        $in_data['terminal_type'] = $value['terminal_type'];
                        $in_data['adzone_name'] = $value['adzone_name'];
                        $in_data['total_commission_rate'] = $value['total_commission_rate'];
                        $in_data['item_link'] = $value['item_link'];
                        $in_data['site_id'] = $value['site_id'];
                        $in_data['seller_shop_title'] = $value['seller_shop_title'];
                        $in_data['income_rate'] = $value['income_rate'];
                        $in_data['total_commission_fee'] = $value['total_commission_fee'];
                        $in_data['special_id'] = $value['special_id'];
                        $in_data['relation_id'] = $value['relation_id'];
                        $in_data['tk_deposit_time'] = ($value['tk_deposit_time'] != '--') ? strtotime($value['tk_deposit_time']) : $value['tk_deposit_time'];
                        $in_data['deposit_price'] = $value['deposit_price'];
                        $in_data['tk_commission_pre_fee_for_media_platform'] = $value['tk_commission_pre_fee_for_media_platform'];
                        $in_data['tk_commission_fee_for_media_platform'] = $value['tk_commission_fee_for_media_platform'];
                        $in_data['tk_commission_rate_for_media_platform'] = $value['tk_commission_rate_for_media_platform'];
                        $in_data['alsc_id'] = $value['alsc_id'];
                        $in_data['alsc_pid'] = $value['alsc_pid'];
                        $in_data['service_fee_dto_list'] = isset($value['service_fee_dto_list'])?json_encode($value['service_fee_dto_list']):'';
                        $in_data['lx_rid'] = $value['lx_rid'];
                        $in_data['is_lx'] = $value['is_lx'];

                        Db::table("tb_order_list")->insertOrIgnore($in_data);
                    }
                }

            }
        }

    }

##==============================腾讯-未用=====================================

    public function tencentCallBack(Request $request){
        $data = $request->all();
        Log::info(json_encode($data));
    }
    public function tencentApi(){
        $url = "http://tracking.e.qq.com/conv?cb=e7OFqY3ec6yv_eOILJrD-PvZP16MhkPjNha3huDZxqI=&conv_id=6889844";
        $actions['actions'] = [
            'action_time' => 1658281653,
            'action_type' => 'COMPLETE_ORDER',
            'trace' => [
                'click_id' => 'wrpnoyqbaaanuclg4roq',
            ],
            #'link' => 'natappfree.cc',
            #'action_param' => '',
        ];
        $data = json_encode($actions);
#print_r($data);die;
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 60);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            "Content-Type:application/json"
        ));
        $response = curl_exec($curl);
        if (curl_error($curl)) {
            $error_msg = curl_error($curl);
            $error_no = curl_errno($curl);
            curl_close($curl);
            print_r($error_msg);die;
            throw new \Exception($error_msg, $error_no);
        }
        curl_close($curl);
        print_r($response);die;

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'cache-control: no-cache'
        ]);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 60);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($actions));
        $response = curl_exec($curl);
        if (curl_error($curl)) {
            $error_msg = curl_error($curl);
            $error_no = curl_errno($curl);
            curl_close($curl);
            print_r($error_msg);die;
            throw new \Exception($error_msg, $error_no);
        }
        curl_close($curl);
        print_r($response);die;
    }

//=============================定时任务==============================

    /**
     * 订单侠授权用户拉取 2分钟/次
     */
    public function dingdanxiaOauthInfo(){
        $param['apikey'] = $this->apikey;

        $request = Http::post($this->getInfoUrl,$param);

        if ($request->getStatusCode() != 200){
            #订单请求失败
            $message = "[订单侠-http]请求失败,订单侠授权";
            Log::info($message);die;
        }

        $requestRes = json_decode($request->getBody()->getContents(), true);
        if ($requestRes['code'] == 200){
            $tb_auth_list = $requestRes['data']['tb_auth_list'];

            foreach ($tb_auth_list as $key => $value){
                $param['taobao_user_id'] = $value['tb_auth_id'];
                $param['type'] = 1;

                $request = Http::post($this->getTokenInfoUrl,$param);
                if ($request->getStatusCode() != 200){
                    #订单请求失败
                    $message = "[订单侠-http]请求失败,订单侠获取用户授权";
                    Log::info($message);die;
                }
                $requestRes = json_decode($request->getBody()->getContents(), true);
                if ($requestRes['code'] == 200){
                    $info = AuthIdsModel::where("auth_id",$value['tb_auth_id'])->first();
                    if ($info){
                        if ($info['token_time'] != $requestRes['data']['expires_in']){
                            $up_data['token_time'] = $requestRes['data']['expires_in'];
                            AuthIdsModel::where("auth_id",$value['tb_auth_id'])->update($up_data);
                        }
                    }else{
                        $up_data['auth_id'] = $value['tb_auth_id'];
                        $up_data['token_time'] = $requestRes['data']['expires_in'];
                        $up_data['auth_name'] = $requestRes['data']['taobao_user_nick'];
                        AuthIdsModel::create($up_data);
                    }
                }
            }
        }

    }
    /**
     * 24h/次
     * 定时任务发送邮件/短信
     */
    public function tokenSet(){
        $authList = AuthIdsModel::where("status",0)->where("is_update","<",2)->get();
        $sendData = [];
        foreach ($authList as $key => $value){
            if ($value['token_time']-86400*4 < time()){
                AuthIdsModel::where("id",$value['id'])->increment('is_update');
                $sendData[] = $value;
            }
        }
        if (empty($sendData)){
            echo "不做处理";die;
        }
        $email = ['jialingfei@palm-ad.cn','niujunwu@palm-ad.cn','jiangya@palm-ad.cn','gaoxiaomei@palm-ad.cn'];
        foreach ($email as $key => $value){
            $data = [
                'toUser' => $value,
                'authList' => $sendData,
            ];
            Mail::send(new TokenMail($data));
        }

    }


//=============================测试方法-勿用================================
    /**
     * 测试微博广告主
     */
    public function wbAccount(){
        $data = WbAppsModel::where("account_name",'')->get();
        foreach ($data as $key => $value){
            $url = "https://api.biz.weibo.com/v3/account";
            $accessToken = WbAppsModel::getToken($value['id']);
            $param['headers'] = [
                'Authorization' => 'Bearer '.$accessToken,
                'Accept'        => 'application/json,application/text+gw2.0'
            ];
            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                echo 'error1';die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            if (!isset($requestRes['code'])){
                $up_data['app_number'] = $requestRes['customer_id'];
                $up_data['account_name'] = $requestRes['name'];
                WbAppsModel::where("id",$value['id'])->update($up_data);
            }
        }
    }

    /**
     * 获取账户消耗
     */
    public function wbInsights(){
        $url = "https://api.biz.weibo.com/v3/insights/effect";
        $accessToken = WbAppsModel::getToken(19);

        $param['headers'] = [
            'Authorization' => 'Bearer '.$accessToken,
            'Accept'        => 'application/json,application/text+gw2.0'
        ];
        $param['query'] = [
            'data' => json_encode([
                'time_interval' => ["2022-01-02","2022-09-06"],
                'granularity' => ['date'],
                'page' => 1,
                'rows' => 2,
                'field' => ["pv","ecpm"],
                'order_by' => ['date'],
                'order_mode' => 'desc'
            ]),
        ];
        print_r($param);
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            echo 'error1';die;
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        print_r($requestRes);die;
    }

    public function wbAccessToken(){
        $url = config('param.wb.pre_api_url') . '/oauth/token';
        $param['query'] = [
            'client_id'     => 20220801035829100,
            'grant_type'    => 'refresh_token',
            'refresh_token' => 'r65a8632ab0273bc5a9ab1877717420a'
        ];
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【微博-token刷新】-- 接口请求失败！'. json_encode($param));
            return null;
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['access_token'])){
            Log::error('【微博-token刷新】-- 接口请求返回错误！'. json_encode($param));
            return null;
        }
        return $requestRes['access_token'];
        print_r($requestRes);die;
    }
}
