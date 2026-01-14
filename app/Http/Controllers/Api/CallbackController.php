<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthIdsModel;
use App\Models\JdTokenModel;
use App\Models\PddTokenModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 回调接口
 * @package App\Http\Controllers\Api
 */
class CallbackController extends Controller{
    /**
     * 订单侠回调
     */
    public function DDXCallback(Request $request){
        $code = $request->get('code')??0;
        $more = $request->get('more')??0;#用户id
        $state = $request->get('state')??0;
        Log::info("[code]:$code,[more]:$more,[state]:$state");
        $url = "http://api.tbk.dingdanxia.com/user/get_tb_access";
        $key = "6GXa9kczGQxSpKbB5fwD54WF2RVNAnw7";

        $param['apikey'] = $key;
        $param['code'] = $code;
        $param['state'] = '112233';

        $request = Http::post($url,$param);
        if ($request->getStatusCode() != 200){
            #订单请求失败
            echo 'assess_token获取失败';die;
        }

        $requestRes = json_decode($request->getBody()->getContents(),true);

        if (isset($requestRes['data']) && $requestRes['data']){
            $insert['access_token'] = $requestRes['data']['access_token']??'';
            $insert['refresh_token'] = $requestRes['data']['refresh_token']??'';
            $insert['auth_name'] = urldecode($requestRes['data']['taobao_user_nick'])??'';
            $insert['auth_id'] = $requestRes['data']['taobao_user_id']??'';
            $insert['token_time'] = time() + $requestRes['data']['expires_in'];
            $insert['user_id'] = $more;
            $insert['type'] = 2;
            $authInfo = AuthIdsModel::where("auth_id",$insert['auth_id'])->where("type",2)->first();
            if ($authInfo){
                AuthIdsModel::where("auth_id",$insert['auth_id'])->where("type",2)->update($insert);
            }else{
                AuthIdsModel::create($insert);
            }
        }
        return view("callback.index")->with("type",4);

    }

    /**
     * 拼多多回调接口
     */
    public function PddCallback(Request $request){
        $code = $request->get('code')??0;
        $state = $request->get('state')??'';
        $time = time();
        $client_id = config('param.pinduoduo.client_id');
        $client_secret = 'miyao';

        $param['type'] = 'pdd.pop.auth.token.create';
        $param['date_type'] = 'JSON';
        $param['client_id'] = $client_id;
        $param['code'] = $code;
        $param['timestamp'] = $time;
        $sign = PddTokenModel::GetPddSign($param);

        #获取access_token & refresh_token
        $url = "https://gw-api.pinduoduo.com/api/router?type=pdd.pop.auth.token.create&data_type=JSON&client_id=$client_id&code=$code&timestamp=$time&sign=$sign";
        $request = Http::get($url);
        if ($request->getStatusCode() != 200){
            Log::info("[拼多多授权-失败-1][code]:$code,[state]:$state");
            echo 'assess_token获取失败';die;
        }

        $requestRes = json_decode($request->getBody()->getContents(),true);
        if (isset($requestRes['error_response'])){
            Log::info("[拼多多授权-失败-2][code]:$code,[state]:$state");
            echo "token获取失败".json_encode($requestRes);die;
        }

        $state = json_decode($state,true);
        if ($state){
            $in_data['userid'] = $state['userid'];
        }

        $in_data['access_token'] = $requestRes['pop_auth_token_create_response']['access_token'];
        $in_data['expires_at'] = $requestRes['pop_auth_token_create_response']['expires_at'];
        $in_data['expires_in'] = $requestRes['pop_auth_token_create_response']['expires_in'];
        $in_data['owner_id'] = $where['owner_id'] = $requestRes['pop_auth_token_create_response']['owner_id'];
        $in_data['owner_name'] = $requestRes['pop_auth_token_create_response']['owner_name'];
        $in_data['r1_expires_at'] = $requestRes['pop_auth_token_create_response']['r1_expires_at'];
        $in_data['r1_expires_in'] = $requestRes['pop_auth_token_create_response']['r1_expires_in'];
        $in_data['r2_expires_at'] = $requestRes['pop_auth_token_create_response']['r2_expires_at'];
        $in_data['r2_expires_in'] = $requestRes['pop_auth_token_create_response']['r2_expires_in'];
        $in_data['refresh_token'] = $requestRes['pop_auth_token_create_response']['refresh_token'];
        $in_data['refresh_token_expires_at'] = $requestRes['pop_auth_token_create_response']['refresh_token_expires_at'];
        $in_data['refresh_token_expires_in'] = $requestRes['pop_auth_token_create_response']['refresh_token_expires_in'];
        $in_data['scope'] = $requestRes['pop_auth_token_create_response']['scope'];
        $in_data['w1_expires_at'] = $requestRes['pop_auth_token_create_response']['w1_expires_at'];
        $in_data['w1_expires_in'] = $requestRes['pop_auth_token_create_response']['w1_expires_in'];
        $in_data['w2_expires_at'] = $requestRes['pop_auth_token_create_response']['w2_expires_at'];
        $in_data['w2_expires_in'] = $requestRes['pop_auth_token_create_response']['w2_expires_in'];
        $info = PddTokenModel::where("owner_id",$where['owner_id'])->first();
        if ($info){
            PddTokenModel::where("owner_id",$where['owner_id'])->update($in_data);
        }else{
            PddTokenModel::insert($in_data);
        }
        echo "授权成功";die;
    }

    /**
     * 京东回调接口
     * 请求授权接口 https://open-oauth.jd.com/oauth2/to_login?app_key=XXXXX&response_type=code&redirect_uri=XXXXX&state=20180416&scope=snsapi_base
     */
    public function JdCallback(Request $request){
        $code = $request->get('code')??'';
        $state = $request->get('state')??'';

        $app_key = config('param.jd.app_key');
        $app_secret = config('param.jd.app_secret');
        $url = "https://open-oauth.jd.com/oauth2/access_token?app_key=$app_key&app_secret=$app_secret&grant_type=authorization_code&code=$code";
        $request = Http::get($url);
        if ($request->getStatusCode() != 200){
            Log::info("[京东授权-失败-1][code]:$code,[state]:$state");
            echo 'assess_token获取失败';die;
        }

        $requestRes = json_decode($request->getBody()->getContents(),true);
        if (isset($requestRes['code']) && $requestRes['code'] != 0){
            Log::info("[京东授权-失败-2][code]:$code,[state]:$state");
            echo "token获取失败".json_encode($requestRes);die;
        }

        if ($state){
            $re_state = explode('_',$state);
            $in_data['user_id'] = $re_state[0];#用户id
        }

        $time = time();
        $in_data['open_id'] = $requestRes['open_id'];
        $in_data['jd_uid'] = $requestRes['uid'];
        $in_data['access_token'] = $requestRes['access_token'];
        $in_data['expires_in'] = $requestRes['expires_in']+$time;
        $in_data['refresh_token'] = $requestRes['refresh_token'];
        $in_data['scope'] = $requestRes['scope'];
        $in_data['updated_at'] = date("Y-m-d H:i:s",$time);

        $JdToken = JdTokenModel::where("open_id",$in_data['open_id'])->first();
        if ($JdToken){
            JdTokenModel::where("open_id",$in_data['open_id'])->update($in_data);
        }else{
            $in_data['created_at'] = date("Y-m-d H:i:s",$time);
            JdTokenModel::insert($in_data);
        }
        return view("callback.index")->with("type",2);
    }

}
