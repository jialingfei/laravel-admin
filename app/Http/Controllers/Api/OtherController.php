<?php

namespace App\Http\Controllers\Api;

use Symfony\Component\Panther\PantherTestCase;


class OtherController extends PantherTestCase{

    /**
     * 获取网页中所有请求
     */
    public function testCaptureRequests()
    {
        $url = 'http://www.gifshow.com/i/photo/lwx?userId=3311376103&photoId=97469111432';
        #$client = static::createPantherClient(
        $client = \Symfony\Component\Panther\Client::createChromeClient(
            '/usr/local/bin/chromedriver',[
                '--remote-debugging-port=9222',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--headless'
            ]
        );
        $crawler = $client->request('GET', $url);

        // 获取页面内容
        $content = $crawler->html();

        // 获取页面中的请求信息
        $requests = $client->getInternalResponse()->getRequests();
        print_r($requests);die;
        die;
        $url = 'http://www.gifshow.com/i/photo/lwx?userId=3311376103&photoId=97469111432';
        $this->browse(function (Browser $browser) use ($url){
            $browser->visit('https://tool.chinaz.com/Tools/unixtime.aspx')
                ->pause(2000); // 等待页面加载和请求完成

            // 获取页面加载后发起的所有请求
            $capturedRequests = $browser->driver->networkRequests;

            // 处理捕获的请求，输出请求信息
            foreach ($capturedRequests as $request) {
                echo "URL: " . $request['url'] . PHP_EOL;
                echo "Method: " . $request['method'] . PHP_EOL;
                echo "Headers: " . json_encode($request['headers']) . PHP_EOL;
                echo PHP_EOL;
            }
        });
    }

}
