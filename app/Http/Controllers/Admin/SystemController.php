<?php
/**
 * 系统设置
 *
 * @author      wzx
 * @version     1.0
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Common\Utils;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminCreateRequest;
use App\Http\Requests\ConfigUpdateRequest;
use Illuminate\Http\Request;
use App\Http\Requests\AdminEditRequest;
use App\Http\Requests\RoleCreateRequest;
use App\Http\Requests\RoleEditRequest;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Permission;

class SystemController extends Controller
{
//===============================================管理员管理===========================================
    /*
     * 管理员设置
     * @return View
     */
    public function user()
    {
        $roles = Role::select('name')->get();
        return view('admin.system.user.user')->with('roles', $roles);
    }

    /*
     * 获取管理员数据
     * @return array
     */
    public function userData(Request $request)
    {
        $model = Admin::query();
        if ($request->get('username')) {
            $model->where('username', 'like', '%' . $request->get('username') . '%');
        }
        if ($request->get('name')) {
            $model->where('name', 'like', '%' . $request->get('name') . '%');
        }
        if ($request->get('phone')) {
            $model->where('phone', $request->get('phone'));
        }
        if ($request->get('email')) {
            $model->where('phone', $request->get('email'));
        }
        if ($request->get('role')) {
            $model->role($request->get('role'));
        }
        if ($request->get('status')) {
            $model->where('status', $request->get('status'));
        }
        $result = $model->orderBy('id', 'desc')
            ->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        $result['data'] = $this->setAdminRole($result['data']);
        $data = [
            'code' => 0,
            'msg' => '',
            'count' => $result['total'],
            'data' => $result['data']
        ];
        return response()->json($data);
    }

    /*
     * 设置角色
     * @return array
     */
    private function setAdminRole($data)
    {
        foreach ($data as $key => $item) {
            $admin = Admin::find($item['id']);
            $role = $admin->getRoleNames();
            foreach ($role as $val) {
                $data[$key]['role'] = $val;
            }
        }
        return $data;
    }

    private function getAdminRoleName($admin)
    {
        $role = $admin->getRoleNames();
        $rl = '';
        foreach ($role as $val) {
            $rl = $val;
        }
        return $rl;
    }

    /*
     * 创建管理员页面
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function userCreateForm()
    {
        $roles = Role::get();
        return view('admin.system.user.create')->with('roles', $roles);
    }

    /*
     * 创建管理员
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function userCreate(AdminCreateRequest $request)
    {
        $data = $request->all();
        $data['password'] = bcrypt($data['password']);
        $admin = Admin::create($data);
        $r = Role::where('id', '=', $data['role'])->firstOrFail();
        $admin->assignRole($r);
        return redirect()->to(route('admin.system.user'))->with(['status' => '添加账号成功']);
    }

    /*
     * 编辑管理员
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function userEditForm($id)
    {
        $admin = Admin::findOrFail($id);
        $roles = Role::get(); // 获取所有角色
        return view('admin.system.user.edit')
            ->with('roles', $roles)
            ->with('admin', $admin);
    }

    /*
     * 编辑管理员
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function userEdit(AdminEditRequest $request)
    {
        $id = $request->get('id');
        $admin = Admin::findOrFail($id);
        $admin->name = $request->get('name');
        #$admin->email = $request->get('email');
        #$admin->phone = $request->get('phone');
        if ($request->get('password')){
            $admin->password = bcrypt($request->get('password'));
        }
        $admin->status = $request->status;
        $admin->save();
        $admin->roles()->detach();
        $admin->roles()->sync($request->get('role'));
        return redirect()->to(route('admin.system.user'))->with(['status' => '更新成功']);
    }

    /*
     * 设置用户状态
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function userStatusSet(Request $request)
    {
        if (!$request->get('id')) {
            return response()->json([
                'code' => self::RESPONSE_CODE_ERROR,
                'msg' => '更新失败!',
            ]);
        }
        $id = $request->get('id');
        $admin = Admin::find($id);
        if ($admin->status == 1) {
            $admin->status = 2;
        } else {
            $admin->status = 1;
        }
        if (!$admin->save()) {
            return response()->json([
                'code' => self::RESPONSE_CODE_ERROR,
                'msg' => '更新失败!',
            ]);
        }
        return response()->json([
            'code' => self::RESPONSE_CODE_SUCCESS,
            'msg' => '更新成功!',
        ]);
    }
//===============================================角色管理===========================================
    /*
     * 角色管理
     * @return View
     */
    public function role()
    {
        return view('admin.system.role.role');
    }

    /*
     * 获取角色数据
     */
    public function roleData(Request $request)
    {
        $model = Role::query();
        if ($request->get('name')) {
            $model->where('name', 'like', '%' . $request->get('name') . '%');
        }
        $result = $model->orderBy('id')
            ->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        $data = [
            'code' => 0,
            'msg' => '',
            'count' => $result['total'],
            'data' => $result['data']
        ];
        return response()->json($data);
    }

    /*
     * 创建角色页面
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function roleCreateForm()
    {
        $permissions = Permission::orderBy('sort','desc')->get();
        return view('admin.system.role.create')->with('permissions', $permissions);
    }

    /*
     * 创建角色
     * @return void
     */
    public function roleCreate(RoleCreateRequest $request)
    {
        $data = $request->all();
        $permissions = $data['permissions'];
        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'admin',
            'describe' => $data['describe']
        ]);

        if (!empty($permissions)){
            $p = Permission::whereIn('id', $permissions)->pluck('id');
            $role->givePermissionTo($p);
        }

        return redirect()->to(route('admin.system.role'))->with(['status' => '创建成功']);
    }

    /*
     * 编辑角色页
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function roleEditForm($id)
    {
        $role = Role::findOrFail($id);
        $permissions = Permission::orderBy('sort','desc')->get();
        //获取当前角色的所有权限
        $rolePermission = $role->permissions->pluck('id')->toArray();
        return view('admin.system.role.edit')
            ->with('rolePermission', $rolePermission)
            ->with('permissions', $permissions)
            ->with('role', $role);
    }

    /*
     * 编辑角色
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function roleEdit(RoleEditRequest $request)
    {
        $id = $request->get('id');
        $role = Role::findOrFail($id);
        $request->except(['permissions']);
        $permissions = $request->get('permissions');
        $role->name = $request->get('name');
        $role->describe = $request->get('describe');
        $role->guard_name = 'admin';
        $role->save();
        $all = Permission::all()->pluck('id');
        $role->revokePermissionTo($all);
        foreach ($permissions as $permission) {
            $p = Permission::where('id', '=', $permission)->firstOrFail(); //从数据库中获取相应权限
            $role->givePermissionTo($p);  // 分配权限到角色
        }
        return redirect()->to(route('admin.system.role'))->with(['status' => '更新成功']);
    }

//===============================================权限管理===========================================
    /*
     * 权限管理
     */
    public function permission()
    {
        return view('admin.system.permission.index');
    }

    /*
     * 获取权限数据
     */
    public function permissionData(Request $request)
    {
        $model  = Permission::query();
        $result = $model->orderBy('sort','desc')->get()->toArray();

        $data = Utils::findSubTree($result);
        $data = [
            'code'  => 0,
            'msg'   => '',
            'data'  => $data
        ];
        return response()->json($data);
    }

    /*
     * 创建权限页面
     */
    public function permissionCreateForm()
    {
        $permissions = Permission::orderBy('sort','desc')->select('id','name','pid')->get()->toArray();
        $permissions = Utils::findSubTree($permissions);
        return view('admin.system.permission.create')->with('permissions', $permissions);
    }

    /*
     * 创建权限
     * @return void
     */
    public function permissionCreate(Request $request)
    {
        $data = $request->all();
        $res  = permission::create([
            'name' => $data['name'],
            'guard_name' => 'admin',
            'describe'   => $data['describe'],
            'pid'  => $data['pid'],
            'path'  => $data['path']
        ]);
        if (!$res) {
            return redirect()->to(route('admin.system.permission'))->withErrors('系统错误');
        }
        return redirect()->to(route('admin.system.permission'))->with(['status' => '创建成功']);
    }

    /*
     * 编辑权限页
     */
    public function permissionEditForm($id)
    {
        $permission  = Permission::findOrFail($id);
        $permissions = Permission::orderBy('sort','desc')->select('id','name','pid')->get()->toArray();
        $permissions = Utils::findSubTree($permissions);
        return view('admin.system.permission.edit')
            ->with('permission', $permission)
            ->with('permissions', $permissions);
    }

    /*
     * 编辑权限
     */
    public function permissionEdit(Request $request)
    {
        $id = $request->get('id');
        $permission = permission::findOrFail($id);

        $permission->name = $request->get('name');
        $permission->describe = $request->get('describe');
        $permission->guard_name = 'admin';
        $permission->pid = $request->get('pid');
        $permission->path= $request->get('path');

        if (!$permission->save()){
            return redirect()->to(route('admin.system.permission'))->withErrors('系统错误');
        }
        return redirect()->to(route('admin.system.permission'))->with(['status' => '更新成功']);
    }
    /*
     * 排序
     */
    public function sort(Request $request)
    {
        $id   = $request->get('id');
        $sort = $request->get('sort');
        if (!$id) {
            return response()->json([
                'code'=> self::RESPONSE_CODE_ERROR,
                'msg' => '参数错误',
            ]);
        }

        $res = Permission::where('id',$id)->update(['sort'=>$sort]);
        if (!$res) {
            return response()->json([
                'code'=> self::RESPONSE_CODE_ERROR,
                'msg' => '修改失败',
            ]);
        }
        return response()->json([
            'code'=> self::RESPONSE_CODE_SUCCESS,
            'msg' => '修改成功',
        ]);
    }
    /*
     * 排序
     */
    public function delete(Request $request)
    {
        $id = $request->get('id');
        if (!$id) {
            return response()->json([
                'code' => self::RESPONSE_CODE_ERROR,
                'msg' => '删除失败',
            ]);
        }

        //如果有子类的话不能删除
        $res = Permission::where('pid',$id)->count();
        if ($res){
            return response()->json([
                'code' => self::RESPONSE_CODE_ERROR,
                'msg' => '有子类，删除失败',
            ]);
        }

        $result = Permission::destroy($id);
        if ($result) {
            return response()->json([
                'code' => self::RESPONSE_CODE_SUCCESS,
                'msg' => '删除成功',
            ]);
        }
        return response()->json([
            'code' => self::RESPONSE_CODE_ERROR,
            'msg' => '删除失败',
        ]);
    }

