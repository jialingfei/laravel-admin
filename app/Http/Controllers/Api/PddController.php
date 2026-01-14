<?php
namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\ClickIdsKsModel;
use App\Models\ClickIdsTtModel;
use App\Models\JdOrderListModel;
use App\Models\JdWbClickIdsModel;
use App\Models\PageLinkModel;
use App\Models\PddCateModel;
use App\Models\PddOrderListModel;
use App\Models\PddPageLinkModel;
use App\Models\PddTokenModel;
use App\Models\PddWbClickIdsModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * 拼多多接口
 */
class PddController extends Controller
{


    //***************************************正式接口**********************************//
    /**
     * 拼多多落地页
     */
    public function pddUndertake(Request $request){
        $page = $request->get('page');
        $tt_click_id = $request->get("clickid")??'';
        $ks_click_id = $request->get("ks_click_id")??'';
        $click_ids = [
            'tt_click_id' => $tt_click_id,
            'ks_click_id' => $ks_click_id
        ];
        $redis_key = "zswx_pdd_page_link:".$page;
        $data = Redis::get($redis_key);
        if (!$data){
            $data = PddPageLinkModel::where("key",$page)->first();
        }else{
            $data = json_decode($data,true);
        }

        return view("undertake_new.pdd_undertake")->with('info',$data)->with("click_ids",$click_ids);
    }

