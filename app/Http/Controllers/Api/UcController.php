<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Common\Utils;
use App\Http\Controllers\Controller;
use App\Models\JdOrderListModel;
use App\Models\JdUcClickIdsModel;
use App\Models\JdWbClickIdsModel;
use App\Models\TbOrderListModel;
use App\Models\UcClickIdsModel;
use App\Models\UcTrackRecordModel;
use App\Models\WbAppsModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;

class UcController extends Controller
{
    public function test(Request $request)
    {

    }


    /**
     * 获取uc的click_id
     * @param {pid}
     * @param {good_id}     商品id
     * @param {click_id}
     * @param {app_id}      应用表主键id
     */
    public function getMarkId(Request $request)
    {
        #{1}字段验证
        $requestData = $request->only('pid','good_id','uctrackid','uc_app_id','link');
        $data = [
            #'pid'       => 'required',
            #'good_id'   => 'required',
            #'uctrackid' => 'required',
            #'uc_app_id' => 'required',
            'link'      => 'required',
        ];
        $validate = Validator::make($requestData,$data);
        if ($validate->fails()) {
            Log::error("【uc参数验证失败】参数:".json_encode($requestData));
            return ajax_return_error((string)Utils::getError($validate->errors()->all(),0,''));
        }

        #{2}数据入库
        $createData['pid']       = $requestData['pid']          ?? '';
        $createData['good_id']   = $requestData['good_id']      ?? '';
        $createData['click_id']  = $requestData['uctrackid']    ?? '';
        $createData['uc_app_id'] = $requestData['uc_app_id']    ?? 0;
        $createData['link']      = $requestData['link'];
        $createData['click_time'] = time();
        $create = UcClickIdsModel::create($createData);
        if (!$create){
            Log::error("【uc--click_id入库失败】参数:".json_encode($createData));
            return ajax_return_error("click_id入库失败");
        }
        if (!isset($requestData['uctrackid']) || empty($requestData['uctrackid'])){
            Log::error("【uc参数缺少uctrackid】参数:".json_encode($createData));
            return ajax_return_error("没有uctrackid");
        }

        #{3}写入缓存-redis无序集合,key由 《pid + 点击时间 》组合
        $redisKey   = 'uc_'.$createData['pid'] . '_' . $createData['click_time'];
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $requestData['uctrackid'],
            'id'       => $create->id,
            'uc_app_id'=> $createData['uc_app_id'],
        ]);
        Redis::sadd($redisKey,$redisValue);
        Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为14天

        #{4}回传点击，行为码51
        $url = config('param.uc.pre_api_url') . '/callback/webapi';
        $param['query'] = http_build_query([
            'link' => $createData['link'],
            'event_type' => '51'
        ]);
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【uc-上报点击线索-1】-- 接口请求失败！'. json_encode($param));
            return ajax_return_error("接口请求失败");
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['status']) || $requestRes['status'] != 0){
            Log::error('【uc-上报点击线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));
            return ajax_return_error("接口请求返回错误");
        }
        UcClickIdsModel::where('id',$create->id)->update(['is_track'=>1]);
        return ajax_return_ok('ok');
    }

    //手动上报下单线索--1022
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
        $value = $value->toArray();

        #{2}请求uc接口，上报线索数据
        $url   = config('param.uc.pre_api_url') . '/callback/webapi';
        $param['query'] = http_build_query([
            'link' =>  $value['uc_link'],
            'event_type' => 1022,
            'event_time' => $value['order_pay_time'] . '000',
            'item_price' => floatval($value['item_price']),
            'money'      => floatval($value['payment_amount']),
            'quantity_of_item' => intval($value['quantity_of_item']),
            'category'   => $value['category'],
            'service_provider' => '掌上无限',
        ]);
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            return ajax_return_error('【uc-上报线索-1】-- 接口请求失败！',['请求参数'=>$param]);
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['status']) || $requestRes['status'] != 0){

            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '请求结果:'. json_encode($requestRes) . '请求参数:'.json_encode($param);
            UcTrackRecordModel::create($trackRecord);
            return ajax_return_error(
                '【uc-上报线索-2】-- 接口请求返回错误！',
                [
                    '请求参数'=>$param,
                    '请求结果'=>$requestRes,
                ]
            );
        }

        #上报成功则更新数据库
        TbOrderListModel::where('order_id',$value['order_id'])->update(['status'=>1]);
        $trackRecord['order_list_id'] = $value['id'];
        $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
        $trackRecord['status'] = 1;
        UcTrackRecordModel::create($trackRecord);
        return ajax_return_ok('【uc-上报线索-3】-- 接口请求成功！', ['请求结果'=>$requestRes]);
    }

    //京东==========================================================================================================

    /**
     * 京东-阿里汇川-上报
     */
    public function getJdToUcMarkId(Request $request){
        #{1}字段验证
        $requestData = $request->only('good_id','uctrackid','short_url','link','pid');
        $data = [
            'link'      => 'required',
        ];
        $validate = Validator::make($requestData,$data);
        if ($validate->fails()) {
            Log::error("【uc参数验证失败】参数:".json_encode($requestData));
            return ajax_return_error((string)Utils::getError($validate->errors()->all(),0,''));
        }

        #{2}数据入库
        $createData['good_id']   = $requestData['good_id']      ?? '';
        $createData['click_id']  = $requestData['uctrackid']    ?? '';
        $createData['uc_app_id'] = $requestData['uc_app_id']    ?? 0;
        $createData['short_url'] = $requestData['short_url']    ?? '';
        $createData['link']      = $requestData['link'];
        $createData['pid']      = $requestData['pid'];
        $createData['click_time'] = time();
        $create = JdUcClickIdsModel::create($createData);
        if (!$create){
            Log::error("【uc--click_id入库失败】参数:".json_encode($createData));
            return ajax_return_error("click_id入库失败");
        }
        if (!isset($requestData['uctrackid']) || empty($requestData['uctrackid'])){
            Log::error("【uc参数缺少uctrackid】参数:".json_encode($createData));
            return ajax_return_error("没有uctrackid");
        }

        #{3}写入缓存-redis列表,key由 《mark_id_uc_to_jd_(pid) 》组合
        $redisKey   = 'mark_id_uc_to_jd_'.$createData['pid'];
        $redisValue = json_encode([     #数组顺序不能变，不然redis无法销毁
            'click_id' => $requestData['uctrackid'],
            'id'       => $create->id,
            'uc_app_id'=> $createData['uc_app_id'],
        ]);
        Redis::LPush($redisKey,$redisValue);
        #Redis::expire($redisKey,3600 * 24 * 14 );   #设置click_id过期时间为14天

        #{4}回传点击，行为码51
        $url = config('param.uc.pre_api_url') . '/callback/webapi';
        $param['query'] = http_build_query([
            'link' => $createData['link'],
            'event_type' => '51'
        ]);
        $request = (new \GuzzleHttp\Client())->get($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【uc-上报点击线索-1】-- 接口请求失败！'. json_encode($param));
            return ajax_return_error("接口请求失败");
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['status']) || $requestRes['status'] != 0){
            Log::error('【uc-上报点击线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));
            return ajax_return_error("接口请求返回错误");
        }
        JdUcClickIdsModel::where('id',$create->id)->update(['is_track'=>1]);
        return ajax_return_ok('ok');
    }

    /**
     * 京东-阿里汇川-订单上报
     */
    public function JdToUcTrack(){
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_jd_to_uc';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            #请求UC接口，上报线索数据
            $url   = config('param.uc.pre_api_url') . '/callback/webapi';
            $param['query'] = http_build_query([
                'link' => $value['uc_link'],
                'event_type' => 1022,#转化类型，如 11：下单购买
                'event_time' => $value['order_time'] . '000',#转化（付款）时间，自 1970 年起的毫秒数
                'item_price' => floatval($value['price']),#商品单价 单位：元
                'money'      => floatval($value['payment_amount']),#商品付款金额 单位：元
                'quantity_of_item' => intval($value['sku_num']),#商品数量
                'category'   => $value['cid1_name'].'/'.$value['cid2_name'].'/'.$value['cid3_name'],#类目名称
                'service_provider' => '掌上无限',#服务商名称
            ]);

            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                Log::info('【UC-jd-上报线索-1】-- 接口请求失败！'. json_encode($param));die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            if (!isset($requestRes['status']) || $requestRes['status'] != 0){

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
                UcTrackRecordModel::create($trackRecord);
                Log::info('【UC-jd-上报线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));die;
            }

            #上报成功则更新数据库
            JdOrderListModel::where('order_id',$value['order_id'])->update(['status'=>1]);
            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
            $trackRecord['status'] = 1;
            $trackRecord['type'] = 3;#1淘宝 2拼多多 3京东
            UcTrackRecordModel::create($trackRecord);
        }
    }

    //定时任务==========================================================================================================
    /**
     * 定时任务 -- 5分钟执行一次
     * UC线索数据上报
     * 一次取队列的5条数据处理
     */
    public function track()
    {
        #{1}从redis查看有没有需要上报的数据
        $key      = 'order_to_uc';
        $valueNum = Redis::llen($key);

        #如果没有数据就停止
        if ($valueNum == 0) die;
        #有数据的话最大处理5条。
        $valueNum = $valueNum <= 5 ? $valueNum : 5;

        for ($i=0; $i<$valueNum; $i++){

            $value = Redis::lpop($key);
            if (!$value) die;       #如果没有数据就停止
            $value = json_decode($value,true);

            #请求UC接口，上报线索数据
            $url   = config('param.uc.pre_api_url') . '/callback/webapi';
            $param['query'] = http_build_query([
                'link' => $value['uc_link'],
                'event_type' => 1022,
                'event_time' => $value['order_pay_time'] . '000',
                'item_price' => floatval($value['item_price']),
                'money'      => floatval($value['payment_amount']),
                'quantity_of_item' => intval($value['quantity_of_item']),
                'category'   => $value['category'],
                'service_provider' => '掌上无限',
            ]);

            $request = (new \GuzzleHttp\Client())->get($url, $param);
            if ($request->getStatusCode() != 200){
                #如果上报失败，累计上报失败超过6次则停止上报
                $value['wrong_time'] = $value['wrong_time'] ?? 0;
                $value['wrong_time'] = $value['wrong_time'] + 1;
                if( $value['wrong_time'] < 6){
                    Redis::rpush($key,json_encode($value));
                }
                Log::info('【UC-上报线索-1】-- 接口请求失败！'. json_encode($param));die;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            if (!isset($requestRes['status']) || $requestRes['status'] != 0){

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
                UcTrackRecordModel::create($trackRecord);
                Log::info('【UC-上报线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));die;
            }

            #上报成功则更新数据库
            TbOrderListModel::where('order_id',$value['order_id'])->update(['status'=>1]);
            $trackRecord['order_list_id'] = $value['id'];
            $trackRecord['remark'] = '上报成功--请求结果--'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param);
            $trackRecord['status'] = 1;
            $trackRecord['type'] = 1;#1淘宝 2拼多多 3京东
            UcTrackRecordModel::create($trackRecord);
        }
    }

}
