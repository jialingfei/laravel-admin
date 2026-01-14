<?php
/**
 * 个人信息
 *
 * @author      jinzhanyou
 * @version     1.0
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Admin;
use App\Models\PageImgModel;
use App\Models\PageLinkModel;
use App\Models\TbOrderListModel;
use App\Models\UcAppsModel;
use App\Models\WbAppsModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->rolesArr = config('param.roles');#超级管理员角色id
    }

    /**
     * 个人资料
     */
    public function index()
    {


        return view('admin.profile.edit');
    }



//===========================以下废弃1=========================
    /**
     * 个人资料编辑页面
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function editInfo()
    {
        return view('admin.profile.edit')->with('admin', \Auth::user());
    }

    /**
     * 个人资料更新
     * @param  \Illuminate\Http\Request $request
     */
    public function update(ProfileUpdateRequest $request)
    {
        $data = $request->except(['role', 'username']);
        $id = $request->get('id');
        if (!$id) {
            return redirect()->to(route('admin.profile'))->withErrors('更新失败');
        }
        $admin = Admin::findOrFail($id);
        if ($admin->update($data)) {
            return redirect()->to(route('admin.profile'))->with(['status' => '更新用户成功']);
        }
        return redirect()->to(route('admin.profile'))->withErrors('系统错误');
    }

}
