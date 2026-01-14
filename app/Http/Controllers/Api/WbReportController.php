<?php

namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\WbAppsModel;
use App\Models\WbPlanModel;
use App\Models\WbPlanReportModel;
use App\Models\WbReportModel;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * Class WbReportController
 * @package App\Http\Controllers\Api
 * 微博消耗拉取
 */
class WbReportController extends Controller{

    /**
     * 拉取微博消耗数据-历史
     */
    public function historyData(){
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $wbList = WbAppsModel::where("history_data",0)->where("app_number","<>",'')->get()->toarray();
        $startTime = date("Y-m-d",strtotime("-2 months"));
        $endTime = date("Y-m-d",time());
        $this->wbInsights($wbList,$startTime,$endTime,1);

    }

    /**
     * 微博当天数据拉取
     */
    public function wbReportDay(){
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $wbList = WbAppsModel::get()->where("app_number","<>",'')->where("status",1)->toarray();
        $startTime = date("Y-m-d",strtotime("-2 days"));
        $endTime = date("Y-m-d",time());
        $this->wbInsights($wbList,$startTime,$endTime);
    }

    /**
     * 微博计划主体拉取-历史
     */
    public function wbPlanHistoryData(){
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $wbList = WbAppsModel::get()->where("app_number","<>",'')->toarray();
        $startTime = date("Y-m-d",strtotime("-5 months"));
        $endTime = date("Y-m-d",time());
        $this->wbGetPlanData($wbList,$startTime,$endTime);
    }
    /**
     * 微博计划主体拉取-实时
     */
    public function wbPlanRealData(){
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $wbList = WbAppsModel::get()->where("app_number","<>",'')->toarray();
        $startTime = date("Y-m-d",strtotime("-2 days"));
        $endTime = date("Y-m-d",time());
        #$startTime = "2023-02-18";
        #$endTime = "2023-03-01";
        $this->wbGetPlanData($wbList,$startTime,$endTime);
    }

    /**
     * 微博计划消耗拉取-历史
     */
    public function wbPlanReportData(){
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $wbList = WbAppsModel::get()->where("app_number","<>",'')->toarray();
        $startTime = date("Y-m-d",strtotime("-2 months"));
        $endTime = date("Y-m-d",time());
        $this->wbGetPlanReportData($wbList,$startTime,$endTime);
    }

    /**
     * 微博计划消耗拉取-实时
     */
    public function wbPlanRealReportData(){
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $wbList = WbAppsModel::get()->where("app_number","<>",'')->toarray();
        $startTime = date("Y-m-d",strtotime("-3 days"));
        $endTime = date("Y-m-d",time());
        $this->wbGetPlanReportData($wbList,$startTime,$endTime);
    }
    //============================调用方法================

