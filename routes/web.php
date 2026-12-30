<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Middleware\AdminLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShowcaseController::class, 'home'])->name('home');
Route::get('/products', [ShowcaseController::class, 'catalog'])->name('products');
Route::get('/products/{slug}', [ShowcaseController::class, 'product'])->name('product');
foreach (['about', 'production', 'certificates', 'wholesale', 'faq', 'contact'] as $page) {
    Route::get('/'.$page, [ShowcaseController::class, 'page'])->name($page);
}
Route::get('/media/{kind}/{id}', [ShowcaseController::class, 'media'])->whereNumber('id')->name('media');

Route::prefix('admin')->middleware(AdminLocale::class)->group(function () {
    // Serialize challenge changes and submissions from the same browser session.
    Route::get('login', [LoginController::class, 'form'])->block()->name('login');
    Route::post('login/captcha', [LoginController::class, 'refreshCaptcha'])->block()->middleware('throttle:20,1,captcha')->name('login.captcha');
    Route::post('login', [LoginController::class, 'login'])->block()->middleware('throttle:5,1')->name('login.submit');
    Route::name('admin.')->middleware(['auth', 'can:admin'])->group(function () {
        Route::view('users/create', 'admin.pages.create-user', ['section' => 'users'])->name('users.create');
        Route::post('users', App\Http\Controllers\CreateAdminController::class)->name('users.store');
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('video-chunks', [AdminController::class, 'uploadVideoChunk'])->name('video-chunks');
        Route::get('products/{product}/preview', [ShowcaseController::class, 'preview'])->name('preview');
        Route::get('production/{activity}/preview', [ShowcaseController::class, 'previewActivity'])->name('activity-preview');
        Route::delete('categories/{category}', [AdminController::class, 'removeCategory'])->name('remove');
        Route::get('{section}', [AdminController::class, 'index'])->name('index');
        Route::get('{section}/edit/{id?}', [AdminController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::get('{section}/save/{id?}', [AdminController::class, 'redirectToEditor'])->whereNumber('id')->name('save.redirect');
        Route::post('{section}/save/{id?}', [AdminController::class, 'save'])->whereNumber('id')->name('save');
    });
});
