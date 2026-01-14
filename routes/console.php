<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Api\WeiBoController;
use App\Http\Controllers\Api\TaobaoController;
use App\Http\Controllers\Api\WbReportController;
use App\Http\Controllers\Api\WeiBoDspController;
use App\Http\Controllers\Api\UcController;
use App\Http\Controllers\Api\UcReportController;
use App\Http\Controllers\Api\JdController;
use App\Http\Controllers\Api\PddController;
use App\Http\Controllers\Api\TtController;
use App\Http\Controllers\Api\KuaiShouController;



//Artisan::command('inspire', function () {
//    $this->comment(Inspiring::quote());
//})->purpose('Display an inspiring quote');


//php artisan weibo_track -- 线索上报
Artisan::command('weibo_track', function () {
    $weibo = new WeiBoController();
    $weibo->track();
});