    /**
     * 微博计划消耗拉取
     */
    public function wbGetPlanReportData($wbList,$startTime,$endTime){
        if (!$wbList) return '';
        foreach($wbList as $key => $value){
            $accessToken = WbAppsModel::getToken($value['id']);
            try {
                $page = 1;
                do{
                    $url = "https://api.biz.weibo.com/v3/report/effect/get_ad_data";
                    $param['headers'] = [
                        'Authorization' => 'Bearer '.$accessToken,
                        'Accept'        => 'application/json,application/text+gw2.0'
                    ];
                    $param['query'] = [
                        'start_date' => $startTime,
                        'end_date' => $endTime,
                        'group_by' => "date",
                        'order_type' => "desc",
                        'page' => $page,
                        'page_size' => 20,
                        #"fields" => "pv,ecpm,consume,bhv,ctr,acpe,traffic_bhv,traffic_bhv_rate,traffic_bhv_cost,transform,transform_cost",
                        "fields" => "pv,ecpm,consume,bhv,ctr,acpe,traffic_bhv,traffic_bhv_rate,traffic_bhv_cost,transform,transform_cost,bhv_70000001,bhv_70000001_cost,bhv_70000004,bhv_70000004_cost,first_time_pay,first_time_pay_cost,bhv_70000005,bhv_70000005_cost,tansfer_cost_firstday,tansfer_cost_sevenday,tansfer_cost_firstday_roi,tansfer_cost_sevenday_roi,bhv_70000003,bhv_70000003_cost,bhv_70000006,bhv_70000006_cost,landpage_transform,landpage_transform_cost,booking_transform,booking_transform_cost,bhv_71000001,bhv_71000001_cost,nat_71000009,bhv_71000002,bhv_71000003,bhv_71000004,bhv_71000007,push_button,bhv_71000005,bhv_71000024,bhv_71000025,bhv_71000026,bhv_71000027,bhv_71000029,bhv_71000030,bhv_71000028,bhv_71000028_gmv,bhv_71000028_roi,bhv_71000028_order,bhv_71000028_order_cost,bhv_71000018,bhv_71000018_cost,bhv_71000016,bhv_71000016_cost,bhv_71000017,bhv_71000017_cost,wechat_cost,social_bhv,social_bhv_rate,social_bhv_cost,bhv_14000003,bhv_14000005,bhv_14000098,bhv_14000045,bhv_21000001,bhv_21000002,bhv_21000003,bhv_21000004,bhv_14000008,bhv_14000008_rate,bhv_14000008_cost,total_play_cnt,bhv_80000001,bhv_80000001_cost,average_play_percentage,average_play_time,bhv_50000004,bhv_50000001,bhv_14000015,qs,neg_index",
                    ];

                    $request = (new \GuzzleHttp\Client())->get($url, $param);
                    if ($request->getStatusCode() != 200){
                        Log::info("[微博计划消耗拉取失败—1]粉丝通uid:".$value['app_number']);
                    }
                    $requestRes = json_decode($request->getBody()->getContents(), true);
#print_r($requestRes);die;
                    if (isset($requestRes['code']) && $requestRes['code'] != 0){
                        Log::info("[微博计划消耗拉取失败-2]粉丝通uid:".$value['app_number'].",报错信息:".json_encode($requestRes['msg']??'未知'));
                    }

                    $relist = $requestRes['data']['list']??[];
                    foreach($relist as $k => $v){
                        $up_data['acpe'] = $v['acpe']??0;
                        $up_data['account_id'] = $value['app_number'];
                        $up_data['plan_id'] = $v['ad_id'];
                        $up_data['bhv'] = $v['bhv']??0;
                        $up_data['consume'] = $v['consume']??0;
                        $up_data['ctr'] = $v['ctr']??0;
                        $up_data['date'] = $v['date'];
                        $up_data['ecpm'] = $v['ecpm']??0;
                        $up_data['pv'] = $v['pv']??0;
                        $up_data['traffic_bhv'] = $v['traffic_bhv']??0;
                        $up_data['traffic_bhv_cost'] = $v['traffic_bhv_cost']??0;
                        $up_data['traffic_bhv_rate'] = $v['traffic_bhv_rate']??0;
                        $up_data['transform'] = $v['transform']??0;
                        $up_data['transform_cost'] = $v['transform_cost']??0;
                        $up_data['bhv_70000001'] = $v['bhv_70000001']??0;
                        $up_data['bhv_70000001_cost'] = $v['bhv_70000001_cost']??0;
                        $up_data['bhv_70000004'] = $v['bhv_70000004']??0;
                        $up_data['bhv_70000004_cost'] = $v['bhv_70000004_cost']??0;
                        $up_data['first_time_pay'] = $v['first_time_pay']??0;
                        $up_data['first_time_pay_cost'] = $v['first_time_pay_cost']??0;
                        $up_data['bhv_70000005'] = $v['bhv_70000005']??0;
                        $up_data['bhv_70000005_cost'] = $v['bhv_70000005_cost']??0;
                        $up_data['tansfer_cost_firstday'] = $v['tansfer_cost_firstday']??0;
                        $up_data['tansfer_cost_sevenday'] = $v['tansfer_cost_sevenday']??0;
                        $up_data['tansfer_cost_firstday_roi'] = $v['tansfer_cost_firstday_roi']??0;
                        $up_data['tansfer_cost_sevenday_roi'] = $v['tansfer_cost_sevenday_roi']??0;
                        $up_data['bhv_70000003'] = $v['bhv_70000003']??0;
                        $up_data['bhv_70000003_cost'] = $v['bhv_70000003_cost']??0;
                        $up_data['bhv_70000006'] = $v['bhv_70000006']??0;
                        $up_data['bhv_70000006_cost'] = $v['bhv_70000006_cost']??0;
                        $up_data['landpage_transform'] = $v['landpage_transform']??0;
                        $up_data['landpage_transform_cost'] = $v['landpage_transform_cost']??0;
                        $up_data['booking_transform'] = $v['booking_transform']??0;
                        $up_data['booking_transform_cost'] = $v['booking_transform_cost']??0;
                        $up_data['bhv_71000001'] = $v['bhv_71000001']??0;
                        $up_data['bhv_71000001_cost'] = $v['bhv_71000001_cost']??0;
                        $up_data['nat_71000009'] = $v['nat_71000009']??0;
                        $up_data['bhv_71000002'] = $v['bhv_71000002']??0;
                        $up_data['bhv_71000003'] = $v['bhv_71000003']??0;
                        $up_data['bhv_71000004'] = $v['bhv_71000004']??0;
                        $up_data['bhv_71000007'] = $v['bhv_71000007']??0;
                        $up_data['push_button'] = $v['push_button']??0;
                        $up_data['bhv_71000005'] = $v['bhv_71000005']??0;
                        $up_data['bhv_71000024'] = $v['bhv_71000024']??0;
                        $up_data['bhv_71000025'] = $v['bhv_71000025']??0;
                        $up_data['bhv_71000026'] = $v['bhv_71000026']??0;
                        $up_data['bhv_71000027'] = $v['bhv_71000027']??0;
                        $up_data['bhv_71000029'] = $v['bhv_71000029']??0;
                        $up_data['bhv_71000030'] = $v['bhv_71000030']??0;
                        $up_data['bhv_71000028'] = $v['bhv_71000028']??0;
                        $up_data['bhv_71000028_gmv'] = $v['bhv_71000028_gmv']??0;
                        $up_data['bhv_71000028_roi'] = $v['bhv_71000028_roi']??0;
                        $up_data['bhv_71000028_order'] = $v['bhv_71000028_order']??0;
                        $up_data['bhv_71000028_order_cost'] = $v['bhv_71000028_order_cost']??0;
                        $up_data['bhv_71000018'] = $v['bhv_71000018']??0;
                        $up_data['bhv_71000018_cost'] = $v['bhv_71000018_cost']??0;
                        $up_data['bhv_71000016'] = $v['bhv_71000016']??0;
                        $up_data['bhv_71000016_cost'] = $v['bhv_71000016_cost']??0;
                        $up_data['bhv_71000017'] = $v['bhv_71000017']??0;
                        $up_data['bhv_71000017_cost'] = $v['bhv_71000017_cost']??0;
                        $up_data['wechat_cost'] = $v['wechat_cost']??0;
                        $up_data['social_bhv'] = $v['social_bhv']??0;
                        $up_data['social_bhv_rate'] = $v['social_bhv_rate']??0;
                        $up_data['social_bhv_cost'] = $v['social_bhv_cost']??0;
                        $up_data['bhv_14000003'] = $v['bhv_14000003']??0;
                        $up_data['bhv_14000005'] = $v['bhv_14000005']??0;
                        $up_data['bhv_14000098'] = $v['bhv_14000098']??0;
                        $up_data['bhv_14000045'] = $v['bhv_14000045']??0;
                        $up_data['bhv_21000001'] = $v['bhv_21000001']??0;
                        $up_data['bhv_21000002'] = $v['bhv_21000002']??0;
                        $up_data['bhv_21000003'] = $v['bhv_21000003']??0;
                        $up_data['bhv_21000004'] = $v['bhv_21000004']??0;
                        $up_data['bhv_14000008'] = $v['bhv_14000008']??0;
                        $up_data['bhv_14000008_rate'] = $v['bhv_14000008_rate']??0;
                        $up_data['bhv_14000008_cost'] = $v['bhv_14000008_cost']??0;
                        $up_data['total_play_cnt'] = $v['total_play_cnt']??0;
                        $up_data['bhv_80000001'] = $v['bhv_80000001']??0;
                        $up_data['bhv_80000001_cost'] = $v['bhv_80000001_cost']??0;
                        $up_data['average_play_percentage'] = $v['average_play_percentage']??0;
                        $up_data['average_play_time'] = $v['average_play_time']??0;
                        $up_data['bhv_50000004'] = $v['bhv_50000004']??0;
                        $up_data['bhv_50000001'] = $v['bhv_50000001']??0;
                        $up_data['bhv_14000015'] = $v['bhv_14000015']??0;
                        $up_data['qs'] = $v['qs']??0;
                        $up_data['neg_index'] = $v['neg_index']??0;
                        $info = WbPlanReportModel::where("plan_id",$v['ad_id'])->where("date",$v['date'])->first();
                        if (!$info){
                            WbPlanReportModel::create($up_data);
                        }else{
                            WbPlanReportModel::where("plan_id",$v['ad_id'])->where("date",$v['date'])->update($up_data);
                        }
                    }
                    $page++;
                    $pages = $requestRes['data']['pages']??1;
                    usleep(30000);
                }while ($page <= $pages);
            } catch (RequestException $e) {
                $errors = $e->getResponse()->getBody()->getContents();
                Log::info('[微博拉取计划消耗异常]账户id:'. $value['app_number'] .'--'.json_encode($errors));
            }
        }
    }

