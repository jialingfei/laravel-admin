<?php
/**
 * 登陆
 *
 * @author      jinzhanyou
 * @version     1.0
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /**
     * 登录表单
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function loginForm()
    {
        return view('admin.login.index');
    }

    /**
     * 用于登录的字段
     * @return string
     */
    public function username()
    {
        return 'username';
    }

    /**
     * 登陆
     */
    public function login(Request $request)
    {
        $request->validate([
            $this->username() => 'required|string',
            'password' => 'required|string',
            'captcha'  => 'required|captcha'
        ]);

        $credentials = $request->only('username', 'password');
        if (!Auth::attempt($credentials)) {
            return back()->withErrors('账号密码错误！')->withInput();
        }
        $admin = Auth::user();
        if (!isset($admin->roles[0])){
            return back()->withErrors('账户未配置角色，请联系管理员处理！')->withInput();
        }
        if ($admin->status != 1){
            return back()->withErrors('账户异常，禁止登陆！')->withInput();
        }

        $admin->last_ip    = $request->ip();
        $admin->logined_at = date('Y-m-d H:i:s',time());
        $admin->save();
        $request->session()->regenerate();
        return redirect()->intended('/admin');
    }



    /**
     * 登录成功后的跳转地址
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function redirectTo()
    {
        return route('admin.layout');
    }

    /**
     * Log the user out of the application.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->invalidate();

        return redirect(route('admin.login'));
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return \Illuminate\Contracts\Auth\StatefulGuard
     */
    protected function guard()
    {
        return Auth::guard();
    }

    /**
     * 登录成功后更新ip
     * @return void
     */
    protected function authenticated(Request $request, $user)
    {
        $user->last_ip = $request->getClientIp();
        $user->logined_at = date('Y-m-d H:i:s');
        $user->save();
    }

    public function relogin(){
        echo "<script>parent.location.href='/admin';</script>";
    }

}
