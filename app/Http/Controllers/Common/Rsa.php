<?php
/**
 * RSA非对称加密
 *
 * @author      wzx
 * @version     1.0
 */

namespace App\Http\Controllers\Common;

class Rsa
{
    /**
     * 格式化公钥
     * @param $publicKey string 公钥
     * @return string
     */
    public static function formatterPublicKey($publicKey)
    {
        if (strpos($publicKey, '-----BEGIN PUBLIC KEY-----')!==false) return $publicKey;
        $str = chunk_split($publicKey, 64, PHP_EOL);
        $publicKey = "-----BEGIN PUBLIC KEY-----".PHP_EOL.$str."-----END PUBLIC KEY-----";
        return $publicKey;
    }

    /**
     * 格式化私钥
     * @param $privateKey string 私钥
     * @return string
     */
    public static function formatterPrivateKey($privateKey)
    {
        if (strpos($privateKey, '-----BEGIN RSA PRIVATE KEY-----')!==false) return $privateKey;
        $str = chunk_split($privateKey, 64, PHP_EOL);
        $privateKey = "-----BEGIN RSA PRIVATE KEY-----".PHP_EOL.$str."-----END RSA PRIVATE KEY-----";
        return $privateKey;
    }

    /**
     * 公钥加密（分段加密）
     * @param $str string 需要加密字符串
     * @param $publicKey string 公钥
     * @return string
     */
    public static function encrypt($str, $publicKey) {
        $crypted = [];
        $dataArray = str_split($str, 128);
        foreach($dataArray as $subData){
            $subCrypted = null;
            openssl_public_encrypt($subData, $subCrypted, static::formatterPublicKey($publicKey));
            $crypted[] = $subCrypted;
        }
        $crypted = implode('',$crypted);
        return base64_encode($crypted);
    }

    /**
     * 私钥解密（分段解密）
     * @param $encryptstr string 加密字符串
     * @param $privateKey string 私钥
     * @return string
     */
    public static function decrypt($encryptstr, $privateKey) {
        $encryptstr = base64_decode($encryptstr);
        $decrypted = [];
        $dataArray = str_split($encryptstr, 256);
        foreach($dataArray as $subData){
            $subDecrypted = null;
            openssl_private_decrypt($subData, $subDecrypted, static::formatterPrivateKey($privateKey));
            $decrypted[] = $subDecrypted;
        }
        $decrypted = implode('',$decrypted);
        return $decrypted;
    }

    /**
     * 私钥签名
     * @param $string string 待签名字符串
     * @param $privateKey string 私钥
     * @return string
     */
    public static function sign($string, $privateKey)
    {
        $sign = '';
        openssl_sign($string, $sign, static::formatterPrivateKey($privateKey), 'SHA256');
        return base64_encode($sign);
    }

    /**
     * 公钥验签
     * @param $string string 待签名字符串
     * @param $publicKey string 公钥
     * @return bool
     */
    public static function verifySign($string, $signStr, $publicKey)
    {
        $result = openssl_verify($string, base64_decode($signStr), static::formatterPublicKey($publicKey), 'SHA256');
        return $result === 1;
    }
}
