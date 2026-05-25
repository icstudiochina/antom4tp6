<?php
use think\facade\Route;

Route::post('payment/create', 'Youweito\AntomPay\PaymentController@create');
Route::get('payment/return', 'Youweito\AntomPay\PaymentController@return');
Route::post('payment/notify', 'Youweito\AntomPay\NotifyController@handle');
