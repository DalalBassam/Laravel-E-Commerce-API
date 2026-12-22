<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\CartController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\LookupsController;
use Illuminate\Http\Request;
use App\Http\Controllers\API\ProductController as APIProductController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\AccountUserController;
use App\Http\Controllers\API\CheckoutController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\AddressController;
use Illuminate\Support\Facades\Storage;



Route::get('/private-image/{path}', function (string $path) {
    if (!Storage::disk('private')->exists($path)) {
        abort(404);
    }

    $fullPath = Storage::disk('private')->path($path);

    return response(
        Storage::disk('private')->get($path),
        200
    )->header('Content-Type', mime_content_type($fullPath));
})->where('path', '.*')->name('private.image');

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
Route::get('/products/featured', [APIProductController::class, 'featuredProducts']);
Route::get('/products/{slug}', [APIProductController::class, 'show']);
Route::get('/products', [APIProductController::class, 'index']);
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/get-categories', [LookupsController::class, 'getCategories']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);
Route::prefix('cart')->middleware('auth:sanctum')->group(function () {
    Route::get('/user', [CartController::class, 'getUserCart']);
});


Route::prefix('cart')->group(function () {
    Route::post('/merge', [CartController::class, 'mergeCart']);
    Route::post('/add/{product}', [CartController::class, 'addToCart']);
    Route::get('/', [CartController::class, 'getCart']);
    Route::post('/{cartItem}', [CartController::class, 'updateCartItem']);
    Route::delete('{cartItem}', [CartController::class, 'removeCartItem']);
    Route::delete('/', [CartController::class, 'clearCart']);
});

Route::get('/get-session-id', [CartController::class, 'getSessionId']);


Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', [AccountUserController::class, 'show']);
    Route::put('/user/info', [AccountUserController::class, 'updateUserInformation']);
    Route::put('/update-password', [AccountUserController::class, 'updatePassword']);
});
Route::prefix('addresses')->middleware('auth:sanctum')->group(function () {
    Route::post('/', [AddressController::class, 'store']);
    Route::get('/user', [AddressController::class, 'index']);
    Route::post('/{id}/set-default', [AddressController::class, 'setDefault']);
    Route::delete('/{id}', [AddressController::class, 'delete']);
});

Route::post('/checkout/process', [CheckoutController::class, 'process']);
Route::get('/orders-user/{id}', [CheckoutController::class, 'getOrderUser']);

Route::get('cities', [LookupsController::class, 'getCities']);

Route::prefix('user/orders')->group(function () {
    Route::get('/', [OrderController::class, 'getUserOrders']);
    Route::get('/{id}', [OrderController::class, 'findByIdUserOrder']);
    Route::put('/{id}/cancel', [OrderController::class, 'cancelOrder']);
    Route::get('/counts', [OrderController::class, 'getOrderCountsByStatus']);
});
