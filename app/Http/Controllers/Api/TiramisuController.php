<?php
namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\WechatComponentInfoModel;
use App\Models\WechatMerchantAdUnitModel;
use App\Models\WechatMerchantCategoryBlackModel;
use App\Models\WechatMerchantInfoModel;
use Illuminate\Http\Request;

/**
 * tiramisu接口
 */
class TiramisuController extends Controller
{
    public function TrTest(){
        return view("tr_test.onLine");
    }

    public function test(Request $request){
        $type = $request->get('type')??0;
        $com_app_id = 'wxedd46b214de98d22';

        # component_access_token 获取第三方token
        if ($type == 1){
            $res = WechatComponentInfoModel::getComponentAccessToken($com_app_id);
            print_r($res);die;
        }
        # pre_auth_code 获取预授权码
        if ($type == 2){
            WechatComponentInfoModel::getComponentPreAuthCode($com_app_id);
        }
        # url 获取授权路径
        if ($type == 3){
            $res = WechatComponentInfoModel::getAuthUrl(1);
            echo "<div style='margin:0 auto;'><h2><a target='_blank' href='{$res}'>授权</a></h2></div>";die;
        }
        # get merchant token 获取商户token
        if ($type == 4){
            $res = WechatMerchantInfoModel::getMerchantToken('wx5b506434648bc6c1');
            print_r($res);die;
        }
        # get merchant info 获取商户信息
        if ($type == 5){
            $res = WechatMerchantInfoModel::getMerchantInfo('wx9985d79535a24c43');
            print_r($res);die;
        }
        # get merchant check open 检测是否可以开通
        if ($type == 6){
            $res = WechatMerchantInfoModel::checkMerchantCanOpenPublisher('wx5b506434648bc6c1');
            print_r($res);die;
        }
        # agencyCreatePublisher merchant 开通流量主
        if ($type == 7){
            $res = WechatMerchantInfoModel::agencyCreatePublisher('wx5b506434648bc6c1');
            print_r($res);die;
        }
        # setMerchantShareRatio merchant 设置商户-第三方分佣
        if ($type == 8){
            $res = WechatMerchantInfoModel::setMerchantShareRatio('wx5b506434648bc6c1',20);
            print_r($res);die;
        }
        # getMerchantShareRatio merchant 查询分佣-商户-服务商
        if ($type == 9){
            $res = WechatMerchantInfoModel::getMerchantShareRatio('wx5b506434648bc6c1');
            print_r($res);die;
        }
        # setShareRatio 第三方设置默认分佣比例
        if ($type == 10){
            $res = WechatComponentInfoModel::setShareRatio(21);
            print_r($res);die;
        }
        # 获取原生模板广告模板类型
        if ($type == 11){
            $res = WechatMerchantInfoModel::getAgencyGetTmplType('wx5b506434648bc6c1');
            print_r($res);die;
        }
        # 创建广告位
        if ($type == 12){
            $res = WechatMerchantAdUnitModel::addAdunit('wx5b506434648bc6c1','tiramisu-test-1','SLOT_ID_WEAPP_BANNER');
            print_r($res);die;
        }
        # 编辑广告位
        if ($type == 13){
            $res = WechatMerchantAdUnitModel::setAdUnit('wx5b506434648bc6c1','tiramisu-test-1','adunit-04a286aaed8xxxx','AD_UNIT_STATUS_ON');
            print_r($res);die;
        }
        # 获取广告单元代码
        if ($type == 14){
            $res = WechatMerchantAdUnitModel::getAdUnitCode('wx5b506434648bc6c1','adunit-04a286aaed8xxxx');
            print_r($res);die;
        }
        # 设置商户封面广告
        if ($type == 15){
            $res = WechatMerchantAdUnitModel::setCoverAd('wx5b506434648bc6c1',1);
            print_r($res);die;
        }
        # 设置商户黑名单
        if ($type == 16){
            $res = WechatMerchantCategoryBlackModel::setMerchantBlackList('wx5b506434648bc6c1','CHESS|ADULT_SUPPLIES');
            print_r($res);die;
        }
        # 获取模版列表
        if ($type == 17){
            $res = WechatComponentInfoModel::getTempList();
            print_r($res);die;
        }
        # 获取服务商默认分佣比例
        if ($type == 18){
            $res = WechatComponentInfoModel::getShareRatio('wxedd46b214de98d22');
            print_r($res);die;
        }

    }
}
