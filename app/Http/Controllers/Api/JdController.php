<?php
namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\JdCateModel;
use App\Models\ClickIdsKsJdModel;
use App\Models\JdOrderListModel;
use App\Models\JdPageLinkModel;
use App\Models\JdTokenModel;
use App\Models\JdUcClickIdsModel;
use App\Models\JdWbClickIdsModel;
use App\Models\PageImgModel;
use App\Models\TbOrderListModel;
use App\Models\UcClickIdsModel;
use App\Models\WbAppsModel;
use App\Models\WbClickIdsModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * 京东接口
 */
class JdController extends Controller
{

    //***************************************正式接口**********************************//
    //拉取京东订单 每分钟执行
    public function getJdOrderList(){
        $data = JdTokenModel::where("status",0)->get();

        foreach ($data as $key => $value){
            $time = time();
            $url = config("param.jd.jd_query_order_list_url");
            $param['apikey'] = config("param.taobao.apikey");
            $page = 1;
            $param['startTime'] = date("Y-m-d H:i:00",$time-60*60);
            $param['endTime'] = date("Y-m-d H:i:00",$time);
            #$param['startTime'] = '2022-12-29 15:57:30';
            #$param['endTime'] = '2022-12-29 16:57:50';
            do{
                $hasMore = false;
                $param['pageIndex'] = $page;
                $param['pageSize'] = 500;
                $param['type'] = 3;#订单时间查询类型(1：下单时间，2：完成时间，3：更新时间)
                $param['key'] = $value['key'];

                $request_1 = Http::post($url,$param);
                if ($request_1->getStatusCode() != 200){
                    #转链请求失败
                    $message = "[京东-http-1]订单侠-获取订单接口-[union_id:".$value['union_id'].",union_name:".$value['union_name']."]第".$page."页,请求失败";
                    Log::info($message);
                    break;
                }

                $requestRes = json_decode($request_1->getBody()->getContents(),true);
                #print_r($requestRes);die;
                if (isset($requestRes['code']) && $requestRes['code'] != 200){
                    $message = "[京东-http-2]订单侠-获取订单接口-[union_id:".$value['union_id'].",union_name:".$value['union_name']."]第".$page."页,请求失败,报错信息:".json_encode($requestRes);
                    Log::info($message);
                    break;
                }

                $orderStatus = [16,24];#16已付款 24已付定金 3取消
                if (isset($requestRes['data']) && $requestRes['data']){
                    foreach ($requestRes['data'] as $key => $value){
                        #if (in_array($value['validCode'],$orderStatus)){
                            $in_data['jd_id'] = $value['id'];
                            $in_data['order_id'] = $value['orderId'];
                            $in_data['parent_id'] = $value['parentId'];
                            $in_data['order_time'] = strtotime($value['orderTime']);
                            $in_data['finish_time'] = strtotime($value['finishTime']);
                            $in_data['modify_time'] = strtotime($value['modifyTime']);
                            $in_data['order_emt'] = $value['orderEmt'];
                            $in_data['plus'] = $value['plus'];
                            $in_data['union_id'] = $value['unionId'];
                            $in_data['sku_id'] = $value['skuId'];
                            $in_data['sku_name'] = $value['skuName'];
                            $in_data['sku_num'] = $value['skuNum'];
                            $in_data['sku_return_num'] = $value['skuReturnNum'];
                            $in_data['sku_frozen_num'] = $value['skuFrozenNum'];
                            $in_data['price'] = $value['price'];
                            $in_data['payment_amount'] = $value['price'] * $value['skuNum'];
                            $in_data['commission_rate'] = $value['commissionRate'];
                            $in_data['sub_side_rate'] = $value['subSideRate'];
                            $in_data['sub_sidy_rate'] = $value['subsidyRate'];
                            $in_data['final_rate'] = $value['finalRate'];
                            $in_data['estimate_cos_price'] = $value['estimateCosPrice'];
                            $in_data['estimate_fee'] = $value['estimateFee'];
                            $in_data['actual_cos_price'] = $value['actualCosPrice'];
                            $in_data['actual_fee'] = $value['actualFee'];
                            $in_data['valid_code'] = $value['validCode'];
                            $in_data['trace_type'] = $value['traceType'];
                            $in_data['position_id'] = $value['positionId'];
                            $in_data['site_id'] = $value['siteId'];
                            $in_data['union_alias'] = $value['unionAlias'];
                            $in_data['pid'] = $value['pid'];
                            $in_data['cid1'] = $value['cid1']??0;
                            $in_data['cid2'] = $value['cid2']??0;
                            $in_data['cid3'] = $value['cid3']??0;
                            //查询类目名称
                            $in_data['cid1_name'] = JdCateModel::where("cate_id",$in_data['cid1'])->value('name')??'';
                            $in_data['cid2_name'] = JdCateModel::where("cate_id",$in_data['cid2'])->value('name')??'';
                            $in_data['cid3_name'] = JdCateModel::where("cate_id",$in_data['cid3'])->value('name')??'';
                            $in_data['sub_unionId'] = $value['subUnionId'];
                            $in_data['union_tag'] = $value['unionTag'];
                            $in_data['pop_id'] = $value['popId'];
                            $in_data['ext1'] = $value['ext1'];
                            $in_data['pay_month'] = $value['payMonth'] != 0 ? strtotime($value['payMonth']) : 0;
                            $in_data['cp_act_id'] = $value['cpActId'];
                            $in_data['union_role'] = $value['unionRole'];
                            $in_data['gift_coupon_ocs_amount'] = $value['giftCouponOcsAmount'];
                            $in_data['gift_coupon_key'] = $value['giftCouponKey'];
                            $in_data['balance_ext'] = $value['balanceExt'];
                            $in_data['express_status'] = $value['expressStatus']??0;
                            $in_data['order_status'] = '已付款';
                            $in_data['created_at']  = date('Y-m-d H:i:s');
                            Db::table("jd_order_list")->updateOrInsert(['order_id'=>$in_data['order_id'],'sku_id'=>$in_data['sku_id']],$in_data);
                        #}
                    }

                    #是否有下一页
                    if (isset($requestRes['hasMore']) && $requestRes['hasMore']){
                        $page++;
                        $hasMore = true;
                    }
                }
            }while($hasMore);

        }
    }

