<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Common\Utils;
use App\Http\Controllers\Controller;
use App\Models\JdOrderListModel;
use App\Models\JdWbClickIdsModel;
use App\Models\PageLinkModel;
use App\Models\PddOrderListModel;
use App\Models\PddWbClickIdsModel;
use App\Models\TbOrderListModel;
use App\Models\WbAppsModel;
use App\Models\WbClickIdsModel;
use App\Models\WbTrackRecordModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;

class WeiBoController extends Controller
{
    public function test()
    {
        $accessToken = WbAppsModel::getToken(3);
        print_r($accessToken);die;

        return ajax_return_error('0');
        #微博上报订单参数反解
//        $a = '%7B%22click_time%22%3A%221657320706000%22%2C%22order_create_time%22%3A%221657321411000%22%2C%22order_pay_time%22%3A%221657321408000%22%2C%22order_pay_click_time%22%3A%221657321420000%22%2C%22item_name%22%3A%22Bodyaid%5Cu535a%5Cu6ef4%5Cu591a%5Cu529f%5Cu80fd%5Cu5e72%5Cu6d17%5Cu6155%5Cu65af%5Cu9505%5Cu5e95%5Cu9ed1%5Cu57a2%5Cu6d74%5Cu5ba4%5Cu6e05%5Cu6d01%5Cu5242%5Cu6e05%5Cu6d01%5Cu818f%5Cu5bb6%5Cu7528%5Cu795e%5Cu5668%22%2C%22item_price%22%3A119.9%2C%22payment_amount%22%3A66.31%2C%22quantity_of_item%22%3A1%2C%22category%22%3A%22%5Cu6d17%5Cu62a4%5Cu6e05%5Cu6d01%5Cu5242%5C%2F%5Cu536b%5Cu751f%5Cu5dfe%5C%2F%5Cu7eb8%5C%2F%5Cu9999%5Cu85b0%22%2C%22order_status%22%3A%22%5Cu5df2%5Cu4ed8%5Cu6b3e%22%2C%22order_id%22%3A%222747354006608118905%22%7D';
//        $a = urldecode($a);
//        $a = json_decode($a,true);
//        var_dump($a);die;

    }


    /**
     * 微博的授权回调地址
    */
    public function callBack(Request $request)
    {
        #{1}接收参数
        $code  = $request->get('code');
        $state = $request->get('state');
        if (!$code){
            echo "<h1>接收参数失败-101!</h1>";die;
        }
        if (!$state){
            echo "<h1>接收参数失败-102!</h1>";die;
        }
        $state = json_decode($state,true);
        if (!isset($state['wb_app_id']) || !$state['wb_app_id']){
            echo "<h1>接收参数失败-103!</h1>";die;
        }

        #船新接口
        if ($state['wb_app_id'] == 99999){
            #{3}整体请求参数，获取token信息
            $url = config('param.wb.pre_api_url') . '/oauth/token';
            $param['query'] = [
                'client_id'    => config('param.wb.app_id'),
                'grant_type'   => 'authorization_code',
                'redirect_uri' => 'https://click.palm-ad.cn/api/weibo/callBack',//config('param.wb.call_back_url'),
                'code'         => $code
            ];
            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                echo "<h1>请求接口失败-201!</h1>";die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            Log::info("[微博授权] 参数:".json_encode($requestRes));
            if (!isset($requestRes['access_token'])){
                echo "<h1>".$requestRes['message']."-202!</h1>";die;
            }
            unset($param);
            //获取当前账户信息
            $url = "https://api.biz.weibo.com/v3/account";
            $param['headers'] = [
                'Authorization' => 'Bearer '.$requestRes['access_token'],
                'Accept'        => 'application/json,application/text+gw2.0'
            ];
            $request1 = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request1->getStatusCode() != 200){
                echo 'error1';die;
            }
            $requestRes1 = json_decode($request1->getBody()->getContents(), true);
            if (isset($requestRes1['code'])){
                echo $requestRes1['message'].'--请在沟通群里反馈给技术';die;
            }
            $is_open = 0;#是否需要联调
            if ($requestRes1){
                $in_data['app_number'] = $where['app_number'] = $requestRes1['customer_id'];
                $in_data['account_name'] = $requestRes1['name'];

                $now = time();
                $in_data['access_token']       = $requestRes['access_token'];
                $in_data['expires_in']         = $requestRes['expires_in'] + $now;
                $in_data['refresh_token']      = $requestRes['refresh_token'];
                $in_data['refresh_expires_in'] = $requestRes['refresh_expires_in'] + $now;
                $in_data['refresh_end_time']   = date('Y-m-d H:i:s',$in_data['refresh_expires_in']);
                $in_data['app_id'] = config('param.wb.app_id');
                $in_data['app_secret'] = config('param.wb.app_secret');
                $in_data['app_name'] = config('param.wb.app_name');
                $in_data['userid'] = $state['userid'];

                $wbInfo = WbAppsModel::where($where)->first();

                if ($wbInfo){
                    if ($wbInfo['app_id'] != $in_data['app_id']){
                        $in_data['is_open'] = 0;
                        $is_open = 1;
                    }
                    WbAppsModel::where("id",$wbInfo['id'])->update($in_data);
                }else{
                    WbAppsModel::create($in_data);
                }
            }
            if ($is_open == 1){
                echo "<h1>授权成功,请返回列表中点击 联调!</h1>";die;
            }
            echo "<h1>授权成功!</h1>";die;
            die;
        }
        #{2}查询应用参数
        $wbApp = WbAppsModel::find($state['wb_app_id']);
        if (!$wbApp){
            echo "<h1>接收参数失败-104!</h1>";die;
        }

