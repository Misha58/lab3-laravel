<?php

use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\CommentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// REST API. Все адреса начинаются с /api, ответы в JSON.
// auth:api — запрос должен содержать токен Passport: заголовок Authorization: Bearer <токен>
Route::middleware('auth:api')->group(function () {

    // кто я (проверка токена)
    Route::get('/user', fn (Request $request) => [
        'id'       => $request->user()->id,
        'name'     => $request->user()->name,
        'email'    => $request->user()->email,
        'is_admin' => (bool) $request->user()->is_admin,
    ])->name('api.user');

    // города (основная сущность): GET список, GET один, POST добавить, PUT изменить
    Route::apiResource('cities', CityController::class)
        ->only(['index', 'show', 'store', 'update'])
        ->names('api.cities');

    // отзывы (вспомогательная сущность): GET список, GET один, POST добавить, PUT изменить
    Route::apiResource('comments', CommentController::class)
        ->only(['index', 'show', 'store', 'update'])
        ->names('api.comments');
});