    /**
     * 京东订单匹配微博mark_id
     */
    public function JdOrderToClick(){
        //查询京东订单
        $time = strtotime("-1 month");
        $data = Db::table("jd_order_list")->where("modify_time",">",$time)->where("price","<>",0)->where("c_status",0)->where("jd_order_type","<",2)->groupBy(["order_id"])->orderBy("id",'desc')->get([
            '*',
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(sku_num) as item_sku_num"),
        ]);

        $str = '';
        $accurateData = [];#精准匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = 'mark_id_wb_to_jd_' . $value['position_id'];#拼接参数格式 《mark_id_wb_to_jd_ + (pid) 》
            $redisData = Redis::lPop($redisKey);#获取该缓存后自动删除当前获取数据
            #Log::info("[京东缓存]:".json_encode($redisData));
            #有值
            if ($redisData && $value['position_id']){

                $resData = json_decode($redisData,true);
                #Log::info("[京东缓存-2]:".json_encode($resData));


                #京东全部为模糊匹配
                $value['match'] = 0;

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['wb_app_id']   = $update['app_id']   = $resData['wb_app_id']??0;
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']  = $update['platform'] = 1;#1微博 2阿里汇川

                #Log::info("[京东数据-2]:".json_encode($value));

                JdOrderListModel::where("order_id",$value['order_id'])->update($update);

                $wbData['status'] = 1;
                $wbData['jd_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                JdWbClickIdsModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_jd_to_wb";
                Redis::rpush($tbKey,json_encode($value));

                $accurateData[] = $value['id'];#精准匹配数据
                unset($data[$key]);

                $msg = "[京东订单匹配微博click]"."模糊匹配数:".count($accurateData).";模糊匹配数据:".json_encode($accurateData);
                Log::info($msg);
            }
        }
    }