        #{3}整体请求参数，获取token信息
        $url = config('param.wb.pre_api_url') . '/oauth/token';
        $param['query'] = [
            'client_id'    => $wbApp->app_id,
            'grant_type'   => 'authorization_code',
            'redirect_uri' => config('param.wb.call_back_url'),
            'code'         => $code
        ];
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            echo "<h1>请求接口失败-201!</h1>";die;
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        Log::info("[微博授权] 参数:".json_encode($requestRes));
        if (!isset($requestRes['access_token'])){
            echo "<h1>".$requestRes['message']."-202!</h1>";die;
        }
        $now = time();
        $wbApp->access_token       = $requestRes['access_token'];
        $wbApp->expires_in         = $requestRes['expires_in'] + $now;
        $wbApp->refresh_token      = $requestRes['refresh_token'];
        $wbApp->refresh_expires_in = $requestRes['refresh_expires_in'] + $now;
        $wbApp->refresh_end_time   = date('Y-m-d H:i:s',$wbApp->refresh_expires_in);
        $wbApp->save();

        echo "<h1>授权成功!</h1>";die;
    }

    /**
     * 微博承接页
     */
    public function undertakePage(Request $request){
        $page_id = $request->get('page_id');
        return view('undertake.undertake_page'.$page_id);
    }

    /**
     * 微博承接页-新
     */
    public function undertake(Request $request){
        $page = $request->get('page');
        $redis_key = "zswx_page_link:".$page;
        $data = Redis::get($redis_key);
        if (!$data){
            $data = PageLinkModel::where("key",$page)->first();
        }else{
            $data = json_decode($data,true);
        }

        return view("undertake_new.undertake")->with('info',$data);

    }
    /**
     * 中转落地页地址
     */
    public function changePage()
    {
        return view('change_page');
    }

    /**
     * 获取微博的mark_id
     * @param {pid}
     * @param {good_id}     商品id
     * @param {click_id}
     * @param {app_id}      应用表主键id
     */
    public function getMarkId(Request $request)
    {
        #{1}字段验证
        $requestData = $request->only('pid','good_id','click_id','wb_app_id');
        $data = [
            'pid'       => 'required',
            #'good_id'   => 'required',
            #'click_id'  => 'required',
            'wb_app_id' => 'required',
        ];
        $validate = Validator::make($requestData,$data);
        if ($validate->fails()) {
            Log::error("【微博参数验证失败】参数:".json_encode($requestData));
            return ajax_return_error((string)Utils::getError($validate->errors()->all(),0,''));
        }

        #{2}数据入库
        $createData['pid']       = $requestData['pid'];
        $createData['good_id']   = 0;#$requestData['good_id']??0;
        $createData['click_id']  = $requestData['click_id']??'';
        $createData['wb_app_id'] = $requestData['wb_app_id'];
        $createData['click_time'] = time();
        $create = WbClickIdsModel::create($createData);
        if (!$create){
            Log::error("【微博click_id入库失败】参数:".json_encode($createData));
        }
        if (!isset($requestData['click_id']) || empty($requestData['click_id'])){
            Log::error("【微博参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id");
        }

        #{3}写入缓存-redis无序集合,key由 《pid + 点击时间 》组合
        $redisKey   = $requestData['pid'] . '_' . $createData['click_time'];
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $requestData['click_id'],
            'id'       => $create->id,
            'wb_app_id'=> $requestData['wb_app_id'],
        ]);
        Redis::sadd($redisKey,$redisValue);
        Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为7天

        #{3}回传点击，行为码1007
        $accessToken = WbAppsModel::getToken($requestData['wb_app_id']);
        if (!$accessToken){
            Log::error('【微博-上报点击线索-1】--未获取到token！-- wb_app_id:'.$requestData['wb_app_id']. ',返回值:' .json_encode($accessToken));
            return ajax_return_error('token问题。');
        }
        $res = $this->trackClick($accessToken,$requestData['click_id'],$create->id);
        if (!$res){
            return ajax_return_error('上报失败');
        }
        return ajax_return_ok('ok');
    }