    /**
     * 获取拼多多订单
     */
    public function getPddOrderList(){
        $time = time();
        $url = config("param.pinduoduo.pdd_query_order_list_url");
        $param['apikey'] = config('param.taobao.apikey');
        $param['start_update_time'] = $time-60*10;
        $param['end_update_time'] = $time;
        #$param['start_update_time'] = strtotime("2023-10-25 00:00:00");
        #$param['end_update_time'] = strtotime("2023-10-25 23:59:59");

        $page = 1;
        $page_size =50;
        do{
            $param['page'] = $page;
            $param['page_size'] = $page_size;
            $request_1 = Http::post($url,$param);
            if ($request_1->getStatusCode() != 200){
                #转链请求失败
                $message = "[拼多多-http-1]订单侠-获取订单接口-失败";
                Log::info($message);
            }

            $requestRes = json_decode($request_1->getBody()->getContents(),true);
            #print_r($requestRes);die;
            if (isset($requestRes['code']) && $requestRes['code'] == 200){
                #总页数
                $total_page = ceil($requestRes['total_results']/$page_size);
                if ($page<$total_page){
                    $page++;
                }else{
                    $page = 0;
                }
                $orderState = [0]; #订单状态： -1 未支付; 0-已支付；1-已成团；2-确认收货；3-审核成功；4-审核失败（不可提现）；5-已经结算；8-非多多进宝商品（无佣金订单）
                foreach($requestRes['data'] as $key => $value){

                    #查询订单详情
                    #$param_detail['apikey'] = config('param.taobao.apikey');;
                    #$param_detail['order_sn'] = $value['order_sn'];
                    #$url_detail = "http://api.tbk.dingdanxia.com/pdd/order_detail";
                    #$request_detail = Http::post($url_detail,$param_detail);
                    #$requestRes_detail = json_decode($request_detail->getBody()->getContents(),true);
                    #print_r($requestRes_detail);die;

                    #if (in_array($value['order_status'],$orderState)){

                    $in_data['custom_parameters'] = $value['custom_parameters']??''; #自定义参数 {"web_custom":123123,"source":"1","uid":1}#web自定义唯一参数 #1微博 2阿里汇川 3头条 4快手
                    #解析自定义参数
                    if ($value['custom_parameters']){
                        $custom_parameters = json_decode($value['custom_parameters'],true);
                        if (isset($custom_parameters['web_custom'])){
                            $in_data['web_custom'] = $custom_parameters['web_custom'];
                        }
                        if (isset($custom_parameters['source'])){
                            $in_data['platform'] = $custom_parameters['source'];
                        }
                        if (isset($custom_parameters['source']) && isset($custom_parameters['web_custom'])){
                            if ($custom_parameters['source'] == 3){#头条
                                $click_ids = ClickIdsTtModel::where("web_custom",$custom_parameters['web_custom'])->first();
                            }
                            if ($custom_parameters['source'] == 4){#快手
                                $click_ids = ClickIdsKsModel::where("web_custom",$custom_parameters['web_custom'])->first();
                            }
                        }

                        $in_data['platform'] = $custom_parameters['source']??0;
                        $in_data['web_custom'] = $custom_parameters['web_custom']??'';
                        $in_data['click_ids'] = $click_ids['id']??0;
                        $in_data['click_id'] = $click_ids['click_id']??'';
                        $in_data['match'] = isset($click_ids['id'])?1:0;
                        $in_data['c_status'] = isset($click_ids['id'])?1:0;
                    }

                    $in_data['goods_id'] = $value['goods_id']??'';
                    $in_data['goods_sign'] = $value['goods_sign']??'';
                    $in_data['goods_name'] = $value['goods_name']??'';
                    $in_data['cat_name'] = $value['cat_name']??'';
                    $in_data['goods_price'] = $value['goods_price']/100;
                    $in_data['goods_quantity'] = $value['goods_quantity']??0;
                    $in_data['goods_thumbnail_url'] = $value['goods_thumbnail_url']??'';
                    $in_data['order_amount'] = $value['order_amount']/100;
                    $in_data['order_create_time'] = $value['order_create_time']??0;
                    $in_data['order_group_success_time'] = $value['order_group_success_time']?$value['order_group_success_time']:0;
                    $in_data['order_modify_at'] = time();
                    $in_data['order_pay_time'] = $value['order_pay_time']?$value['order_pay_time']:0;
                    $in_data['order_receive_time'] = $value['order_receive_time']?$value['order_receive_time']:0;
                    $in_data['order_sn'] = $value['order_sn']??'';
                    $in_data['pdd_order_status'] = $value['order_status']??0;
                    $in_data['order_status_desc'] = $value['order_status_desc']??'';
                    $in_data['order_verify_time'] = $value['order_verify_time']?$value['order_verify_time']:0;
                    $in_data['pid'] = $value['p_id']??'';
                    $in_data['promotion_amount'] = $value['promotion_amount']/100;
                    $in_data['promotion_rate'] = $value['promotion_rate']??0;
                    $in_data['cpa_new'] = $value['cpa_new']??0;
                    $in_data['fail_reason'] = $value['fail_reason']??'';
                    $in_data['order_id'] = $value['order_id']??'';
                    $in_data['order_settle_time'] = $value['order_settle_time']?$value['order_settle_time']:0;
                    $in_data['type'] = $value['type']??0;
                    $in_data['mall_id'] = $value['mall_id']??0;
                    $in_data['mall_name'] = $value['mall_name']??'';
                    $in_data['price_compare_status'] = $value['price_compare_status']??0;
                    $in_data['duo_id'] = $value['duo_id']??'';
                    $in_data['group_id'] = $value['group_id']??'';
                    $in_data['is_direct'] = $value['is_direct']??0;
                    $in_data['zs_duo_id'] = $value['zs_duo_id']??'';
                    $in_data['cat_ids'] = '';#json_encode($value['cat_ids']);
                    #if (in_array($value['order_status'],$orderState)){
                    #    $in_data['order_status'] = '已付款';
                    #

                    $info = PddOrderListModel::where("order_sn",$value['order_sn'])->first();
                    if ($info){
                        PddOrderListModel::where("order_sn",$value['order_sn'])->update($in_data);
                    }else{
                        PddOrderListModel::create($in_data);
                    }
                    unset($in_data);
                    #}
                }
            }else{
                $page = 0;
            }

        }while($page != 0);
        echo "pdd-pull_ok";die;
    }


