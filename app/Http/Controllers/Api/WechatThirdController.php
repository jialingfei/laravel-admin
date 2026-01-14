<?php
namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\WechatComponentInfoModel;
use App\Models\WechatMerchantInfoModel;
use App\Models\WechatThirdModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 微信第三方开发
 */
class WechatThirdController extends Controller
{

    /**
     * 授权事件接收配置
     */
    public function event(Request $request){
//        $data = [
//            'AppId' => "wxedd46b214de98d22",
//            'Encrypt' => "dhMzwndIgYwMdhFat3u5ycqxHGcsEI5T5Up2LAnRbCa1IEJGFT3vca4OW0cMs0TKXPOq0H/w+cdJhb4P8sVgpLcccrkVK7R3kYbkKVs0JNked0iI+QnXK+TgB6JU65jO1AY6DLn5VvaCmW1hC/ms0oaNqBO0uwHKR4YGvQur+id2a1KkPAgrrbUZDXrXajeIsUky81PUNqcUDOs/DzqJX+uZDu+jrwvwt8Ne/yHWwGtI618bHAFJoM/+yoZ+xcbAcPf+cbsDrN5Ddz/BEN+juqkLtHZp2nnVrFkXMKYrTeh55pQo54V2lm4KriR8xYBxyKWZ0F2H1WEmdwpZ3Ll1bjvyBBWJVtUWEd9TQf3VvlMiVuhP48b+zRPXY+NMXGjw5DO1md49eDjoZ2lQyMQfMFWogm+RVliv/2wAqpDudVJyKylOqvQkdwGk0NfRkCGa38O/MYHWgCTpPLdqpdNUWfRnlxpG7QU1KGgToJjjfIdKXCVjno5LmdUBB2SGPsG8vrr0DA4dincPg5pUYH5nEfksXqmvTIYbdBsEYe8ANPr3l7/TmaVDAz2n0RxcJ4dUVjQzLvWbZ1LvB6smX5dwj8qAwqdRcyrDu8v636hoLMlqdei1UnqOIydZWX45eVSVvZKJ/uy+3O8EehDX4Oc216qjnWjRbZS/k8c7KcOWR9xqaCNdJUsgblHW+FjVkoQv7hYkED1vNNxFNIZMqzm556LxkOl1M+T8J7ie8L8I05LL1FYVUHHW4WdcvSyFn68g/okdQUZTwn+AvniCr1L1In8WhcG7BQ848TIxFkHG5OxUezClbCB2BeoJ+2gLCbD6Wvw/sx4fCjidKOR4DLrj4g==",
//            'timestamp'=> "1723800801",
//            'nonce' => "334275631",
//            'msg_signature'=> "a8256ba26134b8828cfb586cfe266ba2db4b13fb"
//        ];
//        $data = [
//            'AppId' => "wxedd46b214de98d22",
//            'Encrypt' => "SmsE32fYE39BSixpUpeGVUct2A+UZMn/VDxdiNgrWlBwkUsQlsrSFZ6tFTNtDjTuGWDIHJNs1BTU5ZsK3k7FMyt+AYRug5FI674XbZs55pyf3jV4pa4EfW6nU5uJppejIWP0ncI87mi3BN07vIeK/eFtzR7wR/4UXqmwzUiTsRa4OkiGHyzaVnQuUqF61z33RRTXCpQ6nwIK1I+Az6C5FkVX0kRVQ8EYDfsULOPEd8Tffq23vOcLNoIG4wS8BKFcHgOhPf292wY0TAlp/lOsUiXPXKaTRl9832Ls8SPYLCP0nl3De5NcDkKwdZ+nj9RXPVz0+Lhw6qFw9ojw/1Qp2Bbm4LNXlZyLoQ6N9c6ONC7hmHMWdRJUYKtuHqvxs9M9sRf616r8PYA3FcUBdIjVnN9LvqZp/LkfggApbcIHWr+fDJH5mfXASCizPh2v3ecSnpYK7w4nZVxslv1gJUyYVg==",
//            'timestamp'=> "1723794539",
//            'nonce' => "822287535",
//            'msg_signature'=> "aaba7e83cf57bf26d055fd4ffa2c28ebf65a95df"
//        ];
//        $res = WechatThirdModel::decryptMessage($data['Encrypt'],$data['AppId'],$data['timestamp'],$data['nonce'],$data['msg_signature']);
//        print_r($res);die;


        $xmlData = file_get_contents('php://input');

        $xml = json_decode(json_encode(simplexml_load_string($xmlData, 'SimpleXMLElement', LIBXML_NOCDATA), JSON_UNESCAPED_UNICODE), true);
        $data = $request->all();
        Log::channel('wechat')->info('[event]:'.json_encode($data).";[xml]:".json_encode($xml));

        # 解密
        $res = WechatThirdModel::decryptMessage($xml['Encrypt'],$xml['AppId'],$data['timestamp'],$data['nonce'],$data['msg_signature']);
        $resXml = json_decode(json_encode(simplexml_load_string($res, 'SimpleXMLElement', LIBXML_NOCDATA), JSON_UNESCAPED_UNICODE), true);
        Log::channel('wechat')->info('[event-decrypt]:'.json_encode($resXml));


        $com_app_id = $resXml['AppId']??'';
        $info_type = $resXml['InfoType']??'';
        $component_verify_ticket = $resXml['ComponentVerifyTicket']??'';
        $authorizer_app_id = $resXml['AuthorizerAppid']??'';

        # 获取component_verify_ticket值
        if ($info_type == 'component_verify_ticket'){
            WechatComponentInfoModel::where("app_id",$com_app_id)->update(['component_verify_ticket'=>$component_verify_ticket]);
        }
        # unauthorized 解除授权
        if ($info_type == 'unauthorized'){
            WechatMerchantInfoModel::where("authorizer_app_id",$authorizer_app_id)->update(['merchant_status'=>2]);
        }

        return response('success');
    }

