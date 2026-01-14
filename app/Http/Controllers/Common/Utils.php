<?php
/*
 * 工具类
 * @author jzy
 * @version 1.0
 */

namespace App\Http\Controllers\Common;

use Carbon\Carbon;

class Utils
{
    const SMS_CODE_EXPIRE_TIME = 60;

    /*
     * @发送短信 验证码
     * @return response
     */
    public static function codeExpire($time)
    {
        $expire = abs((int)(new Carbon)->diffInSeconds($time, false));
        if ($expire > self::SMS_CODE_EXPIRE_TIME) {
            return true;
        }
        return false;
    }

    /*
     * 获取错误信息
     * @return string
     */
    public static function getError($array, $key, $default = null)
    {
        if (is_null($key)) {
            return $array;
        }
        if (isset($array[$key])) {
            return $array[$key];
        }
        foreach (explode('.', $key) as $segment) {
            if (! is_array($array) || ! array_key_exists($segment, $array)) {
                return value($default);
            }
            $array = $array[$segment];
        }
        return $array;
    }

    /*
     * 无限极分类
     * @return array
     */
    public static function findSubTree($cates,$id=0,$lev=1){
        //子孙数组
        $subtree = [];
        foreach ($cates as $v) {
            if($v['pid']==$id){
                $v['lev'] = $lev;
                $subtree[] = $v;
                $subtree = array_merge ($subtree,self::findSubTree($cates,$v['id'],$lev+1));
            }
        }
        return $subtree;
    }

}
