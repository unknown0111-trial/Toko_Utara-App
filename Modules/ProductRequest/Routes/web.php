<?php

Route::group(['middleware' => 'auth'], function () {
    Route::resource('product-requests', 'ProductRequestController')->only(['index', 'create', 'store', 'show']);
    Route::post('/product-requests/{product_request}/review', 'ProductRequestController@review')->name('product-requests.review');
    Route::post('/product-requests/{product_request}/fulfill', 'ProductRequestController@fulfill')->name('product-requests.fulfill');
});
