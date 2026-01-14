<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClickIdsKsModel;
use App\Models\ClickIdsKsTbModel;
use App\Models\ClickIdsKsJdModel;
use App\Models\KsAccountsModel;
use App\Models\KsAdvertiserReportModel;
use App\Models\KsAppsModel;
use App\Models\PddOrderListModel;
use App\Models\PddPageLinkModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class KuaiShouController extends Controller
{

    //php artisan ks_test
    public function test()
    {
        $days = [24,25,26,27,28,29,30];
        foreach ($days as $v){
            $day = '2023-03-' . $v;
            $this->report($day);
            echo $day."\n";
        }
        die('OVER');
    }


    //快手报表数据========================================================================================================
    /**
     * 【报表数据】快手的回调地址
     * access_token有效期1天 refresh_token有效期30天
     * 授权地址：https://developers.e.kuaishou.com/tools/authorize?app_id=165901128&scope=%5B%22ad_query%22%2C%22ad_manage%22%2C%22report_service%22%2C%22account_service%22%2C%22public_dmp_service%22%2C%22public_agent_service%22%2C%22public_account_service%22%5D&redirect_uri=https://click.palm-ad.cn/api/kuaishou/callBack&state=abcd&oauth_type=advertiser
     */
    public function callBack(Request $request)
    {
        $authCode = $request->get('auth_code','');
        if (!$authCode){
            echo '未找到auth_code!';die;
        }
        $state  = json_decode($request->get('state'),true);
        $userid = $state['userid'];

        $url = 'https://ad.e.kuaishou.com/rest/openapi/oauth2/authorize/access_token';
        $param['app_id']    = '165901128';
        $param['secret']    = 'B1xTq2=80uUT#SNR';
        $param['auth_code'] = $authCode;
        $request = Http::post($url,$param);
        if ($request->getStatusCode() != 200){
            echo '请求获取token接口失败，返回状态：'.$request->getStatusCode();die;
        }
        $result = $request->json();
        if (!isset($result['code']) || $result['code'] != 0){
            echo '接口返回失败!';die;
        }

        #{2}更新应用表
        $refreshTime = $result['data']['refresh_token_expires_in'] + time();
        $app = KsAppsModel::where('app_id',$param['app_id'])->first();
        if ($app){
            $app->uid                = $result['data']['user_id'];
            $app->access_token       = $result['data']['access_token'];
            $app->expires_in         = $result['data']['access_token_expires_in'] + time();
            $app->refresh_token      = $result['data']['refresh_token'];
            $app->refresh_expires_in = $refreshTime;
            $app->refresh_end_time   = date('Y-m-d H:i:s',$app->refresh_expires_in);
            $app->save();
            $appId = $app->id;
        }else{
            $res = KsAppsModel::create([
                'userid'        => $userid,
                'uid'           => $result['data']['user_id'],
                'app_id'        => $param['app_id'],
                'app_secret'    => $param['secret'],
                'access_token'  => $result['data']['access_token'],
                'expires_in'    => $result['data']['access_token_expires_in'] + time(),
                'refresh_token' => $result['data']['refresh_token'],
                'refresh_expires_in' => $refreshTime,
                'refresh_end_time'   => date('Y-m-d H:i:s',$refreshTime),
            ]);
            if (!$res){
                echo '新增应用失败';die;
            }
            $appId = $res->id;
        }

        #{3}更新账户表
        $accountArr  = KsAccountsModel::pluck('advertiser_id')->toArray();
        $accountDiff = array_diff($result['data']['advertiser_ids'],$accountArr);
        $insert = [];
        foreach ($accountDiff as $vv){
            $insert[] = [
                'userid'        => $userid,
                'ks_apps_id'    => $appId,
                'advertiser_id' => $vv,
                'created_at'    => date('Y-m-d H:i:s'),
            ];
        }
        if ($insert){
            KsAccountsModel::insert($insert);
        }

        die('授权成功');
    }

    /**
     * 【报表数据】刷新token--定时任务--每天上午8点10分
     * php artisan ks_fresh_token
     */
    public static function freshToken()
    {
        $url = 'https://ad.e.kuaishou.com/rest/openapi/oauth2/authorize/refresh_token';
        $app = KsAppsModel::get();
        foreach ($app as $v){

            if (time() > $v->refresh_expires_in) continue;

            #{2}更新token
            $param['app_id']    = $v->app_id;
            $param['secret']    = $v->app_secret;
            $param['refresh_token'] = $v->refresh_token;
            $request = Http::post($url,$param);
            if ($request->getStatusCode() != 200){
                Log::error('【快手-刷新token-1】-- 接口请求失败！'. json_encode($param));
                continue;
            }
            $result = $request->json();
            if (!isset($result['code']) || $result['code'] != 0){
                Log::error('【快手-刷新token-2】-- 接口返回错误！'. json_encode($result));
                continue;
            }
            $v->access_token = $result['data']['access_token'];
            $v->expires_in   = $result['data']['access_token_expires_in'] + time();
            $v->refresh_token       = $result['data']['refresh_token'];
            $v->refresh_expires_in  = $result['data']['refresh_token_expires_in'] + time();
            $v->refresh_end_time    = date('Y-m-d H:i:s',$v->refresh_expires_in);
            $v->save();

            #{3}更新账户表
            $accountArr  = KsAccountsModel::pluck('advertiser_id')->toArray();
            $accountDiff = array_diff($result['data']['advertiser_ids'],$accountArr);
            $insert = [];
            foreach ($accountDiff as $vv){
                $insert[] = [
                    'ks_apps_id'    => $v->id,
                    'advertiser_id' => $vv,
                    'created_at'    => date('Y-m-d H:i:s'),
                ];
            }
            if ($insert){
                KsAccountsModel::insert($insert);
            }
        }
        die('OVER');
    }

    /**
     * 【报表数据】拉取广告主报表数据--当天实时更新
     * php artisan ks_report_advertiser
     */
    public function advertiser(){
        $day = date('Y-m-d');
        $this->report($day);
    }
    /**
     * 【报表数据】拉取广告主报表数据--历史数据
     * php artisan ks_report_advertiser_old
     */
    public function advertiserOld(){
        $day = date('Y-m-d',strtotime('-1 day'));
        $this->report($day);
    }

    //报表数据公共部分
    protected function report($day){
        #{1}获取账户列表
        $time   = time();
        $url    = 'https://ad.e.kuaishou.com/rest/openapi/v1/report/account_report';
        $appIds = KsAppsModel::where('expires_in','<',$time)->pluck('app_id')->toArray();
        if ($appIds){
            Log::error('【wzx-快手-拉取报表数据-1】-- 有应用token过期！app_id:'. json_encode($appIds));
        }
        $accounts = KsAccountsModel::from('ks_accounts as a')->leftJoin('ks_apps as b','a.ks_apps_id','=','b.id')
            ->select('a.advertiser_id','b.access_token')
            ->where('b.expires_in','>',$time)
            ->get();

        #{2}获取账户列表
        $insert = [];
        foreach ($accounts as $v){
            $param['advertiser_id'] = $v->advertiser_id;
            $param['start_date']    = $day;
            $param['end_date']      = $day;
            $param['page_size']     = 2000;
            $request = Http::withHeaders(['Access-Token'=>$v->access_token])->post($url,$param);
            if ($request->getStatusCode() != 200){
                Log::error('【wzx-快手-拉取广告主报表数据-2】-- 接口请求失败！'. json_encode($param));
                continue;
            }
            $result = $request->json();
            if (!isset($result['code']) || $result['code'] != 0){
                Log::error('【wzx-快手-拉取广告主报表数据-3】-- 接口返回错误！'. json_encode($result));
                continue;
            }
            $charge   = $result['data']['details'][0]['charge'] ?? 0;       //消耗
            $eventPay = $result['data']['details'][0]['event_pay'] ?? 0;    //支付次数
            if ($charge == 0 && $eventPay == 0){
                continue;
            }
            $data = KsAdvertiserReportModel::reportField($result['data']['details'][0]);
            $data['advertiser_id'] = $v->advertiser_id;
            $insert[] = $data;
        }
        if ($insert){
            KsAdvertiserReportModel::where('date',$day)->delete();
            KsAdvertiserReportModel::insert($insert);
        }
    }




    //快手CID获取========================================================================================================
    /**
     * 【CID-获取CID】获取快手的click_id(call_back)--拼多多
    */
    public function getClickId(Request $request)
    {
        #{1}字段验证
        $createData['pid']        = $request->get('pid','');
        $createData['good_id']    = $request->get('good_id','');
        $createData['click_id']   = $request->get('click_id') ? $request->get('click_id') : '';
        $createData['web_custom'] = $request->get('web_custom')??'';
        $createData['account_id'] = $request->get('account_id','') ?: '';
        $createData['page_id'] = $request->get('page_id',0) ?: 0;
        $createData['click_time'] = time();
        $create = ClickIdsKsModel::create($createData);
        if (!$create){
            Log::error("【快手-pdd--click_id入库失败】参数:".json_encode($createData));
            return ajax_return_error("click_id入库失败");
        }
        if (!isset($createData['click_id']) || empty($createData['click_id'])){
            Log::error("【快手参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id");
        }
    }

    /**
     * 【CID-获取CID】获取快手的click_id(call_back)--京东
     * 【模糊匹配】存redis的list数据类型，key为pid+日期，过期时间14天。
    */
    public function getJdClickId(Request $request)
    {
        #{1}字段验证
        $createData['pid']        = $request->get('pid','');
        $createData['good_id']    = $request->get('good_id','');
        $createData['click_id']   = $request->get('click_id','');
        $createData['account_id'] = $request->get('account_id','') ?: '';
        $createData['click_time'] = time();
        if (!$createData['click_id'] || !$createData['pid']){
            Log::error("【快手-jd--参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id或者pid");
        }
        $create = ClickIdsKsJdModel::create($createData);
        if (!$create){
            Log::error("【快手-jd--click_id入库失败】参数:".json_encode($createData));
            return ajax_return_error("click_id入库失败");
        }

        #{2}写入缓存-redis无序集合,key由 《pid + 点击时间 》组合
        $redisKey   = 'click_id_ks_to_jd_'.$createData['pid'].'_'.date('Y-m-d');
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $createData['click_id'],
            'id'       => $create->id
        ]);
        Redis::lpush($redisKey,$redisValue);
        Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为14天
    }

    /**
     * 【CID-获取CID】获取快手的click_id(call_back)--淘宝
    */
    public function getTbClickId(Request $request)
    {
        #{1}字段验证
        $createData['pid']        = $request->get('pid','');
        $createData['good_id']    = $request->get('good_id','');
        $createData['click_id']   = $request->get('click_id','');
        $createData['account_id'] = $request->get('account_id','') ?: '';
        $createData['click_time'] = time();
        $create = ClickIdsKsTbModel::create($createData);
        if (!$create){
            Log::error("【快手-tb--click_id入库失败】参数:".json_encode($createData));
            return ajax_return_error("click_id入库失败");
        }
        if (!isset($createData['click_id']) || empty($createData['click_id'])){
            Log::error("【快手-tb--参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id");
        }

        #{2}写入缓存-redis无序集合,key由 《pid + 点击时间 》组合
        $redisKey   = 'click_id_ks_to_tb_'.$createData['pid'].'_'.$createData['click_time'];
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $createData['click_id'],
            'id'       => $create->id
        ]);
        Redis::sadd($redisKey,$redisValue);
        Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为14天
    }


    //快手数据上报========================================================================================================
    /**
     * 【CID-数据上报】快手-京东订单上报
     * php artisan jd_to_ks_track
     * 2分钟执行一次
     */
    public static function JdToKsTrack(){
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_jd_to_ks';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            $va['id']        = $value['id'];
            $va['click_id']  = $value['click_id'];
            $va['click_ids'] = $value['click_ids'];
            $va['order_amount'] = floatval($value['payment_amount']);
            Log::info('【wzx快手上报京东订单--数据上报】【2】--'.json_encode($value));
            ClickIdsKsModel::track($va,3);
        }
    }

    /**
     * 【CID-数据上报】快手-淘宝订单上报
     */
    public function KsToTbTrack(){
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_ks_to_tb';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            $va['id']        = $value['id'];
            $va['click_id']  = $value['click_id'];
            $va['click_ids'] = $value['click_ids'];
            $va['order_amount'] = floatval($value['payment_amount']);
            Log::info('【wzx快手上报淘宝订单--数据上报】【2】--'.json_encode($value));
            ClickIdsKsModel::track($va,1);
        }
    }


    /**
     * 【CID-数据上报】快手-拼多多退款上报
     * php artisan pdd_to_ks_refund
     * 2分钟执行一次
     */
    public static function pddToKsRefund()
    {
        $start_time = strtotime("-1 hour");
        $goodsIds   = PddPageLinkModel::pluck('good_id')->toArray();
        $data = PddOrderListModel::whereIn('goods_id',$goodsIds)
            ->where("order_modify_at",">",$start_time)
            ->where("status",1)
            ->where("status_refund",0)
            ->where("order_pay_time",'>',0)
            ->where("click_id",'<>','')
            ->where("pdd_order_status",4)
            ->get();

        foreach($data as $key => $value){
            switch ($value['platform']){
                case 4:#快手
                    ClickIdsKsModel::trackRefund($value,2,'拼多多');
                    break;
            }
        }
        die('OVER');
    }

    //手动测试===========================================================================================================
    /**
     * 快手手动上报拼多多下单行为
     * @param {oid} 订单id
    */
    public function trackHandle(Request $request)
    {
        $oid = $request->get('oid');
        if (!$oid){
            return ajax_return_error('缺少参数');
        }
        $order = PddOrderListModel::find($oid);
        if (!$order->click_id){
            return ajax_return_error('没有click_id');
        }
        ClickIdsKsModel::track($order,2);
        die('OVER');
    }

    /**
     * 快手手动上报拼多多退款行为
     * @param {oid} 订单id
    */
    public function trackRefundHandle(Request $request)
    {
        $oid = $request->get('oid');
        if (!$oid){
            return ajax_return_error('缺少参数');
        }
        $order = PddOrderListModel::find($oid);
        if (!$order->click_id){
            return ajax_return_error('没有click_id');
        }
        ClickIdsKsModel::trackRefund($order,2,'拼多多');
        die('OVER');
    }
}