    /**
     * 京东订单匹配阿里汇川
     */
    public function JdOrderToUcClick(){
        #京东普通订单
        $time = strtotime("-1 hour");
        $data = Db::table("jd_order_list")->where("modify_time",">",$time)->where("price","<>",0)->where("c_status",0)->where("jd_order_type","<",2)->groupBy(["order_id"])->get([
            '*',
            DB::raw("sum(payment_amount) as payment_amount"),
            DB::raw("sum(sku_num) as item_sku_num"),
        ]);

        $accurateData = [];#模糊匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = "mark_id_uc_to_jd_" . $value['position_id'];#拼接参数格式 mark_id_uc_to_jd_(pid)
            $redisData = Redis::lPop($redisKey);

            if ($redisData && $value['position_id']){

                $resData = json_decode($redisData,true);

                #模糊匹配
                $value['match'] = 0;

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['wb_app_id']   = $update['wb_app_id']   = $resData['uc_app_id']??0;#
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']  = $update['platform'] = 2;#1微博 2阿里汇川
                $uc_link = JdUcClickIdsModel::where("id",$resData['id'])->value("link");
                $value['uc_link'] = $update['uc_link'] = $uc_link;

                JdOrderListModel::where("order_id",$value['order_id'])->update($update);

                $wbData['status'] = 1;
                $wbData['jd_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                JdUcClickIdsModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_jd_to_uc";
                Redis::rpush($tbKey,json_encode($value));

                $accurateData[] = $value['id'];#模糊匹配数据
                unset($data[$key]);
            }
        }

        $msg = "[京东订单匹配uc-click]"."模糊匹配数:".count($accurateData).";模糊匹配数据:".json_encode($accurateData);
        Log::info($msg);
    }


    /**
     * 京东订单匹配快手
     * php artisan jd_order_to_ks_click
     * cli执行--5分钟执行一次
     */
    public function JdOrderToKsClick(){
        #京东普通订单
        $time = strtotime("-1 hour");
        $data = Db::table("jd_order_list")
            ->where("modify_time",">",$time)
            ->where("payment_amount","<>",0)
            ->where("c_status",0)
            ->where("jd_order_type","<",2)
            ->groupBy(["order_id"])
            ->get(['*', DB::raw("sum(payment_amount) as payment_amount"), DB::raw("sum(sku_num) as item_sku_num")]);

        $accurateData = [];#模糊匹配数
        #匹配微博click_id
        foreach ($data as $key => $value){
            $value = (array)$value;
            $redisKey = "click_id_ks_to_jd_" . $value['position_id'] . '_' .date('Y-m-d');#拼接参数格式 mark_id_uc_to_jd_(pid)
            $redisData = Redis::lPop($redisKey);

            if ($redisData && $value['position_id']){

                $resData = json_decode($redisData,true);

                #模糊匹配
                $value['match'] = 0;

                $value['click_id']    = $update['click_id']    = $resData['click_id'];
                $value['click_ids']   = $update['click_ids']   = $resData['id'];#点击表主键id
                $value['app_id']      = $update['app_id']      = $resData['app_id'] ?? 0;#
                $value['c_status']    = $update['c_status']    = 1;
                $value['updated_at']  = $update['updated_at']  = date("Y-m-d H:i:s",time());
                $value['platform']    = $update['platform']    = 4;#1微博 2阿里汇川 3头条 4快手
                $uc_link = ClickIdsKsJdModel::where("id",$resData['id'])->value("link");
                $value['uc_link'] = $update['uc_link'] = $uc_link;

                JdOrderListModel::where("order_id",$value['order_id'])->update($update);

                $wbData['status'] = 1;
                $wbData['jd_order_list_id'] = $value['id'];
                $wbData['updated_at'] = date("Y-m-d H:i:s",time());
                ClickIdsKsJdModel::where("id",$resData['id'])->update($wbData);

                #存入缓存
                $tbKey = "order_jd_to_ks";
                Redis::rpush($tbKey,json_encode($value));
                Log::info('【wzx快手上报京东订单--京东订单匹配cid】【1】--'.json_encode($value));
                $accurateData[] = $value['id'];#模糊匹配数据
                unset($data[$key]);
            }
        }

        $msg = "[京东订单匹配uc-click]"."模糊匹配数:".count($accurateData).";模糊匹配数据:".json_encode($accurateData);
        Log::info($msg);
    }

