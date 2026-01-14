<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\IndexController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\KindeditorController;
use App\Http\Controllers\Admin\ResourceController;

Route::get ('/redirect/test',    [IndexController::class,'redirectTest']);



Route::get ('login',    [LoginController::class,'loginForm'])->name('admin.loginForm'); //登陆页面
Route::post('login',    [LoginController::class,'login'])->name('admin.login');         //登陆
Route::get('relogin',   [LoginController::class,'relogin'])->name('admin.relogin');         //重新登录
Route::get ('logout',   [LoginController::class,'logout'])->name('admin.logout');       //退出
Route::get('/',         [IndexController::class,'layout'])->name('admin.layout')->middleware('admin.login');           //布局
Route::get('/index',    [ProfileController::class,'index'])->name('admin.index')->middleware('admin.login');           //主页
Route::get('/profile',  [ProfileController::class,'editInfo'])->name('admin.profile')->middleware('admin.login');      //个人信息修改-页面


#登陆验证 && 权限验证
Route::group(['middleware' => ['admin.login','admin.hasRole']], function () {


    //=========================================================系统设置===============================================================
    Route::get('/system/user',              [SystemController::class,'user'])->name('admin.system.user');                           // 管理员
    Route::get('/system/role',              [SystemController::class,'role'])->name('admin.system.role');                           // 角色管理
    Route::get('/system/permission',        [SystemController::class,'permission'])->name('admin.system.permission');               // 权限管理

});


#登陆验证
Route::group(['middleware' => 'admin.login'], function () {


    Route::put('/profile/update', [ProfileController::class,'update'])->name('admin.profile.update');                   //个人信息修改
    Route::get('/profile/weiboAuth', [ProfileController::class,'weiboAuth'])->name('admin.weibo.auth');                 //微博授权页面
    Route::post('/profile/refreshToken', [ProfileController::class,'refreshToken'])->name('admin.weibo.refreshToken');  //刷新token

    //=========================================================系统设置===============================================================
    //系统设置--管理员
    Route::get('/system/user/data',         [SystemController::class,'userData'])->name('admin.system.user.data');              // 管理员列表
    Route::get('/system/user/createForm',   [SystemController::class,'userCreateForm'])->name('admin.system.user.createForm');  // 添加管理员页面
    Route::post('/system/user/create',      [SystemController::class,'userCreate'])->name('admin.system.user.create');          // 添加管理员
    Route::post('/system/user/status/set',  [SystemController::class,'userStatusSet'])->name('admin.system.user.status.set');   // 设置管理员状态
    Route::get('/system/user/editForm/{id}', [SystemController::class,'userEditForm'])->name('admin.system.user.editForm');     // 编辑管理员页面
    Route::put('/system/user/edit',         [SystemController::class,'userEdit'])->name('admin.system.user.edit');              // 编辑管理员
    //系统设置--角色管理
    Route::get('/system/role/data',         [SystemController::class,'roleData'])->name('admin.system.role.data');              // 获取角色列表
    Route::get('/system/role/createForm',   [SystemController::class,'roleCreateForm'])->name('admin.system.role.createForm');  // 添加角色页面
    Route::post('/system/role/create',      [SystemController::class,'roleCreate'])->name('admin.system.role.create');          // 添加角色
    Route::get('/system/role/editForm/{id}', [SystemController::class,'roleEditForm'])->name('admin.system.role.editForm');     // 编辑角色页面
    Route::put('/system/role/edit',         [SystemController::class,'roleEdit'])->name('admin.system.role.edit');              // 编辑角色
    //系统设置--权限管理
    Route::get('/system/permission/data',         [SystemController::class,'permissionData'])->name('admin.system.permission.data');              // 获取权限列表
    Route::get('/system/permission/createForm',   [SystemController::class,'permissionCreateForm'])->name('admin.system.permission.createForm');  // 添加权限页面
    Route::post('/system/permission/create',      [SystemController::class,'permissionCreate'])->name('admin.system.permission.create');          // 添加权限
    Route::get('/system/permission/editForm/{id}', [SystemController::class,'permissionEditForm'])->name('admin.system.permission.editForm');     // 编辑权限页面
    Route::put('/system/permission/edit',         [SystemController::class,'permissionEdit'])->name('admin.system.permission.edit');              // 编辑权限
    Route::post('/system/permission/sort',        [SystemController::class,'sort'])->name('admin.system.permission.sort');                        // 排序
    Route::delete('/system/permission/delete',      [SystemController::class,'delete'])->name('admin.system.permission.delete');                  // 删除

    //编辑器的操作
    Route::any('/kindeditor/upload/json',   [KindeditorController::class,'upload_json'])->name('kindeditor.upload_json');               //编辑器
    Route::any('/kindeditor/upload/file',   [KindeditorController::class,'file_manager_json'])->name('kindeditor.file_manager_json');   //编辑器
});