//=========================================京东开始=================================================================

    /**
     * 京东承接页
     */
    public function jdUndertakePage(Request $request){
        $page = $request->get('page');
        $redis_key = "zswx_jd_page_link:".$page;
        $data = Redis::get($redis_key);
        if (!$data){
            $data = PageLinkModel::where("key",$page)->first();
        }else{
            $data = json_decode($data,true);
        }
#print_r($data);die;
        return view("undertake_new.jd_undertake")->with('info',$data);
    }

    /**
     * 获取京东-微博的mark_id
     */
    public function getJdToWbMarkId(Request $request){
        #{1}字段验证
        $requestData = $request->only('good_id','click_id','wb_app_id','short_url','pid');
        $data = [
            'good_id'   => 'required',
            #'click_id'  => 'required',
            'wb_app_id' => 'required',
            #'custom_parameters' => 'required',
        ];
        $validate = Validator::make($requestData,$data);
        if ($validate->fails()) {
            Log::error("【京东_微博参数验证失败】参数:".json_encode($requestData));
            return ajax_return_error((string)Utils::getError($validate->errors()->all(),0,''));
        }

        #{2}数据入库
        $createData['good_id']   = $requestData['good_id'];
        $createData['click_id']  = $requestData['click_id']??'';
        $createData['wb_app_id'] = $requestData['wb_app_id'];
        $createData['pid'] = $requestData['pid'];
        $createData['short_url'] = $requestData['short_url']??'';

        $createData['click_time'] = time();
        $create = JdWbClickIdsModel::create($createData);
        if (!$create){
            Log::error("【京东_微博click_id入库失败】参数:".json_encode($createData));
        }
        if (!isset($requestData['click_id']) || empty($requestData['click_id']) || empty($requestData['short_url'])){
            Log::error("【京东_微博参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id");
        }

        #{3}写入缓存-redis列表,key由 《mark_id_wb_to_jd_ + (pid) 》组合
        $redisKey   = 'mark_id_wb_to_jd_' . $requestData['pid'];#
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $requestData['click_id'],
            'id'       => $create->id,
            'wb_app_id'=> $requestData['wb_app_id'],
        ]);
        Redis::LPush($redisKey,$redisValue);
        #Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为7天

        #{3}回传点击，行为码1007
        $accessToken = WbAppsModel::getToken($requestData['wb_app_id']);
        if (!$accessToken){
            Log::error('【京东_微博-上报点击线索-1】--未获取到token！-- wb_app_id:'. json_encode($accessToken));
            return ajax_return_error('token问题。');
        }
        $res = $this->trackClick($accessToken,$requestData['click_id'],$create->id,3);
        if (!$res){
            return ajax_return_error('上报失败');
        }
        return ajax_return_ok('ok');
    }

    /**
     * 京东订单回传粉丝通
     */
    public function JdTrackOrder(){
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_jd_to_wb';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            #获取token，请求接口
            $value['wb_app_id'] = $value['wb_app_id']??'';
            $accessToken  = WbAppsModel::getToken($value['wb_app_id']);
            if (!$accessToken){
                Log::error('【微博-上报线索-0】-- 未获取到token！应用ID：' . $value['wb_app_id']);
                continue;
            }

            #处理订单信息
            $order['click_time']        = $value['order_time'] . '000';#点击时间，时间戳
            $order['order_create_time'] = $value['order_time'] . '000';#创建时间，时间戳
            $order['order_pay_time']    =  $value['order_time'] . '000';#付款时间，时间戳
            $order['order_pay_click_time'] = $value['order_time'] . '000'??'';#订单付款时间
            $order['item_name']         = $value['sku_name'];#商品名称
            $order['item_price']        = floatval($value['price']);#商品单价 单位：元，保留小数点后两位，精确到分
            $order['payment_amount']    = floatval($value['payment_amount']);#商品付款金额 单位：元，保留小数点后两位，精确到分
            $order['quantity_of_item']  = intval($value['sku_num']);#商品数量
            $order['category']          = $value['cid1_name'].'/'.$value['cid2_name'].'/'.$value['cid3_name'];#类目名称
            $order['order_status']      = $value['order_status'];#订单状态，只支持【已付款】
            $order['order_id']          = $value['order_id'];#付款订单号
            $order['service_provider']  = '掌上无限';

            #请求微博接口，上报线索数据
            $url   = config('param.wb.pre_api_url') . '/v3/track/activate';
            $param['headers'] = [
                'Authorization' => 'Bearer '.$accessToken,
                'Accept'        => 'application/json,application/text+gw2.0'
            ];
            $param['query'] = [
                'time'     => intval(time() . '000'),
                'mark_id'  => urldecode($value['click_id']),
                'behavior' => '2001',
                'item_order_pay' => urlencode(json_encode($order)),
                'host'     => 'palm-ad.cn'
            ];

            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                Log::info('【微博-上报线索-1】-- 接口请求失败！'. json_encode($param));die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);

            if (!isset($requestRes['code']) || $requestRes['code'] != 0){

                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                #上报失败更新数据库
                $trackRecord['order_list_id'] = $value['id'];
                $trackRecord['remark'] = '请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
                $trackRecord['status'] = 0;
                $trackRecord['type'] = 2;
                WbTrackRecordModel::create($trackRecord);
                Log::info('【微博-上报线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));die;
            }

            #上报成功则更新数据库
            JdOrderListModel::where('order_id',$value['order_id'])->update(['status'=>1]);
            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
            $trackRecord['status'] = 1;
            $trackRecord['type'] = 3;
            WbTrackRecordModel::create($trackRecord);
        }
    }