//===============================================站点配置===========================================
    /*
     * 站点配置
     * @return view
     */
    public function config()
    {
        $config = Config::query();
        $data = $config->first();
        return view('admin.system.config.index')
            ->with('config', $data);
    }

    /*
     * 站点配置 更新
     * @return json
     */
    public function configUpdate(ConfigUpdateRequest $request)
    {
        $config = Config::query();
        $config = $config->first();
        if (!$config) {
            Config::create([
                'name' => $request->get('name'),
                'description' => $request->get('description'),
                'qr_code' => $request->get('qr_code'),
                'code' => $request->get('code'),
                'tel' => $request->get('tel'),
                'email' => $request->get('email'),
                'address' => $request->get('address'),
                'keyword' => $request->get('keyword')
            ]);
            return redirect()->to(route('admin.system.config'))->with(['status' => '配置成功']);
        } else {
            $config->name = $request->get('name');
            $config->description = $request->get('description');
            $config->qr_code = $request->get('qr_code');
            $config->code = $request->get('code');
            $config->tel = $request->get('tel');
            $config->email = $request->get('email');
            $config->address = $request->get('address');
            $config->keyword = $request->get('keyword');
            $config->save();
        }

        return redirect()->to(route('admin.system.config'))->with(['status' => '配置成功']);
    }
}