    /**
     * 获取京东类目
     */
    public function JdCate(){
        //查询所有的二级
        $i = 1;
        $data = JdCateModel::where("grade",$i)->get();
        foreach ($data as $key => $value){
            $url = 'http://api.tbk.dingdanxia.com/jd/goods_category';
            $param['apikey'] = config("param.taobao.apikey");
            $param['parentId'] = $value['cate_id'];
            $param['grade'] = $i+1;
            $request_1 = Http::post($url,$param);
            if ($request_1->getStatusCode() != 200){
                #转链请求失败
                echo '[订单侠-京东获取订单失败-1]';die;
            }

            $requestRes = json_decode($request_1->getBody()->getContents(),true);
            #print_r($requestRes);die;
            foreach ($requestRes['data'] as $v){
                $in_data['cate_id'] = $v['id'];
                $in_data['grade'] = $v['grade'];
                $in_data['name'] = $v['name'];
                $in_data['parent_id'] = $v['parentId'];
                #print_r($in_data);die;
                JdCateModel::create($in_data);
            }
        }


    }

    //***************************************测试接口**********************************//

    /**
     * 京东商品转链
     */
    public function union_link(Request $request){
        $good_id = $request->get("good_id");
        $union_id = $request->get("union_id")??'';
        $click_id = $request->get("click_id")??'';
        $uctrackid = $request->get("uctrackid")??'';
        $platform = $request->get("platform")??1;

        $url = "http://api.tbk.dingdanxia.com/jd/by_unionid_promotion";
        $param['apikey'] = config("param.taobao.apikey");
        $param['materialId'] = $good_id;
        $param['unionId'] = $union_id;
        $param['subUnionId'] = $click_id ? $click_id : $uctrackid;

        #查询是否已经转链过
        #微博
        if ($platform == 1 && $click_id){
            $info = JdWbClickIdsModel::where("click_id",$click_id)->first();
            if($info){
                return $info['short_url'];
            }
        }
        #uc
        if ($platform == 2 && $uctrackid){
            $info = JdUcClickIdsModel::where("click_id",$uctrackid)->first();
            if ($info){
                return $info['short_url'];
            }
        }

        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        if ($requestRes['code'] == 200 && isset($requestRes['data']['shortURL'])){
            return $requestRes['data']['shortURL'];
        }
        return '';
    }

