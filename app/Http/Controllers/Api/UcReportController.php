<?php

namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\UcAppsModel;
use App\Models\UcCampaignModel;
use App\Models\UcCampaignReportModel;
use App\Models\UcGroupModel;
use App\Models\UcReportModel;
use Illuminate\Support\Facades\Log;

/**
 * @package App\Http\Controllers\Api
 * uc数据
 */
class UcReportController extends Controller
{
    /**
     * 获取uc账户消耗 -近三天
     */
    public function ucAccountDayReport(){
        $data['startDate'] = date("Y-m-d",strtotime("-3 day"));
        $data['endDate'] = date("Y-m-d",time());
        $data['unitOfTime'] = 1;#0，1，2 ,3,4(小时，日报，月报，汇总,分周)
        $data['performanceData'] = ["srch","click","consume","ctr","acp","cpm","bindingTrackType","bindingConversion","bindingCvr","bindingCpa","bindingClickConversion","bindingClickCvr","bindingClickCpa","deepBindingTrackType","deepBindingConversion","deepBindingCvr","deepBindingCpa","deepBindingClickConversion","deepBindingClickCvr","deepBindingClickCpa"];#字段
        $data['url'] = 'https://e.uc.cn/shc/api/report/account';
        $data['downUrl'] = "https://e.uc.cn/shc/api/report/downloadFile";

        $accountData = UcAppsModel::where("status",1)->get();
        $this->ucGetAccountReport($accountData,$data);
    }

    /**
     * 获取uc账户所有广告组
     */
    public function ucAccountGroupData(){
        $data['url'] = "https://e.uc.cn/shc/api/adgroup/getAllAdGroup";
        $accountData = UcAppsModel::where("status",1)->get();
        $this->ucAccountGetGroupData($accountData,$data);
    }

    /**
     * 获取uc账户下所有计划
     */
    public function ucAccountCampaignData(){
        $data['url'] = "https://e.uc.cn/shc/api/campaign/getCampaignByAdGroupId";
        $accountData = UcAppsModel::from("uc_apps as a")->leftjoin("uc_group as b","a.account_id","=","b.account_id")->select("a.account_id","a.username","a.password","a.token","b.group_id")->where("a.status",1)->get();
        $this->ucAccountGetCampaignData($accountData,$data);
    }

    /**
     * 获取uc账户-计划消耗
     */
    public function ucAccountCampaignReport(){
        $data['url'] = "https://e.uc.cn/shc/api/report/campaign";
        $data['downUrl'] = "https://e.uc.cn/shc/api/report/downloadFile";
        $data['startDate'] = date("Y-m-d",strtotime("-3 day"));
        $data['endDate'] = date('Y-m-d',time());
        $data['unitOfTime'] = 1;#0，1，2 ,3,4(小时，日报，月报，汇总,分周)
        $data['performanceData'] = ["srch","click","consume","ctr","acp","cpm","bindingTrackType","bindingConversion","bindingCvr","bindingCpa","bindingClickConversion","bindingClickCvr","bindingClickCpa","deepBindingTrackType","deepBindingConversion","deepBindingCvr","deepBindingCpa","deepBindingClickConversion","deepBindingClickCvr","deepBindingClickCpa"];#字段
        $accountData = UcAppsModel::where("status",1)->get();
        $this->ucAccountGetCampaignReport($accountData,$data);
    }

    //公共方法