    /**
     * 微博计划主体拉取
     */
    public function wbGetPlanData($wbList,$startTime,$endTime){
        if (!$wbList) return '';
        $log = '';
        foreach($wbList as $key => $value){
            $accessToken = WbAppsModel::getToken($value['id']);
            try {
                $page = 1;
                do{
                    $url = "https://api.biz.weibo.com/v3/ads";
                    $param['headers'] = [
                        'Authorization' => 'Bearer '.$accessToken,
                        'Accept'        => 'application/json,application/text+gw2.0'
                    ];
                    $param['query'] = [
                        'ad_start_time' => $startTime,
                        'ad_end_time' => $endTime,
                        'page' => $page,
                        'page_size' => 20,
                    ];
                    $request = (new \GuzzleHttp\Client())->get($url, $param);
                    if ($request->getStatusCode() != 200){
                        Log::info("[微博主体拉取失败—1]粉丝通uid:".$value['app_number']);
                    }
                    $requestRes = json_decode($request->getBody()->getContents(), true);
                    if (isset($requestRes['code'])){
                        Log::info("[微博主体拉取失败-2]粉丝通uid:".$value['app_number'].",报错信息:".$requestRes['msg']??'未知');
                    }
                    #print_r($requestRes);
                    $relist = $requestRes['list']??[];
                    foreach($relist as $k => $v){
                        $up_data['customer_id'] = $v['customer_id'];
                        $up_data['customer_name'] = $value['account_name'];
                        $up_data['campaign_id'] = $v['campaign_id'];#广告系列id
                        $up_data['plan_id'] = $v['id'];#广告计划id
                        $up_data['name'] = $v['name'];
                        $up_data['create_time'] = $v['created_at'];

                        $up_data['objective'] = $v['objective']??'';
                        $up_data['guaranteed_delivery'] = $v['guaranteed_delivery']??0;
                        $up_data['daily_budget'] = $v['daily_budget']??0;
                        $up_data['reverse_daily_budget'] = $v['reverse_daily_budget']??0;
                        $up_data['delivery_type'] = $v['delivery_type']??0;
                        $up_data['delivery_speed'] = $v['delivery_speed']??0;
                        $up_data['is_autobid'] = $v['is_autobid']??0;
                        $up_data['bid_amount'] = $v['bid_amount']??0;
                        $up_data['ocpx_bid_amount'] = $v['ocpx_bid_amount']??0;
                        $up_data['reverse_ocpx_bid_amount_date'] = $v['reverse_ocpx_bid_amount_date']??'';
                        $up_data['billing_type'] = $v['billing_type']??0;
                        $up_data['optimization_goal'] = $v['optimization_goal']??'';
                        $up_data['transform_goal'] = $v['transform_goal']??'';
                        $up_data['ocpx_optimization_goal'] = $v['ocpx_optimization_goal']??'';

                        $up_data['subject_id'] = $v['subject']['id']??0;
                        $up_data['subject_obj_url'] = $v['subject']['obj_url']??'';
                        $up_data['subject_obj_url_extend_id'] = $v['subject']['obj_url_extend_id']??'';
                        $up_data['subject_obj_url_extend_type'] = $v['subject']['obj_url_extend_type']??'';
                        $up_data['subject_obj_type'] = $v['subject']['obj_type']??'';
                        $up_data['subject_obj_url_type'] = $v['subject']['obj_url_type']??'';
                        $up_data['subject_app_type'] = $v['subject']['app_type']??'';
                        $up_data['subject_app_id'] = $v['subject']['app_id']??'';
                        $up_data['subject_shop_product_id'] = $v['subject']['shop_product_id']??'';
                        $up_data['subject_is_app_store_direct'] = $v['subject']['is_app_store_direct']??0;
                        $up_data['subject_url_h5'] = $v['subject']['url_h5']??'';
                        $up_data['subject_app_wm'] = $v['subject']['app_wm']??'';
                        $up_data['subject_direct_url'] = $v['subject']['direct_url']??'';
                        $up_data['subject_universe_url'] = $v['subject']['universe_url']??'';
                        $up_data['subject_download_url'] = $v['subject']['download_url']??'';
                        $up_data['subject_is_direct'] = $v['subject']['is_direct']??0;
                        $up_data['subject_app_call_type'] = $v['subject']['app_call_type']??'';
                        $up_data['subject_direct_type'] = $v['subject']['direct_type']??'';
                        $up_data['subject_convert_monitor_type'] = $v['subject']['convert_monitor_type']??'';
                        $up_data['subject_collect_type'] = $v['subject']['collect_type']??'';
                        $up_data['subject_sdk_monitor_id'] = $v['subject']['sdk_monitor_id']??'';
                        $up_data['subject_monitor_api'] = $v['subject']['monitor_api']??'';
                        $up_data['subject_monitor_api_extend'] = isset($v['subject']['monitor_api_extend'])?json_encode($v['subject']['monitor_api_extend']):'';
                        $up_data['subject_created_at'] = $v['subject']['created_at']??'';
                        $up_data['subject_updated_at'] = $v['subject']['updated_at']??'';
                        $up_data['subject_follow_target'] = $v['subject']['follow_target']??'';
                        $up_data['subject_data_version'] = $v['subject']['data_version']??'';
                        $up_data['subject_topic_name'] = $v['subject']['topic_name']??'';

                        $info = WbPlanModel::where("plan_id",$v['id'])->first();
                        #print_r($up_data);die;
                        if ($info){
                            WbPlanModel::where("plan_id",$v['id'])->update($up_data);
                        }else{
                            WbPlanModel::create($up_data);
                        }
                    }

                    $page++;
                    $pages = $requestRes['page_total']??1;
                    usleep(30000);
                }while ($page <= $pages);
            } catch (RequestException $e) {
                $errors = $e->getResponse()->getBody()->getContents();
                Log::info('[微博拉取主体异常]账户id:'. $value['app_number'] .'--'.json_encode($errors));
            }
        }
    }