    //转链 - 订单侠接口
    public function  ddx_promotion_unionid(Request $request){
        $materialId = $request->get('materialId');
        $pid = $request->get('pid');
        $img = $request->get('img')??0;
        $wb_app_id = $request->get('wb_app_id');
        $skip = $request->get('skip')??0;
        $skip_time = $request->get('skip_time')??0;

        $url = config("param.jd.jd_create_position_url");
        $param['apikey'] = config("param.taobao.apikey");
        $param['unionId'] = '2030214010';#联盟id
        $param['key'] = 'fdef40437ac81bd949d306ecd0930cf2834a67756bb7353b52a1f76a76223ec1ee183956a3b90f09';#key值
        $param['unionType'] = 1;#1：cps推广位 2：cpc推广位
        $param['type'] = 3;#站点类型 1网站推广位2.APP推广位3.社交媒体推广位4.聊天工具推广位5.二维码推广
        $param['spaceNameList'] = 'tiramisu-测试5';
        $param['siteId'] = '4100871309';

        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        print_r($requestRes);die;
        if (isset($requestRes['code'])){
            echo "[订单侠-京东获取转链失败-2]".json_encode($requestRes);die;
        }
        print_r($param);die;
        $url = 'https://api.jd.com/routerjson?';
        $param['method'] = 'jd.union.open.promotion.bysubunionid.get';
        $param['app_key'] = config('param.jd.app_key');
        $param['access_token'] = JdTokenModel::GetJdAccessToken(1);
        $param['timestamp'] = date("Y-m-d H:i:s",time());
        $param['format'] = 'json';
        $param['v'] = '1.0';
        $param['sign_method'] = 'md5';
        #$param['promotionCodeReq']['materialId'] = $materialId;
        #$param['pid'] = $pid;
        $param['360buy_param_json'] = json_encode([
            'promotionCodeReq' => [
                'materialId' => $materialId,
                'pid' => $pid,
            ],
        ]);
        $param['sign'] = JdTokenModel::GetJdSign($param);
        $url .= http_build_query($param);

        $request_1 = Http::get($url);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        if (isset($requestRes['code'])){
            echo "[订单侠-京东获取转链失败-2]".json_encode($requestRes);die;
        }
        print_r($requestRes);die;
        if (isset($requestRes['jd_union_open_promotion_bysubunionid_get_response'])){
            $res = $requestRes['jd_union_open_promotion_bysubunionid_get_response'];
            if ($res['code'] != 200){
                echo "[京东获取转链失败-3]".json_encode($requestRes);die;
            }
            if ($res['code'] == 200){
                $in_data['click_url'] = $res['data']['clickUrl'];
            }
        }
        $wbInfo = WbAppsModel::where('id',$wb_app_id)->first();
        $in_data['wb_app_id'] = $wb_app_id;
        $in_data['wb_app_name'] = $wbInfo['app_account'];
        $imgInfo = PageImgModel::where("id",$img)->first();
        $in_data['img_id'] = $img;
        $in_data['img'] = $imgInfo['img'];
        $in_data['user_id'] = 11;
        $in_data['pid'] = $pid;
        $in_data['skip'] = $skip;
        $in_data['skip_time'] = $skip_time;

        JdPageLinkModel::create($in_data);
    }

    //查询京东推广位
    public function getJdPosition(Request $request){
        $url = config("param.jd.jd_query_position_url");
        $param['apikey'] = config("param.taobao.apikey");
        $param['unionId'] = '2030214010';#联盟id
        $param['key'] = 'fdef40437ac81bd949d306ecd0930cf2834a67756bb7353b52a1f76a76223ec1ee183956a3b90f09';
        $param['unionType'] = 3;
        $param['pageIndex'] = 1;
        $param['pageSize'] = 100;
        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取推广位失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        print_r($requestRes);die;
        echo $url;die;
    }



    //旧接口