    //***************************************测试接口**********************************//

    /**
     * 拼多多-微博匹配click_id
     */
    public function PddOrderToWbClick(){
        //查询拼多多订单
        $time = strtotime("-1 month");
        $data = Db::table("pdd_order_list")->where("order_modify_at",">",$time)->where("goods_price","<>",0)->where("c_status",0)->where("pdd_order_type","<",2)->groupBy(["order_sn"])->get([
            '*',
            DB::raw("sum(order_amount) as order_amount"),
            DB::raw("sum(goods_quantity) as goods_quantity"),
        ]);

        $str = '';
        $accurateData = [];#精准匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = 'mark_id_wb_to_pdd_' . $value['pid'] . '_' . $value['custom_parameters'];#拼接参数格式 《mark_id_wb_to_pdd_ + (pid) + (custom_parameters)》
            $redisData = Redis::lPop($redisKey);#获取该缓存后自动删除当前获取数据
            #有值
            if ($redisData && $value['pid'] && $value['custom_parameters']){

                $resData = json_decode($redisData,true);

                #拼多多全部为模糊匹配
                $value['match'] = 0;

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['wb_click_id'] = $update['wb_click_id'] = $resData['id'];
                $value['wb_app_id']   = $update['wb_app_id']   = $resData['wb_app_id']??0;
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']  = $update['platform'] = 1;#1微博 2阿里汇川

                PddOrderListModel::where("order_sn",$value['order_sn'])->update($update);

                $wbData['status'] = 1;
                $wbData['pdd_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                PddWbClickIdsModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_pdd_to_wb";
                Redis::rpush($tbKey,json_encode($value));

                $accurateData[] = $value['id'];#精准匹配数据
                unset($data[$key]);

                $msg = "[拼多多订单匹配微博click]"."模糊匹配数:".count($accurateData).";模糊匹配数据:".json_encode($accurateData);
                Log::info($msg);
            }
        }

    }

    /**
     * 获取拼多多类目
     */
    public function getPddCate(){
        $url = "http://api.tbk.dingdanxia.com/pdd/cats";

        $data = PddCateModel::where("level",3)->get();
        foreach($data as $k => $v){
            $param['parent_cat_id'] = $v['cat_id'];
            $param['apikey'] = config("param.taobao.apikey");

            $request_1 = Http::post($url,$param);
            if ($request_1->getStatusCode() != 200){
                #转链请求失败
                $message = "[拼多多-http-1]订单侠-获取订单接口-失败";
                Log::info($message);
            }

            $requestRes = json_decode($request_1->getBody()->getContents(),true);
            foreach ($requestRes['data']['goods_cats_list'] as $key => $value){
                $in_data['cat_name'] = $value['cat_name'];
                $in_data['level'] = $value['level'];
                $in_data['cat_id'] = $value['cat_id'];
                $in_data['parent_cat_id'] = $value['parent_cat_id'];
                PddCateModel::create($in_data);
            }

        }
echo "ok";die;

    }

    /**
     * 拼多多转链
     */
    public function getConvert(Request $request){
        $url = "http://api.tbk.dingdanxia.com/pdd/convert";
        $param['apikey'] = config('param.taobao.apikey');
        $param['p_id'] = '36337646_261641284';
        $param['goods_sign'] = '';
        $param['custom_parameters'] = 'tiramisu_test';
        $param['pdd_auth_id'] = '';
    }

    /**
     * 拼多多商品id获取goods_sign
     */
    public function getPddGoodsSign(Request $request){
        $url  = "http://api.tbk.dingdanxia.com/pdd/goods_search";
        $param['apikey'] = config('param.taobao.apikey');
        $param['keyword'] = 414070770362;
        $param['pdd_auth_id'] = 36337646;
        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            $message = "[拼多多-http-1]订单侠-获取订单接口-失败";
            Log::info($message);
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);