    /**
     * 消息与事件接收配置
     */
    public function callback(Request $request,$appid = 0){
        $data = $request->all();
        Log::channel('wechat')->info('[callback]:'.json_encode($data).";[appid]:".$appid);
    }

    /**
     * 授权回调
     */
    public function authCallback(Request $request){
        $data = $request->all();
        Log::channel('wechat')->info('[auth-callback]:'.json_encode($data));

        $com_app_id = config('wechat.componentAppId');
        $url = 'https://api.weixin.qq.com/cgi-bin/component/api_query_auth?component_access_token='.WechatComponentInfoModel::getComponentAccessToken($com_app_id);
        $param['component_appid']    = $com_app_id;
        $param['authorization_code'] = $data['auth_code']??'';
        $request = Http::post($url,$param);
        if ($request->getStatusCode() != 200){
            Log::channel('wechat_error')->info('[auth_code_callback-error]:'.json_encode($request));
        }
        $result = $request->json();
        if (isset($result['authorization_info']) && $result['authorization_info']){
            $insert['authorizer_app_id'] = $result['authorization_info']['authorizer_appid']??'';
            $insert['authorizer_access_token'] = $result['authorization_info']['authorizer_access_token']??'';
            $insert['authorizer_access_token_expires_time'] = $result['authorization_info']['expires_in'] + time();
            $insert['authorizer_refresh_token'] = $result['authorization_info']['authorizer_refresh_token']??'';
            $insert['func_info'] = json_encode($result['authorization_info']['func_info']);
            $insert['merchant_status'] = 1;
            $info = WechatMerchantInfoModel::where("authorizer_app_id",$insert['authorizer_app_id'])->first();
            if ($info){
                WechatMerchantInfoModel::where("authorizer_app_id",$insert['authorizer_app_id'])->update($insert);
            }else{
                WechatMerchantInfoModel::create($insert);
                # 更新商户信息
                WechatMerchantInfoModel::getMerchantInfo($insert['authorizer_app_id']);
            }
        }
        echo "授权成功";
    }
}
