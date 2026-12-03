<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ColourController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SizeController;
use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/shop', 'pages.coming-soon', ['title' => 'Shop'])->name('shop');
Route::view('/cart', 'pages.coming-soon', ['title' => 'Shopping Bag'])->name('cart.index');
Route::view('/about', 'pages.coming-soon', ['title' => 'About'])->name('about');
Route::view('/contact', 'pages.coming-soon', ['title' => 'Contact'])->name('contact');
Route::view('/shipping', 'pages.coming-soon', ['title' => 'Shipping & Returns'])->name('shipping');
Route::view('/privacy', 'pages.coming-soon', ['title' => 'Privacy Policy'])->name('privacy');
Route::view('/terms', 'pages.coming-soon', ['title' => 'Terms & Conditions'])->name('terms');

Route::get('/dashboard', function (Request $request) {
    return $request->user()->isAdministrative()
        ? redirect()->route('admin.dashboard')
        : view('dashboard');
})->middleware(['auth'])->name('dashboard');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super-administrator,store-administrator,inventory-manager,order-manager'])
    ->group(function () {
        Route::get('/', DashboardController::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');
        Route::redirect('/dashboard', '/admin');

        Route::get('/products', [ProductController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('products.index');

        Route::middleware('permission:products.manage')->group(function () {
            Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
            Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        });

        Route::middleware('permission:categories.manage')->group(function () {
            Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/sizes', [SizeController::class, 'index'])->name('sizes.index');
            Route::post('/sizes', [SizeController::class, 'store'])->name('sizes.store');
            Route::get('/sizes/{size}/edit', [SizeController::class, 'edit'])->name('sizes.edit');
            Route::put('/sizes/{size}', [SizeController::class, 'update'])->name('sizes.update');
            Route::delete('/sizes/{size}', [SizeController::class, 'destroy'])->name('sizes.destroy');

            Route::get('/colours', [ColourController::class, 'index'])->name('colours.index');
            Route::post('/colours', [ColourController::class, 'store'])->name('colours.store');
            Route::get('/colours/{colour}/edit', [ColourController::class, 'edit'])->name('colours.edit');
            Route::put('/colours/{colour}', [ColourController::class, 'update'])->name('colours.update');
            Route::delete('/colours/{colour}', [ColourController::class, 'destroy'])->name('colours.destroy');
        });

        Route::middleware('permission:brands.manage')->group(function () {
            Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
            Route::get('/brands/create', [BrandController::class, 'create'])->name('brands.create');
            Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
            Route::get('/brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
            Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
            Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
        });

        Route::get('/inventory', [InventoryController::class, 'index'])
            ->middleware('permission:inventory.view')
            ->name('inventory.index');
        Route::get('/inventory/history', [InventoryController::class, 'history'])
            ->middleware('permission:inventory.view')
            ->name('inventory.history');
        Route::post('/inventory/{variant}/adjust', [InventoryController::class, 'adjust'])
            ->middleware('permission:inventory.manage')
            ->name('inventory.adjust');

        Route::get('/team', [StaffUserController::class, 'index'])
            ->middleware('permission:users.manage')
            ->name('users.index');
        Route::get('/team/create', [StaffUserController::class, 'create'])
            ->middleware('permission:users.manage')
            ->name('users.create');
        Route::post('/team', [StaffUserController::class, 'store'])
            ->middleware('permission:users.manage')
            ->name('users.store');
        Route::get('/team/{user}/edit', [StaffUserController::class, 'edit'])
            ->middleware('permission:users.manage')
            ->name('users.edit');
        Route::put('/team/{user}', [StaffUserController::class, 'update'])
            ->middleware('permission:users.manage')
            ->name('users.update');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
