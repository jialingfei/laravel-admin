<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //角色
        $role = \App\Models\Role::create([
            'name' => '超级管理员',
            'guard_name' => 'admin',
            'describe' => '拥有所有权限'
        ]);

        //权限
        $permissions = [
            [
                'name' => 'App\Http\Controllers\Admin\ProfileController@index',
                'describe' => '控制面板',
                'child' => [
                    [
                        'name' => 'App\Http\Controllers\Admin\ProfileController@update',
                        'describe' => '修改个人资料'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\ProfileController@updatePasswordIndex',
                        'describe' => '修改密码页面'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\ProfileController@updatePassword',
                        'describe' => '修改密码'
                    ],
                ]
            ],
            [
                'name' => 'App\Http\Controllers\Admin\SystemController@user',
                'describe' => '系统管理-管理员',
                'child' => [
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@userData',
                        'describe' => '数据列表'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@userCreateForm',
                        'describe' => '添加页面'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@userCreate',
                        'describe' => '添加'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@userEditForm',
                        'describe' => '编辑页面'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@userEdit',
                        'describe' => '编辑'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@userStatusSet',
                        'describe' => '状态'
                    ]
                ]
            ],
            [
                'name' => 'App\Http\Controllers\Admin\SystemController@role',
                'describe' => '系统管理-角色管理',
                'child' => [
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@roleData',
                        'describe' => '数据列表'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@roleCreateForm',
                        'describe' => '添加页面'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@roleCreate',
                        'describe' => '添加'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@roleEditForm',
                        'describe' => '编辑页面'
                    ],
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@roleEdit',
                        'describe' => '编辑'
                    ]
                ]
            ],
            [
                'name' => 'App\Http\Controllers\Admin\SystemController@config',
                'describe' => '系统管理-站点配置',
                'child' => [
                    [
                        'name' => 'App\Http\Controllers\Admin\SystemController@configUpdate',
                        'describe' => '编辑'
                    ]
                ]
            ]
        ];

        foreach ($permissions as $pem1) {
            //生成一级权限
            $p1 = \App\Models\Permission::create([
                'name' => $pem1['name'],
                'describe' => $pem1['describe'],
                'guard_name' => 'admin',
            ]);
            //为角色添加权限
            $role->givePermissionTo($p1);

            if (isset($pem1['child'])) {
                foreach ($pem1['child'] as $pem2) {
                    //生成二级权限
                    $p2 = \App\Models\Permission::create([
                        'name' => $pem2['name'],
                        'describe' => $pem2['describe'],
                        'guard_name' => 'admin',
                        'pid' => $p1->id,
                    ]);
                    //为角色添加权限
                    $role->givePermissionTo($p2);
                }
            }
        }
        //为用户添加角色
        $admin = \App\Models\Admin::first();
        $admin->assignRole($role);
    }
}
