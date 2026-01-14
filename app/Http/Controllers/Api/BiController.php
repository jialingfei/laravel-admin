<?php
namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\BiQuestionnaireModel;
use Illuminate\Http\Request;

/**
 * bi-问卷
 */
class BiController extends Controller
{
    /**
     * 问卷添加
     */
    public function questionnaire(Request $request){
        $insert['name'] = $request->get('name')??'';
        $insert['phone'] = $request->get('phone')??'';
        $insert['email'] = $request->get('email')??'';
        $insert['company_name'] = $request->get('company_name')??'';
        $insert['industry'] = $request->get('industry')??'';
        $insert['platform'] = $request->get('platform')??'';
        $insert['budget'] = $request->get('budget')??'';
        $insert['ip'] = $request->ip(); # 一分钟5次
        if (!$insert['name'] || !$insert['phone'] || !$insert['email'] || !$insert['company_name'] || !$insert['industry'] || !$insert['platform'] || !$insert['budget'] ) {
            return ajax_return_error('有必选项未填写');
        }
        if(strlen($insert['phone']) != 11) return ajax_return_error('手机号格式不正确');
        #判断次数
        $nowTime = time();
        $startDate = date('Y-m-d H:i:00',$nowTime);
        $endDate = date('Y-m-d H:i:59',$nowTime);
        $num = BiQuestionnaireModel::where("ip",$insert['ip'])->whereBetween('created_at', [$startDate,$endDate])->count();
        if ($num > 5) return ajax_return_error("操作频繁，请稍后再试～");

        $info = BiQuestionnaireModel::where("phone",$insert['phone'])->first();
        if ($info) return ajax_return_error('该手机号已经填过问卷了～');


        BiQuestionnaireModel::create($insert);
        return ajax_return_ok('添加成功');
    }
}
