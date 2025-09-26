<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WoohooOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


Route::get('/woohoo/products', [ProductController::class, 'getProducts']);  
Route::get('/woohoo/category/products/{categoryId}', [ProductController::class, 'getProductsByCategory']);  
Route::get('/woohoo/categories', [CategoryController::class, 'getCategories']);  
Route::post('/woohoo/order/create', [WoohooOrderController::class, 'createOrder']);  
Route::get('/woohoo/orders', [WoohooOrderController::class, 'getOrders']);  