//=========================================京东结束=================================================================


//=========================================拼多多开始=================================================================

    /**
     * 获取pdd-微博的mark_id
     * @param {pid}
     * @param {good_id}     商品id
     * @param {click_id}
     * @param {app_id}      应用表主键id
     */
    public function getPddToWbMarkId(Request $request)
    {
        #{1}字段验证
        $requestData = $request->only('pid','good_id','click_id','wb_app_id','custom_parameters');
        $data = [
            'pid'       => 'required',
            'good_id'   => 'required',
            #'click_id'  => 'required',
            'wb_app_id' => 'required',
            'custom_parameters' => 'required',
        ];
        $validate = Validator::make($requestData,$data);
        if ($validate->fails()) {
            Log::error("【pdd_微博参数验证失败】参数:".json_encode($requestData));
            return ajax_return_error((string)Utils::getError($validate->errors()->all(),0,''));
        }

        #{2}数据入库
        $createData['pid']       = $requestData['pid'];
        $createData['good_id']   = $requestData['good_id'];
        $createData['click_id']  = $requestData['click_id']??'';
        $createData['wb_app_id'] = $requestData['wb_app_id'];
        $createData['custom_parameters'] = $requestData['custom_parameters'];
        $createData['click_time'] = time();
        $create = PddWbClickIdsModel::create($createData);
        if (!$create){
            Log::error("【pdd_微博click_id入库失败】参数:".json_encode($createData));
        }
        if (!isset($requestData['click_id']) || empty($requestData['click_id'])){
            Log::error("【pdd_微博参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id");
        }

        #{3}写入缓存-redis无序集合,key由 《pdd + pid + 自定义参数 》组合
        $redisKey   = 'mark_id_wb_to_pdd_'.$requestData['pid'] . '_' . $createData['custom_parameters'];
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $requestData['click_id'],
            'id'       => $create->id,
            'wb_app_id'=> $requestData['wb_app_id'],
        ]);
        Redis::LPush($redisKey,$redisValue);

        #{3}回传点击，行为码1007
        $accessToken = WbAppsModel::getToken($requestData['wb_app_id']);
        if (!$accessToken){
            Log::error('【pdd_微博-上报点击线索-1】--未获取到token！-- wb_app_id:'. json_encode($accessToken));
            return ajax_return_error('token问题。');
        }
        $res = $this->trackClick($accessToken,$requestData['click_id'],$create->id,2);
        if (!$res){
            return ajax_return_error('上报失败');
        }
        return ajax_return_ok('ok');
    }

    /**
     * 拼多多订单回传粉丝通
     */
    public function PddTrackOrder(){
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_pdd_to_wb';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            #获取token，请求接口
            $value['wb_app_id'] = $value['wb_app_id']??'';
            $accessToken  = WbAppsModel::getToken($value['wb_app_id']);
            if (!$accessToken){
                Log::error('【微博-上报线索-0】-- 未获取到token！应用ID：' . $value['wb_app_id']);
                continue;
            }

            #处理订单信息
            $order['click_time']        = $value['order_create_time'] . '000';
            $order['order_create_time'] = $value['order_create_time'] . '000';
            $order['order_pay_time']    =  $value['order_pay_time'] . '000';
            $order['order_pay_click_time'] = $value['order_pay_time'] . '000'??'';
            $order['item_name']         = $value['goods_name'];
            $order['item_price']        = floatval($value['goods_price']);
            $order['payment_amount']    = floatval($value['order_amount']);
            $order['quantity_of_item']  = intval($value['goods_quantity']);
            $order['category']          = '其他';# @todo 拼多多类目
            $order['order_status']      = $value['order_status'];
            $order['order_id']          = $value['order_sn'];
            $order['service_provider']  = '掌上无限';

            #请求微博接口，上报线索数据
            $url   = config('param.wb.pre_api_url') . '/v3/track/activate';
            $param['headers'] = [
                'Authorization' => 'Bearer '.$accessToken,
                'Accept'        => 'application/json,application/text+gw2.0'
            ];
            $param['query'] = [
                'time'     => intval(time() . '000'),
                'mark_id'  => urldecode($value['click_id']),
                'behavior' => '2001',
                'item_order_pay' => urlencode(json_encode($order)),
                'host'     => 'palm-ad.cn'
            ];

            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                Log::info('【微博-京东-上报线索-1】-- 接口请求失败！'. json_encode($param));die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);

            if (!isset($requestRes['code']) || $requestRes['code'] != 0){

                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                #上报失败更新数据库
                $trackRecord['order_list_id'] = $value['id'];
                $trackRecord['remark'] = '请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
                $trackRecord['status'] = 0;
                $trackRecord['type'] = 3;
                WbTrackRecordModel::create($trackRecord);
                Log::info('【微博-京东-上报线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));die;
            }

            #上报成功则更新数据库
            PddOrderListModel::where('order_sn',$value['order_sn'])->update(['status'=>1]);
            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
            $trackRecord['status'] = 1;
            $trackRecord['type'] = 2;#1淘宝 2拼多多 3京东
            WbTrackRecordModel::create($trackRecord);
        }
    }