        print_r($requestRes);die;
    }
    //***************************************废弃测试接口**********************************//
    /**
     * 获取拼多多订单
     */
    public function getPddOrderList1(){

        $time = time();
        $start_time = date("Y-m-d H:i:s",$time-60*10);
        $end_time = date("Y-m-d H:i:s",$time);
        $page = 1;
        do {
            $url = "https://gw-api.pinduoduo.com/api/router";
            $param['type'] = 'pdd.ddk.order.list.increment.get';
            $param['client_id'] = config('param.pinduoduo.client_id');
            $param['timestamp'] = $time;
            $param['end_update_time'] = strtotime($end_time);
            $param['start_time'] = strtotime($start_time);
            $param['page'] = $page;
            $param['page_size'] = 50;

            $sign = PddTokenModel::GetPddSign($param);
            $param['sign'] = $sign;
            $query = http_build_query($param);

            $request = Http::get($url."?".$query);
            if ($request->getStatusCode() != 200){
                #订单请求失败
                echo '[拼多多拉取订单失败]';die;
            }

            $requestRes = json_decode($request->getBody()->getContents(),true);
            if (isset($requestRes['error_response'])){
                echo "[拼多多拉取订单失败],".json_encode($requestRes);die;
            }
            $total_count = $requestRes['order_list_get_response']['total_count'];#请求到的结果数
            #需要处理 @todo 拼多多
            foreach ($requestRes['order_list_get_response']['order_list'] as $k => $v){
                #订单状态： -1 未支付; 0-已支付；1-已成团；2-确认收货；3-审核成功；4-审核失败（不可提现）；5-已经结算；8-非多多进宝商品（无佣金订单）
                if ($v['order_status'] == 0){
                    $in_data['activity_tags'] = $v['activity_tags']??'';
                    $in_data['auth_duo_id'] = $v['auth_duo_id']??'';
                    $in_data['bandan_risk_consult'] = $v['bandan_risk_consult']??0;
                    $in_data['batch_no'] = $v['batch_no']??'';
                    $in_data['cash_gift_id'] = $v['cash_gift_id']??'';
                    $in_data['cat_ids'] = $v['cat_ids']??'';
                    $in_data['cpa_new'] = $v['cpa_new']??0;
                    $in_data['custom_parameters'] = $v['custom_parameters']??'';
                    $in_data['fail_reason'] = $v['fail_reason']??'';
                    $in_data['goods_category_name'] = $v['goods_category_name']??'';
                    $in_data['goods_id'] = $v['goods_id']??'';
                    $in_data['goods_name'] = $v['goods_name']??'';
                    $in_data['goods_price'] = $v['goods_price']??0;
                    $in_data['goods_quantity'] = $v['goods_quantity']??0;
                    $in_data['goods_sign'] = $v['goods_sign']??'';
                    $in_data['goods_thumbnail_url'] = $v['goods_thumbnail_url']??'';
                    $in_data['group_id'] = $v['group_id']??'';
                    $in_data['is_direct'] = $v['is_direct']??0;
                    $in_data['mall_id'] = $v['mall_id']??'';
                    $in_data['mall_name'] = $v['mall_name']??'';
                    $in_data['no_subsidy_reason'] = $v['no_subsidy_reason']??'';
                    $in_data['order_amount'] = $v['order_amount']??0;
                    $in_data['order_create_time'] = $v['order_create_time']??0;
                    $in_data['order_group_success_time'] = $v['order_group_success_time']??0;
                    $in_data['order_id'] = $v['order_id']??0;
                    $in_data['order_modify_at'] = $v['order_modify_at']??0;
                    $in_data['order_pay_time'] = $v['order_pay_time']??0;
                    $in_data['order_receive_time'] = $v['order_receive_time']??0;
                    $in_data['order_settle_time'] = $v['order_settle_time']??0;
                    $in_data['order_sn'] = $v['order_sn']??'';
                    $in_data['order_status'] = $v['order_status']??0;
                    $in_data['order_status_desc'] = $v['order_status_desc']??'';
                    $in_data['order_verify_time'] = $v['order_verify_time']??0;
                    $in_data['p_id'] = $v['p_id']??'';
                    $in_data['platform_discount'] = $v['platform_discount']??0;
                    $in_data['price_compare_status'] = $v['price_compare_status']??0;
                    $in_data['promotion_amount'] = $v['promotion_amount']??0;
                    $in_data['promotion_rate'] = $v['promotion_rate']??0;
                    $in_data['red_packet_type'] = $v['red_packet_type']??0;
                    $in_data['sep_duo_id'] = $v['sep_duo_id']??'';
                    $in_data['sep_market_fee'] = $v['sep_market_fee']??0;
                    $in_data['sep_parameters'] = $v['sep_parameters']??'';
                    $in_data['sep_pid'] = $v['sep_pid']??'';
                    $in_data['sep_rate'] = $v['sep_rate']??0;
                    $in_data['share_amount'] = $v['share_amount']??0;
                    $in_data['share_rate'] = $v['share_rate']??0;
                    $in_data['subsidy_amount'] = $v['subsidy_amount']??0;
                    $in_data['subsidy_duo_amount_level'] = $v['subsidy_duo_amount_level']??0;
                    $in_data['subsidy_duo_amount_ten_million'] = $v['subsidy_duo_amount_ten_million']??0;
                    $in_data['subsidy_order_remark'] = $v['subsidy_order_remark']??'';
                    $in_data['subsidy_type'] = $v['subsidy_type']??0;
                    $in_data['type'] = $v['type']??0;
                    $in_data['zs_duo_id'] = $v['zs_duo_id']??'';

                    Db::table("pdd_order_list")->updateOrInsert(['order_id'=>$in_data['order_id'],'goods_id'=>$in_data['goods_id']],$in_data);
                }

            }

        }while(1);

    }

    /**
     * 获取拼多多转链
     */
    public function GetPddTransfer(Request $request){
        #接收参数
        $num = $request->get('num',0);#生成数量
        $pdd_app_id = $request->get('pdd_app_id',0);#拼多多授权表id
        $pid = $request->get('pid',0);
        $img_id = $request->get('img_id',0);
        $custom_parameters = $request->get('custom_parameters','');#自定义参数
        $name = $request->get('name','');


        $time = time();
        $userid = 1;
        $url = "https://gw-api.pinduoduo.com/api/router";
        #公共参数
        $param['type'] = 'pdd.ddk.goods.promotion.url.generate';
        $param['client_id'] = config('param.pinduoduo.client_id');
        #$param['access_token'] = 'access_token';#后续传参处理
        $param['timestamp'] = $time;
        #请求参数
        $param['custom_parameters'] = '';#自定义参数
        $param['generate_schema_url'] = true;
        $param['generate_short_url'] = true;
        $param['generate_qq_app'] = true;
        $param['generate_we_app'] = true;
        $param['goods_sign_list'] = ['adfafasdfdf'];#商品goodsSign列表
        $param['pid'] = 11111;
        $param['sign'] = PddTokenModel::GetPddSign($param);

        $requests = Http::post($url,$param);
        if ($requests->getStatusCode() != 200){
            #订单请求失败
            echo '[拼多多转链失败]';die;
        }

        $requestRes = json_decode($requests->getBody()->getContents(),true);
        if (isset($requestRes['error_response'])){
            echo "[拼多多转链失败],".json_encode($requestRes);die;
        }

        if (isset($requestRes['goods_promotion_url_generate_response']['goods_promotion_url_list'])){
            $re = $requestRes['goods_promotion_url_generate_response']['goods_promotion_url_list'];
            $in_data['mobile_short_url'] = $re['mobile_short_url']??'';
            $in_data['mobile_url'] = $re['mobile_url']??'';
            $in_data['schema_url'] = $re['schema_url']??'';
            $in_data['short_url'] = $re['short_url']??'';
            $in_data['tz_schema_url'] = $re['tz_schema_url']??'';
            $in_data['url'] = $re['url']??'';
            $in_data['weixin_code'] = $re['weixin_code']??'';
            $in_data['weixin_short_link'] = $re['weixin_short_link']??'';
            $in_data['share_image_url'] = $re['share_image_url']??'';
            $in_data['we_app_id'] = $re['we_app_info']['app_id']??'';
            $in_data['we_banner_url'] = $re['we_app_info']['banner_url']??'';
            $in_data['we_desc'] = $re['we_app_info']['desc']??'';
            $in_data['we_page_path'] = $re['we_app_info']['we_page_path']??'';
            $in_data['we_source_display_name'] = $re['we_app_info']['source_display_name']??'';
            $in_data['we_title'] = $re['we_app_info']['title']??'';
            $in_data['we_user_name'] = $re['we_app_info']['user_name']??'';
            $in_data['we_we_app_icon_url'] = $re['we_app_info']['we_app_icon_url']??'';
            $in_data['qq_app_id'] = $re['qq_app_info']['app_id']??'';
            $in_data['qq_banner_url'] = $re['qq_app_info']['banner_url']??'';
            $in_data['qq_desc'] = $re['qq_app_info']['desc']??'';
            $in_data['qq_page_path'] = $re['qq_app_info']['page_path']??'';
            $in_data['qq_qq_app_icon_url'] = $re['qq_app_info']['qq_app_icon_url']??'';
            $in_data['qq_source_display_name'] = $re['qq_app_info']['source_display_name']??'';
            $in_data['qq_title'] = $re['qq_app_info']['title']??'';
            $in_data['qq_user_name'] = $re['qq_app_info']['user_name']??'';

            $in_data['img_id'] = $img_id;
            $in_data['pdd_app_id'] = $pdd_app_id;
            $in_data['pdd_app_name'] = $pdd_app_id;#拼多多名称
            $in_data['custom_parameters'] = $custom_parameters;#自定义参数
            $in_data['userid'] = $userid;
            $in_data['name'] = $name;

            PddPageLinkModel::create($in_data);
        }
    }


    /**
     * 手动匹配订单-cid
     */
    public function ManualPddOrderToClick(Request $request){

    }
    /**
     * 获取拼多多token
     */
    static function getPddToken(Request $request){
        $pdd_id = 1;

        $info = PddTokenModel::where("id",$pdd_id)->first();
        $time_10 = time()-10;#提前十秒刷新
        if($info['expires_at'] > $time_10){
            return $info['access_token'];
        }

        $time = time();
        #刷新token
        $param['type'] = 'pdd.pop.auth.token.refresh';
        $param['data_type'] = 'JSON';
        $param['client_id'] = config('param.pinduoduo.client_id');
        $param['refresh_token'] = $info['refresh_token'];
        $param['timestamp'] = $time;
        $sign = PddTokenModel::GetPddSign($param);

        $url = sprintf("https://gw-api.pinduoduo.com/api/router?data_type=JSON&client_id=%d&type=pdd.pop.auth.token.refresh&refresh_token=%s&timestamp=%d&sign=%s",$param['client_id'],$info['refresh_token'],$time,$sign);

        $request = Http::get($url);
        if ($request->getStatusCode() != 200){
            #订单请求失败
            echo 'assess_token获取失败';die;
        }

        $requestRes = json_decode($request->getBody()->getContents(),true);
        if (isset($requestRes['error_response'])){
            echo "token获取失败".json_encode($requestRes);die;
        }
        $up_data['access_token'] = $requestRes['pop_auth_token_refresh_response']['access_token'];
        $up_data['expires_at'] = $requestRes['pop_auth_token_refresh_response']['expires_at'];
        $up_data['expires_in'] = $requestRes['pop_auth_token_refresh_response']['expires_in'];
        $up_data['owner_id'] = $where['owner_id'] = $requestRes['pop_auth_token_refresh_response']['owner_id'];
        $up_data['owner_name'] = $requestRes['pop_auth_token_refresh_response']['owner_name'];
        $up_data['r1_expires_at'] = $requestRes['pop_auth_token_refresh_response']['r1_expires_at'];
        $up_data['r1_expires_in'] = $requestRes['pop_auth_token_refresh_response']['r1_expires_in'];
        $up_data['r2_expires_at'] = $requestRes['pop_auth_token_refresh_response']['r2_expires_at'];
        $up_data['r2_expires_in'] = $requestRes['pop_auth_token_refresh_response']['r2_expires_in'];
        $up_data['refresh_token'] = $requestRes['pop_auth_token_refresh_response']['refresh_token'];
        $up_data['refresh_token_expires_at'] = $requestRes['pop_auth_token_refresh_response']['refresh_token_expires_at'];
        $up_data['refresh_token_expires_in'] = $requestRes['pop_auth_token_refresh_response']['refresh_token_expires_in'];
        $up_data['scope'] = $requestRes['pop_auth_token_refresh_response']['scope'];
        $up_data['w1_expires_at'] = $requestRes['pop_auth_token_refresh_response']['w1_expires_at'];
        $up_data['w1_expires_in'] = $requestRes['pop_auth_token_refresh_response']['w1_expires_in'];
        $up_data['w2_expires_at'] = $requestRes['pop_auth_token_refresh_response']['w2_expires_at'];
        $up_data['w2_expires_in'] = $requestRes['pop_auth_token_refresh_response']['w2_expires_in'];
        PddTokenModel::where("owner_id",$where['owner_id'])->update($up_data);
        return $up_data['access_token'];
    }





    //=======================测试接口========================//
    /**
     * 获取拼多多订单
     */
    public function getPddOrderList_test(){
        $time = time();
        $url = config("param.pinduoduo.pdd_query_order_list_url");
        $param['apikey'] = config('param.taobao.apikey');
        #$param['start_update_time'] = $time-60*10;
        #$param['end_update_time'] = $time;
        $param['start_update_time'] = strtotime("2023-04-21 00:00:00");
        $param['end_update_time'] = strtotime("2023-04-21 23:59:00");

        $page = 1;
        $page_size =100;
        do{
            $param['page'] = $page;
            $param['page_size'] = $page_size;
            $request_1 = Http::post($url,$param);
            if ($request_1->getStatusCode() != 200){
                #转链请求失败
                $message = "[拼多多-http-1]订单侠-获取订单接口-失败";
                Log::info($message);
            }

            $requestRes = json_decode($request_1->getBody()->getContents(),true);

            if (isset($requestRes['code']) && $requestRes['code'] == 200){
                #总页数
                $total_page = ceil($requestRes['total_results']/$page_size);
                if ($page<$total_page){
                    $page++;
                }else{
                    $page = 0;
                }
                $orderState = [0]; #订单状态： -1 未支付; 0-已支付；1-已成团；2-确认收货；3-审核成功；4-审核失败（不可提现）；5-已经结算；8-非多多进宝商品（无佣金订单）
                foreach($requestRes['data'] as $key => $value){
                    #if (in_array($value['order_status'],$orderState)){

                    $in_data['custom_parameters'] = $value['custom_parameters']; #自定义参数 {"web_custom":123123,"source":"1","uid":1}#web自定义唯一参数 #1微博 2阿里汇川 3头条 4快手
                    #解析自定义参数
                    if ($value['custom_parameters']){
                        $custom_parameters = json_decode($value['custom_parameters'],true);
                        if (isset($custom_parameters['web_custom'])){
                            $in_data['web_custom'] = $custom_parameters['web_custom'];
                        }
                        if (isset($custom_parameters['source'])){
                            $in_data['platform'] = $custom_parameters['source'];
                        }
                        if (isset($custom_parameters['source']) && isset($custom_parameters['web_custom'])){
                            if ($custom_parameters['source'] == 3){#头条
                                $click_ids = ClickIdsTtModel::where("web_custom",$custom_parameters['web_custom'])->first();
                            }
                            if ($custom_parameters['source'] == 4){#快手
                                $click_ids = ClickIdsKsModel::where("web_custom",$custom_parameters['web_custom'])->first();
                            }
                        }

                        $in_data['platform'] = $custom_parameters['source']??0;
                        $in_data['web_custom'] = $custom_parameters['web_custom']??'';
                        $in_data['click_ids'] = $click_ids['id']??0;
                        $in_data['click_id'] = $click_ids['click_id']??'';
                        $in_data['match'] = isset($click_ids['id'])?1:0;
                        $in_data['c_status'] = isset($click_ids['id'])?1:0;
                    }

                    $in_data['goods_id'] = $value['goods_id'];
                    $in_data['goods_sign'] = $value['goods_sign']??'';
                    $in_data['goods_name'] = $value['goods_name'];
                    $in_data['cat_name'] = $value['cat_name']??'';
                    $in_data['goods_price'] = $value['goods_price']/100;
                    $in_data['goods_quantity'] = $value['goods_quantity']??0;
                    $in_data['goods_thumbnail_url'] = $value['goods_thumbnail_url']??'';
                    $in_data['order_amount'] = $value['order_amount']/100;
                    $in_data['order_create_time'] = $value['order_create_time']??0;
                    $in_data['order_group_success_time'] = $value['order_group_success_time']?$value['order_group_success_time']:0;
                    $in_data['order_modify_at'] = $value['order_modify_at']??0;
                    $in_data['order_pay_time'] = $value['order_pay_time']?$value['order_pay_time']:0;
                    $in_data['order_receive_time'] = $value['order_receive_time']?$value['order_receive_time']:0;
                    $in_data['order_sn'] = $value['order_sn']??'';
                    $in_data['pdd_order_status'] = $value['order_status']??0;
                    $in_data['order_status_desc'] = $value['order_status_desc']??'';
                    $in_data['order_verify_time'] = $value['order_verify_time']?$value['order_verify_time']:0;
                    $in_data['pid'] = $value['p_id']??'';
                    $in_data['promotion_amount'] = $value['promotion_amount']/100;
                    $in_data['promotion_rate'] = $value['promotion_rate']??0;
                    $in_data['cpa_new'] = $value['cpa_new']??0;
                    $in_data['fail_reason'] = $value['fail_reason']??'';
                    $in_data['order_id'] = $value['order_id']??'';
                    $in_data['order_settle_time'] = $value['order_settle_time']?$value['order_settle_time']:0;
                    $in_data['type'] = $value['type']??0;
                    $in_data['mall_id'] = $value['mall_id']??0;
                    $in_data['mall_name'] = $value['mall_name']??'';
                    $in_data['price_compare_status'] = $value['price_compare_status']??0;
                    $in_data['duo_id'] = $value['duo_id']??'';
                    $in_data['group_id'] = $value['group_id']??'';
                    $in_data['is_direct'] = $value['is_direct']??0;
                    $in_data['zs_duo_id'] = $value['zs_duo_id']??'';
                    $in_data['cat_ids'] = '';#json_encode($value['cat_ids']);
                    #if (in_array($value['order_status'],$orderState)){
                    #    $in_data['order_status'] = '已付款';
                    #

                    $info = PddOrderListModel::where("order_sn",$value['order_sn'])->first();
                    if ($info){
                        PddOrderListModel::where("order_sn",$value['order_sn'])->update($in_data);
                    }else{
                        PddOrderListModel::create($in_data);
                    }
                    unset($in_data);
                    #}
                }
            }

        }while($page != 0);
        echo "pdd-pull_ok";die;
    }
}