    /**
     * @param $wbList
     * @param $startTime
     * @param $endTime
     * @param int $history 是否是历史数据 0不是 1是
     */
    public function wbInsights($wbList,$startTime,$endTime,$history = 0){
        if (!$wbList) return '';
        foreach($wbList as $key => $value){
            try{
                $page = 1;
                do {
                    $url = "https://api.biz.weibo.com/v3/insights/effect";
                    $accessToken = WbAppsModel::getToken($value['id']);
                    $param['headers'] = [
                        'Authorization' => 'Bearer '.$accessToken,
                        'Accept'        => 'application/json,application/text+gw2.0'
                    ];
                    $param['query'] = [
                        'data' => json_encode([
                            'time_interval' => [$startTime,$endTime],
                            'granularity' => ['date'],
                            'page' => $page,
                            'rows' => 20,
                            'field' => ["pv","ecpm","consume","bhv","ctr","acpe","traffic_bhv","traffic_bhv_rate","traffic_bhv_cost","transform","transform_cost","bhv_70000001","bhv_70000001_cost","bhv_70000004","bhv_70000004_cost","first_time_pay","first_time_pay_cost","bhv_70000005","bhv_70000005_cost","tansfer_cost_firstday","tansfer_cost_sevenday","tansfer_cost_firstday_roi","tansfer_cost_sevenday_roi","bhv_70000003","bhv_70000003_cost","bhv_70000006","bhv_70000006_cost","bhv_70000002","bhv_70000002_cost","landpage_transform","landpage_transform_cost","booking_transform","booking_transform_cost","bhv_71000001","bhv_71000001_cost","nat_71000009","bhv_71000002","bhv_71000003","bhv_71000004","bhv_71000007","push_button","bhv_71000005","bhv_71000024","bhv_71000025","bhv_71000026","bhv_71000027","bhv_71000029","bhv_71000030","bhv_71000028","bhv_71000028_gmv","bhv_71000028_roi","bhv_71000028_order","bhv_71000028_order_cost","bhv_71000018","bhv_71000018_cost","bhv_71000016","bhv_71000016_cost","bhv_71000017","bhv_71000017_cost","wechat_cost","social_bhv","social_bhv_rate","social_bhv_cost","bhv_14000003","bhv_14000005","bhv_14000098","bhv_14000045","bhv_21000001","bhv_21000002","bhv_21000003","bhv_21000004","bhv_14000008","bhv_14000008_rate","bhv_14000008_cost","total_play_cnt","bhv_80000001","bhv_80000001_cost","average_play_percentage","average_play_time","bhv_50000004","bhv_50000001","bhv_14000015","qs","neg_index"],
                            'order_by' => ['date'],
                            'order_mode' => 'desc'
                        ]),
                    ];
                    $request = (new \GuzzleHttp\Client())->get($url, $param);
                    if ($request->getStatusCode() != 200){
                        Log::info("[微博消耗拉取失败]粉丝通uid:".$value['app_number']);
                    }
                    $requestRes = json_decode($request->getBody()->getContents(), true);

                    if (isset($requestRes['code'])){
                        Log::info("[微博消耗拉取失败]粉丝通uid:".$value['app_number'].",报错信息:".$requestRes['msg']??'未知');
                    }
                    #处理数据
                    $relist = $requestRes['list']??[];
                    foreach($relist as $k => $v){
                        $in_data['account_id'] = $where['account_id'] = $value['app_number'];
                        $in_data['date'] = $where['date'] = $v['date'];
                        $in_data['pv'] = $v['pv']??0;
                        $in_data['ecpm'] = $v['ecpm']??0;
                        $in_data['consume'] = $v['consume']??0;
                        $in_data['bhv'] = $v['bhv']??0;
                        $in_data['ctr'] = $v['ctr']??0;
                        $in_data['acpe'] = $v['acpe']??0;
                        $in_data['traffic_bhv'] = $v['traffic_bhv']??0;
                        $in_data['traffic_bhv_rate'] = $v['traffic_bhv_rate']??0;
                        $in_data['traffic_bhv_cost'] = $v['traffic_bhv_cost']??0;
                        $in_data['transform'] = $v['transform']??0;
                        $in_data['transform_cost'] = $v['transform_cost']??0;
                        $in_data['bhv_70000001'] = $v['bhv_70000001']??0;
                        $in_data['bhv_70000001_cost'] = $v['bhv_70000001_cost']??0;
                        $in_data['bhv_70000004'] = $v['bhv_70000004']??0;
                        $in_data['bhv_70000004_cost'] = $v['bhv_70000004_cost']??0;
                        $in_data['first_time_pay'] = $v['first_time_pay']??0;
                        $in_data['first_time_pay_cost'] = $v['first_time_pay_cost']??0;
                        $in_data['bhv_70000005'] = $v['bhv_70000005']??0;
                        $in_data['bhv_70000005_cost'] = $v['bhv_70000005_cost']??0;
                        $in_data['tansfer_cost_firstday'] = $v['tansfer_cost_firstday']??0;
                        $in_data['tansfer_cost_sevenday'] = $v['tansfer_cost_sevenday']??0;
                        $in_data['tansfer_cost_firstday_roi'] = $v['tansfer_cost_firstday_roi']??0;
                        $in_data['tansfer_cost_sevenday_roi'] = $v['tansfer_cost_sevenday_roi']??0;
                        $in_data['bhv_70000003'] = $v['bhv_70000003']??0;
                        $in_data['bhv_70000003_cost'] = $v['bhv_70000003_cost']??0;
                        $in_data['bhv_70000006'] = $v['bhv_70000006']??0;
                        $in_data['bhv_70000006_cost'] = $v['bhv_70000006_cost']??0;
                        $in_data['bhv_70000002'] = $v['bhv_70000002']??0;
                        $in_data['bhv_70000002_cost'] = $v['bhv_70000002_cost']??0;
                        $in_data['landpage_transform'] = $v['landpage_transform']??0;
                        $in_data['landpage_transform_cost'] = $v['landpage_transform_cost']??0;
                        $in_data['booking_transform'] = $v['booking_transform']??0;
                        $in_data['booking_transform_cost'] = $v['booking_transform_cost']??0;
                        $in_data['bhv_71000001'] = $v['bhv_71000001']??0;
                        $in_data['bhv_71000001_cost'] = $v['bhv_71000001_cost']??0;
                        $in_data['nat_71000009'] = $v['nat_71000009']??0;
                        $in_data['bhv_71000002'] = $v['bhv_71000002']??0;
                        $in_data['bhv_71000003'] = $v['bhv_71000003']??0;
                        $in_data['bhv_71000004'] = $v['bhv_71000004']??0;
                        $in_data['bhv_71000007'] = $v['bhv_71000007']??0;
                        $in_data['push_button'] = $v['push_button']??0;
                        $in_data['bhv_71000005'] = $v['bhv_71000005']??0;
                        $in_data['bhv_71000024'] = $v['bhv_71000024']??0;
                        $in_data['bhv_71000025'] = $v['bhv_71000025']??0;
                        $in_data['bhv_71000026'] = $v['bhv_71000026']??0;
                        $in_data['bhv_71000027'] = $v['bhv_71000027']??0;
                        $in_data['bhv_71000029'] = $v['bhv_71000029']??0;
                        $in_data['bhv_71000030'] = $v['bhv_71000030']??0;
                        $in_data['bhv_71000028'] = $v['bhv_71000028']??0;
                        $in_data['bhv_71000028_gmv'] = $v['bhv_71000028_gmv']??0;
                        $in_data['bhv_71000028_roi'] = $v['bhv_71000028_roi']??0;
                        $in_data['bhv_71000028_order'] = $v['bhv_71000028_order']??0;
                        $in_data['bhv_71000028_order_cost'] = $v['bhv_71000028_order_cost']??0;
                        $in_data['bhv_71000018'] = $v['bhv_71000018']??0;
                        $in_data['bhv_71000018_cost'] = $v['bhv_71000018_cost']??0;
                        $in_data['bhv_71000016'] = $v['bhv_71000016']??0;
                        $in_data['bhv_71000016_cost'] = $v['bhv_71000016_cost']??0;
                        $in_data['bhv_71000017'] = $v['bhv_71000017']??0;
                        $in_data['bhv_71000017_cost'] = $v['bhv_71000017_cost']??0;
                        $in_data['wechat_cost'] = $v['wechat_cost']??0;
                        $in_data['social_bhv'] = $v['social_bhv']??0;
                        $in_data['social_bhv_rate'] = $v['social_bhv_rate']??0;
                        $in_data['social_bhv_cost'] = $v['social_bhv_cost']??0;
                        $in_data['bhv_14000003'] = $v['bhv_14000003']??0;
                        $in_data['bhv_14000005'] = $v['bhv_14000005']??0;
                        $in_data['bhv_14000098'] = $v['bhv_14000098']??0;
                        $in_data['bhv_14000045'] = $v['bhv_14000045']??0;
                        $in_data['bhv_21000001'] = $v['bhv_21000001']??0;
                        $in_data['bhv_21000002'] = $v['bhv_21000002']??0;
                        $in_data['bhv_21000003'] = $v['bhv_21000003']??0;
                        $in_data['bhv_21000004'] = $v['bhv_21000004']??0;
                        $in_data['bhv_14000008'] = $v['bhv_14000008']??0;
                        $in_data['bhv_14000008_rate'] = $v['bhv_14000008_rate']??0;
                        $in_data['bhv_14000008_cost'] = $v['bhv_14000008_cost']??0;
                        $in_data['total_play_cnt'] = $v['total_play_cnt']??0;
                        $in_data['bhv_80000001'] = $v['bhv_80000001']??0;
                        $in_data['bhv_80000001_cost'] = $v['bhv_80000001_cost']??0;
                        $in_data['average_play_percentage'] = $v['average_play_percentage']??0;
                        $in_data['average_play_time'] = $v['average_play_time']??0;
                        $in_data['bhv_50000004'] = $v['bhv_50000004']??0;
                        $in_data['bhv_50000001'] = $v['bhv_50000001']??0;
                        $in_data['bhv_14000015'] = $v['bhv_14000015']??0;
                        $in_data['qs'] = $v['qs']??0;
                        $in_data['neg_index'] = $v['neg_index']??0;

                        $wbReport = WbReportModel::where($where)->first();
                        if ($wbReport){
                            WbReportModel::where("id",$wbReport['id'])->update($in_data);
                            var_dump("[微博消耗拉取] 粉丝通:".$value['app_number'].',数据时间:'.$v['date']."修改成功");
                        }else{
                            WbReportModel::create($in_data);
                            var_dump("[微博消耗拉取] 粉丝通:".$value['app_number'].',数据时间:'.$v['date'].",写入成功");
                        }
                    }

                    $page++;
                    $pages = $requestRes['pages']??1;
                    usleep(30000);
                } while ($page <= $pages);
                if ($history == 1){
                    WbAppsModel::where("id",$value['id'])->update(['history_data'=>1]);
                }
            } catch (RequestException $e) {
                $errors = $e->getResponse()->getBody()->getContents();
                var_dump('代码异常--'.$value['app_number']);
                Log::info('[微博拉取数据]账户id:'. $value['app_number'] .'--'.json_encode($errors));
            }
        }
    }
}