    /**
     * 拉取京东订单 每分钟执行
     */
    public function JdOrderList(){

        $data = JdTokenModel::where("status",0)->get();
        #print_r($data);die;
        foreach($data as $key => $value){
            $page = 1;

            $start_time = date('Y-m-d H:i:s',time()-3*60);
            $end_time = date('Y-m-d H:i:s',time());

            do{
                $has_more = false;#是否有下页
                #参数
                $param['method'] = 'jd.union.open.order.row.query';
                $param['app_key'] = config('param.jd.app_key');
                $param['timestamp'] = date('Y-m-d H:i:s',time());
                $param['format'] = 'json';
                $param['v'] = '1.0';
                $param['sign_method'] = 'md5';
                $param['360buy_param_json'] = json_encode([
                    'orderReq' => [
                        'pageSize' => 500,
                        'type' => 3,#(1：下单时间，2：完成时间（购买用户确认收货时间），3：更新时
                        'startTime' => $start_time,
                        'endTime' => $end_time,
                        'fields' => 'goodsInfo,categoryInfo',
                        'pageIndex' => $page,
                    ],
                ]);
                $param['access_token'] = JdTokenModel::GetJdAccessToken($value['id']);
                $param['sign'] = JdTokenModel::GetJdSign($param);
                $url = 'https://api.jd.com/routerjson?'.http_build_query($param);

                $request_1 = Http::get($url);
                if ($request_1->getStatusCode() != 200){
                    $message = "[京东-http-1]获取订单接口-[open_id:".$value['open_id'].",uid:".$value['jd_uid']."]第".$page."页,请求失败";
                    Log::info($message);
                    break;
                }
                $requestRes = json_decode($request_1->getBody()->getContents(),true);
                #print_r($requestRes);die;

                if (isset($requestRes['code'])){
                    $message = "[京东-http-2]获取订单接口-[open_id:".$value['open_id'].",uid:".$value['jd_uid']."]第".$page."页,请求失败,报错信息:".json_encode($requestRes);
                    Log::info($message);
                    break;
                }
                if (isset($requestRes['error_response'])){
                    $message = "[京东-http-1]获取订单接口-[open_id:".$value['open_id'].",uid:".$value['jd_uid']."]第".$page."页,请求失败,报错信息:".json_encode($requestRes['error_response']);
                    Log::info($message);
                    break;
                }

                $orderStatus = [16,24];#16已付款 24已付定金
                if (isset($requestRes['jd_union_open_order_row_query_response'])){
                    $res = json_decode($requestRes['jd_union_open_order_row_query_response']['queryResult'],true);
                    if ($res['code'] == 200){
                        $orderList = isset($res['data']['orderRowResp'])? json_decode($res['data']['orderRowResp'],true) : [];
                        foreach ($orderList as $key => $value){
                            if (in_array($value['validCode'],$orderStatus)){
                                $in_data['jd_id'] = $value['id'];
                                $in_data['order_id'] = $value['orderId'];
                                $in_data['parent_id'] = $value['parentId'];
                                $in_data['order_time'] = strtotime($value['orderTime']);
                                $in_data['finish_time'] = strtotime($value['finishTime']);
                                $in_data['modify_time'] = strtotime($value['modifyTime']);
                                $in_data['order_emt'] = $value['orderEmt'];
                                $in_data['plus'] = $value['plus'];
                                $in_data['union_id'] = $value['unionId'];
                                $in_data['sku_id'] = $value['skuId'];
                                $in_data['sku_name'] = $value['skuName'];
                                $in_data['sku_num'] = $value['skuNum'];
                                $in_data['sku_return_num'] = $value['skuReturnNum'];
                                $in_data['sku_frozen_num'] = $value['skuFrozenNum'];
                                $in_data['price'] = $value['price'];
                                $in_data['commission_rate'] = $value['commissionRate'];
                                $in_data['sub_side_rate'] = $value['subSideRate'];
                                $in_data['sub_sidy_rate'] = $value['subsidyRate'];
                                $in_data['final_rate'] = $value['finalRate'];
                                $in_data['estimate_cos_price'] = $value['estimateCosPrice'];
                                $in_data['estimate_fee'] = $value['estimateFee'];
                                $in_data['actual_cos_price'] = $value['actualCosPrice'];
                                $in_data['actual_fee'] = $value['actualFee'];
                                $in_data['valid_code'] = $value['validCode'];
                                $in_data['trace_type'] = $value['traceType'];
                                $in_data['position_id'] = $value['positionId'];
                                $in_data['site_id'] = $value['siteId'];
                                $in_data['union_alias'] = $value['unionAlias'];
                                $in_data['pid'] = $value['pid'];
                                $in_data['cid1'] = $value['cid1'];
                                $in_data['cid1_name'] = $value['categoryInfo']['cid1Name'];
                                $in_data['cid2'] = $value['cid2'];
                                $in_data['cid2_name'] = $value['categoryInfo']['cid2Name'];
                                $in_data['cid3'] = $value['cid3'];
                                $in_data['cid3_name'] = $value['categoryInfo']['cid3Name'];
                                $in_data['sub_unionId'] = $value['subUnionId'];
                                $in_data['union_tag'] = $value['unionTag'];
                                $in_data['pop_id'] = $value['popId'];
                                $in_data['ext1'] = $value['ext1'];
                                $in_data['pay_month'] = $value['payMonth'] != 0 ? strtotime($value['payMonth']) : 0;
                                $in_data['cp_act_id'] = $value['cpActId'];
                                $in_data['union_role'] = $value['unionRole'];
                                $in_data['gift_coupon_ocs_amount'] = $value['giftCouponOcsAmount'];
                                $in_data['gift_coupon_key'] = $value['giftCouponKey'];
                                $in_data['balance_ext'] = $value['balanceExt'];
                                $in_data['pro_price_amount'] = $value['proPriceAmount'];
                                $in_data['rid'] = $value['rid'];
                                $in_data['image_url'] = $value['goodsInfo']['imageUrl'];
                                $in_data['owner'] = $value['goodsInfo']['owner'];
                                $in_data['main_sku_id'] = $value['goodsInfo']['mainSkuId'];
                                $in_data['product_id'] = $value['goodsInfo']['productId'];
                                $in_data['shop_name'] = $value['goodsInfo']['shopName'];
                                $in_data['shop_id'] = $value['goodsInfo']['shopId'];
                                $in_data['express_status'] = $value['expressStatus']??0;
                                $in_data['channel_id'] = $value['channelId']??'';

                                Db::table("jd_order_list")->updateOrInsert(['order_id'=>$in_data['order_id'],'sku_id'=>$in_data['sku_id']],$in_data);
                            }
                        }
                    }else{
                        $message = "[京东-http-3]获取订单接口报错-[open_id:".$value['open_id'].",uid:".$value['jd_uid']."]第".$page."页,请求失败,报错信息:".json_encode($res);
                        Log::info($message);
                        break;
                    }
                    #是否有下一页
                    if (isset($res['hasMore']) && $res['hasMore']){
                        $page++;
                        $has_more = true;
                    }
                }

            }while($has_more);

        }
    }



