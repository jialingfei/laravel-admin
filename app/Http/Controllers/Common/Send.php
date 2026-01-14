<?php
/*
 * 发送短信
 * @author jzy
 * @version 1.0
 */

namespace App\Http\Controllers\Common;

use GuzzleHttp\Client;

class Send
{
    /*
     * @发送短信 验证码
     * @return response
     */
    public static function code($mobile, $code)
    {
        $client = new Client();
        $response = $client->request('POST', config('send.uri'), [
            'form_params' => [
                'username' => config('send.username'),
                'password_md5' => md5(config('send.secret')),
                'apikey' => config('send.key'),
                'mobile' => $mobile,
                'content' => '【XXXX】 您的验证码为：' . $code . '，该验证码一分钟内有效，请勿泄露他人。',
                'encode' => 'utf-8'
            ]
        ]);
        $response = $response->getBody()->getContents();
        if (str_contains($response, 'success')) {
            return true;
        }
        return false;
    }
}
