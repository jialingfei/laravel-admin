<?php

namespace App\Http\Middleware;

use Closure;

class AdminHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        //1. 获取当前控制器和方法名：example：App\Http\Controllers\Admin\IndexController@layout
        $route =  \Route::current()->getActionName();

        //2. 获取当前登录管理员
        $admin = auth()->guard('admin')->user();

        //3. 拥有则放行，反之不让访问
        if($admin->can($route)){

            return $next($request);
        }else{

            //判断是否为 ajax 请求
            if(isset($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER["HTTP_X_REQUESTED_WITH"])=="xmlhttprequest")
            {
                // ajax 请求的处理方式
                return response()->json([
                    'code' => 1,
                    'msg' => '权限不足!',
                ]);
            }
            return response()->view('errors.auth');
        }
    }
}
