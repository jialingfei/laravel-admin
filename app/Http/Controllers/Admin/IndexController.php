<?php
/**
 * 后台首页
 *
 * @author      jinzhanyou
 * @version     1.0
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;

class IndexController extends Controller
{
    /**
     * 后台布局
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function layout()
    {
        $user = \Auth::user();
        $permissionIds = $user->getAllPermissions()->pluck('id')->toArray();
        $permission = Permission::whereIn('id',$permissionIds)->orderBy('sort','desc')->get()->toArray();
        $permission = $this->findSons($permission);

        return view('admin.layout')
            ->with('username',$user->name)
            ->with('permission',$permission);
    }


    public function redirectTest(Request $request)
    {
        $agent = $request->header('User-Agent');
        if (preg_match('/(iPhone|iPod|iPad|Android|webOS|BlackBerry|IEMobile|Opera Mini)/i', $agent)) {
            $url = 'openapp.jdmobile://virtual?params={"category":"jump","des":"m","url":"https://union-click.jd.com/jdc?e=2%5E14115226%5E__DID__%5E__AID__%5E__CID__%5E__CALLBACK_PARAM__&p=JF8BANQJK1olXwUEXFlUAUwfAl8IGloSWg4FVF1UC0sQB19MRANLAjZbERscSkAJHTdNTwcKBlMdBgABFksWAmgPE1wVXg8BVFlZFxJSXzI4EiYSJHgcBiA9Sg9rezkJQlIcFA9GNFJROE4XAm4BHVsXXA4yV19fCUgXBm4IGmslXQUyFTBdC00RCmoBEmsXXAcHXFdaDEsSM28PHVMQWw4LV11cAE8nBG8BK4yq4NOL74n7mZO_om4JG2slbQUyU15UHE1lQj0cHSklbQYyVG5tCkoWB2Y4Kw","keplerID":"kpl_jdjdtg00000984"}';
        } else {
            $url = 'https://union-click.jd.com/jdc?e=2%5E14115226%5E__DID__%5E__AID__%5E__CID__%5E__CALLBACK_PARAM__&p=JF8BANQJK1olXwUEXFlUAUwfAl8IGloSWg4FVF1UC0sQB19MRANLAjZbERscSkAJHTdNTwcKBlMdBgABFksWAmgPE1wVXg8BVFlZFxJSXzI4EiYSJHgcBiA9Sg9rezkJQlIcFA9GNFJROE4XAm4BHVsXXA4yV19fCUgXBm4IGmslXQUyFTBdC00RCmoBEmsXXAcHXFdaDEsSM28PHVMQWw4LV11cAE8nBG8BK4yq4NOL74n7mZO_om4JG2slbQUyU15UHE1lQj0cHSklbQYyVG5tCkoWB2Y4Kw';
        }
        return redirect($url);
    }




    //内部方法-===========================================================================================================
    //递归寻找子集,多维数组
    protected function findSons($cates,$id=0,$lev=1)
    {
        //子孙数组
        $subtree = [];
        foreach ($cates as $v) {
            if($v['pid']==$id){
                $v['lev'] = $lev;
                $v['children'] = self::findSons($cates,$v['id'],$lev+1);
                $subtree[] = $v;
            }
        }
        return $subtree;
    }

}
