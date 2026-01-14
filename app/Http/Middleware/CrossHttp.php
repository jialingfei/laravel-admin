<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CrossHttp
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // 允许 $originarr 数组内的 域名跨域访问
        header('Access-Control-Allow-Origin: *');
        // 响应类型
        header('Access-Control-Allow-Methods:POST,GET,OPTIONS');
        // 带 cookie 的跨域访问
        header('Access-Control-Allow-Credentials: true');
        // 响应头设置
        header('Access-Control-Allow-Headers:*');
        if(strtoupper($_SERVER['REQUEST_METHOD'])== 'OPTIONS'){
            echo '不处理';
            exit;
        }
        Log::info('111111-cros');

        $origin = $request->server('HTTP_ORIGIN') ? $request->server('HTTP_ORIGIN') : '';#delete
        return $next($request);
    }
//    public function handle(Request $request, Closure $next)
//    {
//        $response = $next($request);
//        $origin = $request->server('HTTP_ORIGIN') ? $request->server('HTTP_ORIGIN') : '';
//
//        Log::info('跨域中间件:'.$origin);#delete
//
//        $allow_origin = [
//            'https://sc.click.palm-ad.cn',
//        ];
//        if (in_array($origin, $allow_origin)) {
//            Log::info('2-跨域中间件:'.$origin);#delete
//            $response->header('Access-Control-Allow-Origin', $origin);
//            $response->header('Access-Control-Allow-Headers', 'Origin, Content-Type, Cookie, X-CSRF-TOKEN, Accept, Authorization, X-XSRF-TOKEN');
//            $response->header('Access-Control-Expose-Headers', 'Authorization, authenticated');
//            $response->header('Access-Control-Allow-Methods', 'GET, POST, PATCH, PUT, OPTIONS');
//            $response->header('Access-Control-Allow-Credentials', 'true');
//        }
//        return $response;
//    }
}
