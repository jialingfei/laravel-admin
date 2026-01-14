<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BiController;





//Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//    return $request->user();
//});

//====================================== bi问卷 ================================
Route::any('/bi/questionnaire',[BiController::class,'questionnaire']);         #bi问卷


