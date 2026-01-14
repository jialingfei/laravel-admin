<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LogController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});


#日志查看
Route::get('/show-logs/{path?}', [LogController::class, 'showLogs']);
Route::get('/read-log/{path}/{file}', [LogController::class, 'readLog']);
