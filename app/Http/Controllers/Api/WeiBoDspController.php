<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\TokenMail;
use App\Mail\WbDspMail;
use App\Models\CommonExport;
use App\Models\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 微博dsp接口
 * @package App\Http\Controllers\Api
 */
class WeiBoDspController extends Controller{

    #第一个
    #DSPID：10254
    #TOKEN：7bd0243755fb6472e4b86fdb30205540-old  4f7e55686ed4796a2a4c865a78c24cce-new
    #第二个
    #DSPID：10219
    #北京掌上无限科技有限公司
    #Token：  c7e27abebcc8d4bf623319858a904235

    public function __construct()
    {
        $this->time = time();
        $this->dsp_id = '10254';
        $this->token = '4f7e55686ed4796a2a4c865a78c24cce';
        $this->config = [
            'A' => [ #默认
                'dsp_id' => '10254',
                'token' => '4f7e55686ed4796a2a4c865a78c24cce'
            ],
            'B' => [
                'dsp_id' => '10219',
                'token' => 'c7e27abebcc8d4bf623319858a904235'
            ]
        ];
    }

    public function getSign($body){
        $token = $body['config']['token']??'';
        unset($body['config']);
        if (empty($body)){
            $str = $this->time.$token;
        }else{
            $str = json_encode($body).$this->time.$token;
        }
        return md5($str);
    }

    /**
     * 获取配置
     */
    public function getConfig($param = []){
        $config = $param['admine']??0;
        $configA = [0,101];
        $configB = [10219];
        #if (in_array($config,$configA)){
        #    return $this->config['A'];
        #}
        if (in_array($config,$configB)){
            return $this->config['B'];
        }else{
            return $this->config['A'];
        }

    }
    /**
     * 查询总计
     */
    public function bidcountQuery(Request $request){
        $ts_begin = $request->ts_begin ? strtotime($request->ts_begin): strtotime("-1 hour");
        $ts_end = $request->te_end ? strtotime(($request->te_end)) : time();

        if (!isset($request->psid)){
            $res = [
                'code' => 1000001,
                'message'   => '没有场景id',
            ];
            return response()->json($res);
        }
        $config = $this->getConfig($request->all());
        $dsp_id = $config['dsp_id'];

        $url = "https://dspquery.biz.weibo.com/bidcount/query";
        $param['dspid'] = $dsp_id;
        $param['psid'] = strval($request->psid);
        if ($request->crid != ''){
            $param['crid'] = strval($request->crid);
        }
        $param['ts_begin'] = $ts_begin;
        $param['ts_end'] = $ts_end;
        $param['config'] = $config;

        $sign = $this->getSign($param);
        unset($param['config']);
        $url .= "?sign=".$sign."&dspid=".$dsp_id."&ts=".$this->time;

        $requests = Http::post($url,$param);

        $data_1 = $data_2 = json_decode($requests->getBody()->getContents(),true);
        if ($data_1['code'] == 1){
            $newData = [];
           foreach ($data_1['data']['invalid'] as $key => $value){
               $newData[] = [
                   'name' => $key,
                   'value' => $value
               ];
               unset($data_1['data']['invalid']);
           }
           $result['data']['invalid'] = $newData;
           $result['data']['total'] = $data_1['data']['total'];
           $result['data']['valid'] = $data_1['data']['valid'];
        }else{
            $result['data']['invalid'] = [];
            $result['data']['total'] = 0;
            $result['data']['valid'] = 0;
        }
        $result['data2'] = $data_2;

        #获取超时率
        $param = [];
        $url = "https://dspquery.biz.weibo.com/bidtimeout/query";
        $param['dspid'] = $dsp_id;
        $param['psid'] = strval($request->psid);
        $param['ts_begin'] = $ts_begin;
        $param['ts_end'] = $ts_end;
        $param['config'] = $config;

        $sign = $this->getSign($param);
        unset($param['config']);
        $url .= "?sign=".$sign."&dspid=".$dsp_id."&ts=".$this->time;

        $res = Http::post($url,$param);

        $outArr = json_decode($res->getBody()->getContents(),true);
        $newData = [];
        if ($outArr['code'] == 1){
            foreach($outArr['data']['datapoints'] as $key => $value){
                $newData[] = [
                    'overtime' => $value[0],
                    'time' => date("Y-m-d H:i:s",$value[1]),
                ];
            }
        }
        $result['code'] = 1;
        $result['bidtimeout'] = $newData;

        return response()->json($result);
    }
    //查询某一场景下、某一时间段内超时率
    public function bidtimeoutQuery(Request $request){
        $ts_begin = $request->ts_begin ? strtotime($request->ts_begin): strtotime("-1 hour");
        $ts_end = $request->ts_end ? strtotime(($request->ts_end)) : time();

        if (!isset($request->psid)){
            $res = [
                'code' => 1000001,
                'message'   => '没有场景id',
            ];
            return response()->json($res);
        }

        $config = $this->getConfig($request->all());
        $dsp_id = $config['dsp_id'];

        $url = "https://dspquery.biz.weibo.com/bidtimeout/query";
        $param['dspid'] = $dsp_id;
        $param['psid'] = strval($request->psid);
        $param['ts_begin'] = $ts_begin;
        $param['ts_end'] = $ts_end;
        $param['config'] = $config;

        $sign = $this->getSign($param);
        unset($param['config']);
        $url .= "?sign=".$sign."&dspid=".$dsp_id."&ts=".$this->time;

        $requests = Http::post($url,$param);

        $requestRes = json_decode($requests->getBody()->getContents(),true);
        if ($requestRes['code'] == 1){
            $newData = [];
            foreach($requestRes['data']['datapoints'] as $key => $value){
                $newData[] = [
                    'overtime' => $value[0],
                    'time' => date("Y-m-d H:i:s",$value[1]),
                ];
                unset($requestRes['data']['datapoints'][$key]);
            }
            $requestRes['data']['datapoints'] = $newData;
        }
        return response()->json($requestRes);
    }
    //查询当前余额
    public function balanceQuery(Request $request){
        $url = "https://dspquery.biz.weibo.com/balance/query";

        $config = $this->getConfig($request->all());
        $dsp_id = $config['dsp_id'];

        $param = [];
        $param['config'] = $config;
        $sign = $this->getSign($param);
        unset($param['config']);
        $url .= "?sign=".$sign."&dspid=".$dsp_id."&ts=".$this->time;

        $request = Http::get($url);
        $requestRes = json_decode($request->getBody()->getContents(),true);
        return response()->json($requestRes);
    }