//=========================================拼多多结束=================================================================

    //手动上报点击--1007
    public function trackClickHandle(Request $request)
    {
        #{1}验证数据
        $id = $request->id;
        if (!$id){
            return ajax_return_error('缺少参数id');
        }
        $value = WbClickIdsModel::find($id);
        if (!$value){
            return ajax_return_error('未找到订单数据');
        }

        #{2}验证数据
        $value = $value->toArray();
        $value['wb_app_id'] = $value['wb_app_id']??'';
        $accessToken  = WbAppsModel::getToken($value['wb_app_id']);
        if (!$accessToken){
            return ajax_return_error('【微博-上报点击-0】-- 未获取到token！应用ID：' . $value['wb_app_id']);
        }

        #{3}回传点击，行为码1007
        $url = config('param.wb.pre_api_url') . '/v3/track/activate';
        $param['headers'] = [
            'Authorization' => 'Bearer '.$accessToken,
            'Accept'        => 'application/json,application/text+gw2.0'
        ];
        $param['query'] = [
            'time'     => intval(time() . '000'),
            'mark_id'  => urldecode($value['click_id']),
            'behavior' => '1007',
            'host'     => 'palm-ad.cn'
        ];
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            return ajax_return_error('【微博-上报点击线索-1】-- 接口请求失败！'. json_encode($param));
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['code']) || $requestRes['code'] != 0){
            return ajax_return_error('【微博-上报点击线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));
        }
        WbClickIdsModel::where('id',$id)->update(['is_track'=>1]);

        return ajax_return_ok('ok');
    }

    //手动上报线索--2001
    public function trackHandle(Request $request)
    {
        #{1}验证数据
        $id = $request->id;
        if (!$id){
            return ajax_return_error('缺少参数id');
        }
        $value = TbOrderListModel::find($id);
        if (!$value){
            return ajax_return_error('未找到订单数据');
        }

        #{2}获取token
        $value = $value->toArray();
        $value['wb_app_id'] = $value['wb_app_id']??'';
        $accessToken  = WbAppsModel::getToken($value['wb_app_id']);
        if (!$accessToken){
            return ajax_return_error('【微博-上报线索-0】-- 未获取到token！应用ID：' . $value['wb_app_id']);
        }

        #{3}处理数据，请求上报接口
        $order['click_time']        = $value['click_time'] . '000';
        $order['order_create_time'] = $value['order_create_time'] . '000';
        $order['order_pay_time']    =  $value['order_pay_time'] . '000';
        $order['order_pay_click_time'] = $value['order_pay_click_time'] . '000'??'';
        $order['item_name']         = $value['item_name'];
        $order['item_price']        = floatval($value['item_price']);
        $order['payment_amount']    = floatval($value['payment_amount']);
        $order['quantity_of_item']  = intval($value['quantity_of_item']);
        $order['category']          = $value['category'];
        $order['order_status']      = '已付款';
        $order['order_id']          = $value['order_id'];
        $order['order_type']        = intval($value['tb_order_type']);
        $order['service_provider']  = '掌上无限';

        #请求微博接口，上报线索数据
        $url   = config('param.wb.pre_api_url') . '/v3/track/activate';
        $param['headers'] = [
            'Authorization' => 'Bearer '.$accessToken,
            'Accept'        => 'application/json,application/text+gw2.0'
        ];
        $param['query'] = [
            'time'     => intval(time() . '000'),
            'mark_id'  => urldecode($value['click_id']),
            'behavior' => '2001',
            'item_order_pay' => urlencode(json_encode($order)),
            'host'     => 'palm-ad.cn'
        ];
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            return ajax_return_error('【微博-上报线索-1】-- 接口请求失败！',['请求参数'=>$param]);
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['code']) || $requestRes['code'] != 0){

            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '请求结果:'. json_encode($requestRes) . '请求参数:'.json_encode($param);
            WbTrackRecordModel::create($trackRecord);

            return ajax_return_error(
                '【微博-上报线索-2】-- 接口请求返回错误！',
                [
                    '请求参数'=>$param,
                    '请求结果'=>$requestRes,
                    '订单信息'=>$order,
                ]
            );
        }

        #上报成功则更新数据库
        #TbOrderListModel::where('id',$value['id'])->update(['status'=>1]);
        TbOrderListModel::where('order_id',$value['order_id'])->update(['status'=>1]);
        $trackRecord['order_list_id'] = $value['id'];
        $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
        $trackRecord['status'] = 1;
        WbTrackRecordModel::create($trackRecord);

        return ajax_return_ok('【微博-上报线索-3】-- 接口请求成功！', ['请求结果'=>$requestRes]);
    }

    #手动生成click_id缓存
    public function clickRam(Request $request)
    {
        $wbClickId = $request->wb_click_id;     //wb_click_ids表的主键id
        if (!$wbClickId){
            return ajax_return_error('缺少参数');
        }
        $data = WbClickIdsModel::find($wbClickId);
        if (!$data){
            return ajax_return_error('查无此数据');
        }

        $redisKey   = $data['pid'] . '_' . $data['click_time'];
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $data['click_id'],
            'id'       => $data->id,
            'wb_app_id'=> $data['wb_app_id'],
        ]);
        Redis::sadd($redisKey,$redisValue);
        Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为14天

        return ajax_return_ok('ok',['key'=>$redisKey]);
    }


    //内部方法==========================================================================================================
    /**
     * 回传点击,行为码1007
     * @param {$accessToken}
     * @param {$clickId}
     * @param {$clickTableId}   wb_click_ids表主键id
     * @param {$type}   1淘宝 2拼多多 3京东
    */
    protected function trackClick($accessToken,$clickId,$clickTableId,$type = 1)
    {
        $url = config('param.wb.pre_api_url') . '/v3/track/activate';
        $param['headers'] = [
            'Authorization' => 'Bearer '.$accessToken,
            'Accept'        => 'application/json,application/text+gw2.0'
        ];
        $param['query'] = [
            'time'     => intval(time() . '000'),
            'mark_id'  => urldecode($clickId),
            'behavior' => '1007',
            'host'     => 'palm-ad.cn'
        ];
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【微博-上报点击线索-1】-- 接口请求失败！'. json_encode($param));
            return false;
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['code']) || $requestRes['code'] != 0){
            Log::error('【微博-上报点击线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));
            return false;
        }
        switch ($type){
            case 1:
                WbClickIdsModel::where('id',$clickTableId)->update(['is_track'=>1]);
                break;
            case 2:
                PddWbClickIdsModel::where('id',$clickTableId)->update(['is_track'=>1]);
                break;
            case 3:
                JdWbClickIdsModel::where("id",$clickTableId)->update(['is_track'=>1]);
                break;
        }

        return true;
    }



    //定时任务==========================================================================================================
    /**
     * 定时任务 -- 5分钟执行一次
     * 微博线索数据上报
     * 一次取队列的5条数据处理
     */
    public function track()
    {
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_to_wb';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            #获取token，请求接口
            $value['wb_app_id'] = $value['wb_app_id']??'';
            $accessToken  = WbAppsModel::getToken($value['wb_app_id']);
            if (!$accessToken){
                Log::error('【微博-上报线索-0】-- 未获取到token！应用ID：' . $value['wb_app_id']);
                continue;
            }
            $value['tb_order_type'] = $value['tb_order_type']??0;#初始化订单类型
            #处理订单信息
            $order['click_time']        = $value['click_time'] . '000';
            $order['order_create_time'] = $value['order_create_time'] . '000';
            $order['order_pay_time']    =  $value['order_pay_time'] . '000';
            $order['order_pay_click_time'] = $value['order_pay_click_time'] . '000'??'';
            $order['item_name']         = $value['item_name'];
            $order['item_price']        = floatval($value['item_price']);
            $order['payment_amount']    = floatval($value['payment_amount']);
            $order['quantity_of_item']  = intval($value['quantity_of_item']);
            $order['category']          = $value['category'];
            $order['order_status']      = '已付款';
            $order['order_id']          = $value['order_id'];
            $order['order_type']        = intval($value['tb_order_type']);#1代表定金订单，2代表尾款订单，0代表常规订单
            $order['service_provider']  = '掌上无限';

            #请求微博接口，上报线索数据
            $url   = config('param.wb.pre_api_url') . '/v3/track/activate';
            $param['headers'] = [
                'Authorization' => 'Bearer '.$accessToken,
                'Accept'        => 'application/json,application/text+gw2.0'
            ];
            $param['query'] = [
                'time'     => intval(time() . '000'),
                'mark_id'  => urldecode($value['click_id']),
                'behavior' => '2001',
                'item_order_pay' => urlencode(json_encode($order)),
                'host'     => 'palm-ad.cn'
            ];

            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                Log::info('【微博-上报线索-1】-- 接口请求失败！'. json_encode($param));die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);

            if (!isset($requestRes['code']) || $requestRes['code'] != 0){

                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                #上报失败更新数据库
                $trackRecord['order_list_id'] = $value['id'];
                $trackRecord['remark'] = '请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
                $trackRecord['status'] = 0;
                WbTrackRecordModel::create($trackRecord);
                Log::info('【微博-上报线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));die;
            }

            #上报成功则更新数据库
            #TbOrderListModel::where('id',$value['id'])->update(['status'=>1]);
            TbOrderListModel::where('order_id',$value['order_id'])->update(['status'=>1]);
            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
            $trackRecord['status'] = 1;
            WbTrackRecordModel::create($trackRecord);
        }
    }

}
