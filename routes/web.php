<?php

declare(strict_types=1);

use App\Http\Controllers\Storefront\CatalogueController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/shop', [CatalogueController::class, 'index'])->name('shop');
Route::get('/category/{slug}', [CatalogueController::class, 'category'])->name('category.show');
Route::get('/search', [CatalogueController::class, 'search'])->name('search');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