    //定时任务 查询每分钟超时率
    public function CrontabTimeQuery(){
        $redisKey = "is_wbDsp_waring";

        if (Redis::get($redisKey)) {
            echo "不做处理";die;
        }


        $config = $this->getConfig();
        $dsp_id = $config['dsp_id'];

        $time = time();
        $ts_begin = $time-60;
        $ts_end = $time;
        $psid = 1000000010;
        $overtime = 25;#超时率
        $url = "https://dspquery.biz.weibo.com/bidtimeout/query";
        $param['dspid'] = $dsp_id;
        $param['psid'] = strval($psid);
        $param['ts_begin'] = $ts_begin;
        $param['ts_end'] = $ts_end;
        $param['config'] = $config;

        $sign = $this->getSign($param);
        unset($param['config']);
        $url .= "?sign=".$sign."&dspid=".$dsp_id."&ts=".$this->time;

        $requests = Http::post($url,$param);

        $requestRes = json_decode($requests->getBody()->getContents(),true);
        #print_r($requestRes);die;
        $newData['psid'] = $psid;
        if ($requestRes['code'] == 1){
            foreach($requestRes['data']['datapoints'] as $key => $value){
                if ($value[0] >= $overtime){
                    $newData['overtime'] = $value[0];
                    $newData['time'] = date("Y-m-d H:i:s",$value[1]);
                }
                unset($requestRes['data']['datapoints'][$key]);
            }
        }

        if (!isset($newData['overtime'])) {
            echo "没有超时";die;
        }

        #发送邮箱 半小时通知一次
        $email = ['jialingfei@palm-ad.cn','niujunwu@palm-ad.cn','jiangya@palm-ad.cn'];
        foreach ($email as $key => $value){
            $data = [
                'toUser' => $value,
                'newData' => $newData,
            ];
            Mail::send(new WbDspMail($data));
        }
        Redis::set($redisKey,1);
        Redis::expire($redisKey,60 * 30 );   #30分钟通知一次
        echo "发送邮件";
    }

    /**
     * 导出超时率
     */
    public function downTimeout(Request $request){
        $ts_begin = $request->ts_begin ? strtotime($request->ts_begin): strtotime("-1 hour");
        $ts_end = $request->ts_end ? strtotime(($request->ts_end)) : time();

        if (!isset($request->psid)){
            echo "没有场景id";die;
        }
        if ($request->crid != ''){
            $param['crid'] = strval($request->crid);
        }
        $config = $this->getConfig($request->all());
        $dsp_id = $config['dsp_id'];

        #获取超时率
        $url = "https://dspquery.biz.weibo.com/bidtimeout/query";
        $param['dspid'] = $dsp_id;
        $param['psid'] = strval($request->psid);
        $param['ts_begin'] = $ts_begin;
        $param['ts_end'] = $ts_end;
        $param['config'] = $config;

        $sign = $this->getSign($param);
        unset($param['config']);
        $url .= "?sign=".$sign."&dspid=".$dsp_id."&ts=".$this->time;

        $res = Http::post($url,$param);
        $newArr = [];
        $outArr = json_decode($res->getBody()->getContents(),true);
        if (isset($outArr['code']) && $outArr['code'] == 1 && isset($outArr['data']) && $outArr['data']){
            foreach($outArr['data']['datapoints'] as $key => $value){
                $newArr[] = [
                    'time' => $value[1].' ',
                    'date' => date('Y-m-d H:i:s',$value[1]),
                    'timeout' => $value[0].'%',
                ];
            }
        }
        if (empty($newArr)){
            echo "没有数据";die;
        }
        $fileName = "超时率-".$param['psid']."-". date("Y_m_d_H_i_s") .".xls";
        $row = [['time'=>'时间戳','date'=>'时间(格式化)','timeout'=>'超时率 %']];
        return Excel::download(new CommonExport($row,$newArr), $fileName);
    }
}
