<?php
namespace App\Http\Controllers\Api;


use App\Http\Controllers\Common\Utils;
use App\Http\Controllers\Controller;
use App\Models\ClickIdsKsModel;
use App\Models\ClickIdsTtModel;
use App\Models\PddOrderListModel;
use App\Models\PddPageLinkModel;
use App\Models\TtTrackRecordModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * 头条接口
 */
class TtController extends Controller
{

    /**
     * 点击入库
     */
    public function getMarkId(Request $request){
        #{1}字段验证
        $requestData = $request->only('pid','good_id','web_custom','click_id');

        #{2}数据入库
        $createData['pid']       = $requestData['pid']          ?? '';
        $createData['good_id']   = $requestData['good_id']      ?? '';
        $createData['click_id']  = $requestData['click_id']    ?? '';
        $createData['web_custom'] = $requestData['web_custom']    ?? '';
        $createData['click_time'] = time();
        $create = ClickIdsTtModel::create($createData);
        if (!$create){
            Log::error("【头条-pdd--click_id入库失败】参数:".json_encode($createData));
            return ajax_return_error("click_id入库失败");
        }
        if (!isset($requestData['click_id']) || empty($requestData['click_id'])){
            Log::error("【头条参数缺少click_id】参数:".json_encode($createData));
            return ajax_return_error("没有click_id");
        }

        #上报点击事件
        $url = config('param.tt.pre_api_url') . '/api/v2/conversion';
        $param['json'] = [
            'event_type' => 'page_view',
            'context' => [
                'ad' => [
                    'callback' => $requestData['click_id'],
                ]
            ],
            'timestamp'     => intval(time().'000'),
        ];
        $request = (new \GuzzleHttp\Client())->post($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【头条-拼多多-上报点击线索-1】-- 接口请求失败！'. json_encode($param));
            return false;
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (!isset($requestRes['code']) || $requestRes['code'] != 0){
            Log::error('【头条-拼多多-上报点击线索-2】-- 接口请求返回错误！请求结果:'. json_encode($requestRes) . '-- 请求参数:'.json_encode($param));
            return false;
        }
    }


    /**
     * 拼多多订单上报--定时任务
     * platform 3头条 4快手
     * 2分钟执行一次
     * php artisan pdd_order_track
     */
    public function orderTrack()
    {
        $start_time = strtotime("-1 hour");
        #$start_time = strtotime("-1 day");
        $goodsIds   = PddPageLinkModel::pluck('good_id')->toArray();
        $data = PddOrderListModel::whereIn('goods_id',$goodsIds)
            ->where("order_modify_at",">",$start_time)
            ->where("status",0)
            #->where("order_pay_time",'>',0)
            ->where("pdd_order_status",'>=',0)
            ->where("click_id",'<>','')
            ->get();

        $todayTime = strtotime(date("Y-m-d 00:00:00",time()));
        foreach($data as $key => $value){
            #if ($value['order_pay_time'] >= $todayTime){
            if ($value['pdd_order_status'] >= 0){
                switch ($value['platform']){
                    case 3:#头条
                        ClickIdsTtModel::track($value);
                        break;
                    case 4:#快手
                        ClickIdsKsModel::track($value,2);
                        break;
                }
            }
        }
        die('OVER');
    }

    /**
     * 头条上报
     */
    public function test_ad_tt(){
        #上报点击事件
        $url = config('param.tt.pre_api_url') . '/api/v2/conversion';
        $param['json'] = [
            'event_type' => 'page_view',
            'context' => [
                'ad' => [
                    'callback' => 'EI7guvfuj5ADGNzHxbYMIPemsYuHzKgHMAw4AUIiMjAyMzAzMDgxMDEyMzNENERGNjlCRDYzQUIyNTNEMjdDNUgBkAEA',
                ]
            ],
            'timestamp'     => intval(time().'000'),
        ];
        print_r($param);
        $request = (new \GuzzleHttp\Client())->post($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【头条-拼多多-上报点击线索-1】-- 接口请求失败！'. json_encode($param));
            return false;
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        print_r($requestRes);die;
    }
}