    /**
     * 转链
     */
    public function promotion_unionid(Request $request){
        $materialId = $request->get('materialId');
        $pid = $request->get('pid');
        $img = $request->get('img')??0;
        $wb_app_id = $request->get('wb_app_id');
        $skip = $request->get('skip')??0;
        $skip_time = $request->get('skip_time')??0;

        $url = 'https://api.jd.com/routerjson?';
        $param['method'] = 'jd.union.open.promotion.bysubunionid.get';
        $param['app_key'] = config('param.jd.app_key');
        $param['access_token'] = JdTokenModel::GetJdAccessToken(1);
        $param['timestamp'] = date("Y-m-d H:i:s",time());
        $param['format'] = 'json';
        $param['v'] = '1.0';
        $param['sign_method'] = 'md5';
        #$param['promotionCodeReq']['materialId'] = $materialId;
        #$param['pid'] = $pid;
        $param['360buy_param_json'] = json_encode([
            'promotionCodeReq' => [
                'materialId' => $materialId,
                'pid' => $pid,
            ],
        ]);
        $param['sign'] = JdTokenModel::GetJdSign($param);
        $url .= http_build_query($param);

        $request_1 = Http::get($url);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        if (isset($requestRes['code'])){
            echo "[京东获取转链失败-2]".json_encode($requestRes);die;
        }
        print_r($requestRes);die;
        if (isset($requestRes['jd_union_open_promotion_bysubunionid_get_response'])){
            $res = $requestRes['jd_union_open_promotion_bysubunionid_get_response'];
            if ($res['code'] != 200){
                echo "[京东获取转链失败-3]".json_encode($requestRes);die;
            }
            if ($res['code'] == 200){
                $in_data['click_url'] = $res['data']['clickUrl'];
            }
        }
        $wbInfo = WbAppsModel::where('id',$wb_app_id)->first();
        $in_data['wb_app_id'] = $wb_app_id;
        $in_data['wb_app_name'] = $wbInfo['app_account'];
        $imgInfo = PageImgModel::where("id",$img)->first();
        $in_data['img_id'] = $img;
        $in_data['img'] = $imgInfo['img'];
        $in_data['user_id'] = 11;
        $in_data['pid'] = $pid;
        $in_data['skip'] = $skip;
        $in_data['skip_time'] = $skip_time;

        JdPageLinkModel::create($in_data);
    }




}