    /**
     * 获取账户计划消耗
     */
    public function ucAccountGetCampaignReport($accountData,$data){
        foreach($accountData as $key => &$value){
            $param['json'] = [
                'header' => [
                    'username' => $value['username'],
                    'password' => $value['password'],
                    'token' => $value['token'],
                ],
                'body' => [
                    'startDate' => $data['startDate'],
                    'endDate' => $data['endDate'],
                    'unitOfTime' => $data['unitOfTime'],
                    'performanceData' => $data['performanceData'],
                ]
            ];
            $request = (new \GuzzleHttp\Client())->post($data['url'], $param);
            if ($request->getStatusCode() != 200){
                Log::error('【uc-获取计划日消耗-1】-- 接口请求失败！'. json_encode($param));
                continue;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            if (isset($requestRes['body']['taskId'])){
                $value['taskId'] = $requestRes['body']['taskId'];
            }
        }

        sleep(5);
        #下载任务文件
        foreach($accountData as $k => $v){
            if (!isset($v['taskId'])){
                continue;
            }
            $downParam['json'] = [
                'header' => [
                    'username' => $v['username'],
                    'password' => $v['password'],
                    'token' => $v['token'],
                ],
                'body' => [
                    'taskId' => $v['taskId'],
                ],
            ];
            print_r($downParam);
            #请求接口
            $requestDown = (new \GuzzleHttp\Client())->post($data['downUrl'], $downParam);
            if ($requestDown->getStatusCode() != 200){
                Log::error('【uc-获取计划日消耗文件-1】-- 接口请求失败！'. json_encode($downParam));
                continue;
            }
            $requestDownRes = $requestDown->getBody()->getContents();
            mb_convert_variables( 'UTF-8','GBK', $requestDownRes);
            $dataDown = explode("\r\n",$requestDownRes);
            print_r($dataDown);
            if (isset($dataDown[1]) && $dataDown[1]){

                $key = explode(',',$dataDown[0]);
                unset($dataDown[0]);
                foreach ($dataDown as $vvv){
                    if ($vvv){
                        $dataDown = array_combine($key,explode(',',$vvv));
                        $insertData['group_id'] = $dataDown['推广组ID'];
                        $insertData['group_name'] = $dataDown['推广组'];
                        $insertData['campaign_id'] = $dataDown['推广计划ID'];
                        $insertData['campaign_name'] = $dataDown['推广计划'];
                        $insertData['promotion'] = $dataDown['推广对象'];
                        $insertData['delivery_mode'] = $dataDown['投放模式'];

                        $insertData['date'] = $dataDown['日期'];
                        $insertData['datetime']   = strtotime($dataDown['日期']);
                        $insertData['account_name'] = $dataDown['账户'];
                        $insertData['account_id']   = $dataDown['账户ID'];
                        $insertData['srch'] = $dataDown['展现数'];
                        $insertData['click']= $dataDown['点击数'];
                        $insertData['consume'] = $dataDown['消费'];
                        $insertData['ctr']  = trim($dataDown['点击率'],'%');
                        $insertData['acp']  = $dataDown['点击均价'];
                        $insertData['cpm']  = $dataDown['千次展现均价'];
                        $insertData['bindingTrackType']  = $dataDown['转化类型']??'';
                        $insertData['bindingConversion']  = $dataDown['转化数（回传时间）']??0;
                        $insertData['bindingCvr']  = trim($dataDown['转化率（回传时间）'],"%")??0;
                        $insertData['bindingCpa']  = $dataDown['转化成本（回传时间）']??0;
                        $insertData['bindingClickConversion']  = $dataDown['转化数（点击时间）']??0;
                        $insertData['bindingClickCvr']  = trim($dataDown['转化率（点击时间）'],"%")??0;
                        $insertData['bindingClickCpa']  = $dataDown['转化成本（点击时间）']??0;
                        $insertData['deepBindingTrackType']  = $dataDown['深度转化类型']??'';
                        $insertData['deepBindingConversion']  = $dataDown['深度转化数（回传时间）']??0;
                        $insertData['deepBindingCvr']  = trim($dataDown['深度转化率（回传时间）'],"%")??0;
                        $insertData['deepBindingCpa']  = $dataDown['深度转化成本（回传时间）']??0;
                        $insertData['deepBindingClickConversion']  = $dataDown['深度转化数（点击时间）']??0;
                        $insertData['deepBindingClickCvr']  = trim($dataDown['深度转化率（点击时间）'],"%")??0;
                        $insertData['deepBindingClickCpa']  = $dataDown['深度转化成本（点击时间）']??0;
                        $ucReport = UcCampaignReportModel::where("campaign_id",$insertData['campaign_id'])->where("datetime",$insertData['datetime'])->first();
                        if ($ucReport){
                            UcCampaignReportModel::where("campaign_id",$insertData['campaign_id'])->where("datetime",$insertData['datetime'])->update($insertData);
                        }else{
                            UcCampaignReportModel::create($insertData);
                        }
                    }
                }
            }
            print_r($dataDown);die;
        }
    }
    /**
     * 获取账户所有计划
     */
    public function ucAccountGetCampaignData($accountData,$data){
        foreach($accountData as $key => $value){
            $param['json'] = [
                'header' => [
                    'username' => $value['username'],
                    'password' => $value['password'],
                    'token' => $value['token'],
                ],
                'body' => [
                    'adGroupIds' => [
                        (intval($value['group_id']))
                    ]
                ],
            ];

            $request = (new \GuzzleHttp\Client())->post($data['url'], $param);
            if ($request->getStatusCode() != 200){
                Log::error('【uc-获取计划-1】-- 接口请求失败！'. json_encode($param));
                continue;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);

            if (isset($requestRes['header']['status']) && $requestRes['header']['status'] == 0){
                $res = $requestRes['body']['adGroupCampaigns']??[];
                foreach($res as $k => $v){
                    foreach($v['campaignTypes'] as $campaignKey => $campaignValue){
                        $in_data['account_id'] = $value['account_id'];
                        $in_data['type'] = $campaignValue['type'];
                        $in_data['ad_group_id'] = $campaignValue['adGroupId'];
                        $in_data['paused'] = $campaignValue['paused'];
                        $in_data['state'] = $campaignValue['state'];
                        $in_data['campaign_id'] = $campaignValue['id'];
                        $in_data['name'] = $campaignValue['name'];
                        $in_data['opt_target'] = $campaignValue['optTarget'];
                        $in_data['delivery'] = $campaignValue['delivery'];
                        $in_data['objectives_target_url'] = $campaignValue['objectives'][0]['targetUrl']??'';
                        $in_data['objectives_scheme_url'] = $campaignValue['objectives'][0]['schemeUrl']??'';
                        $in_data['objectives_scheme_url'] = $campaignValue['objectives'][0]['schemeUrl']??'';
                        $in_data['objectives_site_id'] = $campaignValue['objectives'][0]['siteId']??'';
                        $campaignInfo = UcCampaignModel::where("campaign_id",$in_data['campaign_id'])->value('id');
                        if (!$campaignInfo){
                            UcCampaignModel::create($in_data);
                        }
                    }
                }
            }

        }
    }

    /**
     * 获取账户所有广告组
     */
    public function ucAccountGetGroupData($accountData,$data){
        foreach($accountData as $key => $value){
            $param['json'] = [
                'header' => [
                    'username' => $value['username'],
                    'password' => $value['password'],
                    'token' => $value['token'],
                ],
            ];
            $request = (new \GuzzleHttp\Client())->post($data['url'], $param);
            if ($request->getStatusCode() != 200){
                Log::error('【uc-获取广告组-1】-- 接口请求失败！'. json_encode($param));
                continue;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            if (isset($requestRes['header']['status']) && $requestRes['header']['status'] == 0 && isset($requestRes['body']['adGroupTypes']) && $requestRes['body']['adGroupTypes']){
                foreach($requestRes['body']['adGroupTypes'] as $k => $v){
                    $insertData['account_id'] = $value['account_id'];
                    $insertData['group_id'] = $v['id'];
                    $insertData['objective_type'] = $v['objectiveType'];
                    $insertData['name'] = $v['name'];
                    $insertData['paused'] = $v['paused'];
                    $ucGroup = UcGroupModel::where("group_id",$v['id'])->first();
                    if (!$ucGroup){
                        UcGroupModel::create($insertData);
                    }
                }
            }
        }
        echo "group-ok";
    }
    /**
     * 获取uc账户消耗
     */
    public function ucGetAccountReport($accountData,$data){
        foreach($accountData as $key => &$value){
            $param['json'] = [
                'header' => [
                    'username' => $value['username'],
                    'password' => $value['password'],
                    'token' => $value['token'],
                ],
                'body' => [
                    'startDate' => $data['startDate'],
                    'endDate' => $data['endDate'],
                    'unitOfTime' => $data['unitOfTime'],
                    'performanceData' => $data['performanceData'],
                ]
            ];
            $request = (new \GuzzleHttp\Client())->post($data['url'], $param);
            if ($request->getStatusCode() != 200){
                Log::error('【uc-获取账户日消耗-1】-- 接口请求失败！'. json_encode($param));
                continue;
            }
            $requestRes = json_decode($request->getBody()->getContents(), true);
            if (isset($requestRes['body']['taskId'])){
                $value['taskId'] = $requestRes['body']['taskId'];
            }
        }
        sleep(5);
        #下载任务文件
        foreach($accountData as $k => $v){
            if (!isset($v['taskId'])){
                continue;
            }
            $downParam['json'] = [
                'header' => [
                    'username' => $v['username'],
                    'password' => $v['password'],
                    'token' => $v['token'],
                ],
                'body' => [
                    'taskId' => $v['taskId'],
                ],
            ];
            print_r($downParam);
            #请求接口
            $requestDown = (new \GuzzleHttp\Client())->post($data['downUrl'], $downParam);
            if ($requestDown->getStatusCode() != 200){
                Log::error('【uc-获取账户日消耗文件-1】-- 接口请求失败！'. json_encode($downParam));
                continue;
            }
            $requestDownRes = $requestDown->getBody()->getContents();
            mb_convert_variables( 'UTF-8','GBK', $requestDownRes);
            $dataDown = explode("\r\n",$requestDownRes);
            if (isset($dataDown[1]) && $dataDown[1]){

                $key = explode(',',$dataDown[0]);
                unset($dataDown[0]);
                foreach ($dataDown as $vvv){
                    if ($vvv){
                        $dataDown = array_combine($key,explode(',',$vvv));
                        $insertData['date'] = $dataDown['日期'];
                        $insertData['datetime']   = strtotime($dataDown['日期']);
                        $insertData['account_name'] = $dataDown['账户'];
                        $insertData['account_id']   = $dataDown['账户ID'];
                        $insertData['srch'] = $dataDown['展现数'];
                        $insertData['click']= $dataDown['点击数'];
                        $insertData['consume'] = $dataDown['消费'];
                        $insertData['ctr']  = trim($dataDown['点击率'],'%');
                        $insertData['acp']  = $dataDown['点击均价'];
                        $insertData['cpm']  = $dataDown['千次展现均价'];
                        $insertData['bindingTrackType']  = $dataDown['转化类型']??'';
                        $insertData['bindingConversion']  = $dataDown['转化数（回传时间）']??0;
                        $insertData['bindingCvr']  = trim($dataDown['转化率（回传时间）'],"%")??0;
                        $insertData['bindingCpa']  = $dataDown['转化成本（回传时间）']??0;
                        $insertData['bindingClickConversion']  = $dataDown['转化数（点击时间）']??0;
                        $insertData['bindingClickCvr']  = trim($dataDown['转化率（点击时间）'],"%")??0;
                        $insertData['bindingClickCpa']  = $dataDown['转化成本（点击时间）']??0;
                        $insertData['deepBindingTrackType']  = $dataDown['深度转化类型']??'';
                        $insertData['deepBindingConversion']  = $dataDown['深度转化数（回传时间）']??0;
                        $insertData['deepBindingCvr']  = trim($dataDown['深度转化率（回传时间）'],"%")??0;
                        $insertData['deepBindingCpa']  = $dataDown['深度转化成本（回传时间）']??0;
                        $insertData['deepBindingClickConversion']  = $dataDown['深度转化数（点击时间）']??0;
                        $insertData['deepBindingClickCvr']  = trim($dataDown['深度转化率（点击时间）'],"%")??0;
                        $insertData['deepBindingClickCpa']  = $dataDown['深度转化成本（点击时间）']??0;
                        $ucReport = UcReportModel::where("account_id",$insertData['account_id'])->where("datetime",$insertData['datetime'])->first();
                        if ($ucReport){
                            UcReportModel::where("account_id",$insertData['account_id'])->where("datetime",$insertData['datetime'])->update($insertData);
                        }else{
                            UcReportModel::create($insertData);
                        }
                    }
                }
            }
            print_r($dataDown);die;
        }

    }
}
