<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MemoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProvinceController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TurkeyController;
use Illuminate\Support\Facades\Route;

Route::get('/', MapController::class)->name('map');
Route::get('/@{member:username}', MapController::class)->name('profiles.page');
Route::get('/turkiye', [TurkeyController::class, 'index'])->name('turkey');
Route::get('/turkiye/{slug}', [TurkeyController::class, 'city'])->name('turkey.city');
Route::view('/hakkimizda', 'about')->name('about');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('/iletisim', [ContactController::class, 'create'])->name('contact');
Route::post('/iletisim', [ContactController::class, 'store'])->middleware('throttle:5,1,iletisim')->name('contact.store');
Route::view('/gizlilik', 'privacy')->name('privacy');
Route::get('/profil-foto/{name}', [ProfileController::class, 'photo'])->where('name', '[A-Za-z0-9]{40}\.jpg')->name('profiles.photo');

Route::middleware('guest')->group(function () {
    Route::get('/giris', MapController::class)->name('login');
    Route::post('/giris', [LoginController::class, 'store']);
    Route::get('/kayit', MapController::class)->name('register');
    Route::post('/kayit', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::middleware('throttle:6,1,sifre')->group(function () {
        Route::post('/sifremi-unuttum', [PasswordResetController::class, 'store'])->name('password.email');
        Route::post('/sifre-yenile', [PasswordResetController::class, 'update'])->name('password.update');
    });
    Route::get('/sifre-yenile/{token}', MapController::class)->name('password.reset');
});

// Üye olmayanlar da yer bilgisini, yayındaki tavsiyeleri ve üye profillerini okuyabilir.
Route::middleware('throttle:180,1,okuma')->group(function () {
    Route::get('/iller/{province}', [ProvinceController::class, 'show'])->name('provinces.show');
    Route::get('/iller/{province}/tavsiyeler', [RecommendationController::class, 'index'])->name('recommendations.index');
    Route::get('/tavsiyeler', [RecommendationController::class, 'all'])->name('recommendations.all');
    Route::get('/profil/{user:username}', [ProfileController::class, 'show'])->name('profiles.show');
});

Route::middleware('auth')->group(function () {
    Route::post('/cikis', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('throttle:10,1,hesap')->group(function () {
        Route::patch('/hesap', [AccountController::class, 'update'])->name('account.update');
        Route::put('/hesap/sifre', [AccountController::class, 'updatePassword'])->name('account.password');
        Route::delete('/hesap', [AccountController::class, 'destroy'])->name('account.destroy');
    });

    Route::patch('/profil', [ProfileController::class, 'update'])->middleware('throttle:20,1,profil')->name('profiles.update');
    Route::patch('/iller/{province}', [ProvinceController::class, 'update'])->name('provinces.update');

    Route::post('/iller/{province}/anilar', [MemoryController::class, 'store'])->name('memories.store');
    Route::patch('/anilar/{memory}', [MemoryController::class, 'update'])->name('memories.update');
    Route::delete('/anilar/{memory}', [MemoryController::class, 'destroy'])->name('memories.destroy');

    Route::post('/iller/{province}/tavsiyeler', [RecommendationController::class, 'store'])->middleware('throttle:10,1,tavsiye')->name('recommendations.store');
    Route::get('/tavsiyelerim', [RecommendationController::class, 'mine'])->name('recommendations.mine');
    Route::put('/tavsiyelerim/goruldu', [RecommendationController::class, 'seen'])->name('recommendations.seen');
    Route::get('/kaydettiklerim', [RecommendationController::class, 'saved'])->name('recommendations.saved');
    Route::put('/tavsiyeler/{recommendation}/yildiz', [RecommendationController::class, 'star'])->name('recommendations.star');
    Route::delete('/tavsiyeler/{recommendation}/yildiz', [RecommendationController::class, 'unstar'])->name('recommendations.unstar');
    Route::delete('/tavsiyeler/{recommendation}', [RecommendationController::class, 'destroy'])->name('recommendations.destroy');
    Route::put('/tavsiyeler/{recommendation}/oy', [RecommendationController::class, 'vote'])->middleware('throttle:60,1,oy')->name('recommendations.vote');

    Route::put('/tavsiyeler/{recommendation}/bildirim', [RecommendationController::class, 'report'])->middleware('throttle:20,1,bildirim')->name('recommendations.report');

    Route::middleware('throttle:60,1,begeni')->group(function () {
        Route::put('/profil/{user:username}/begeni', [ProfileController::class, 'like'])->name('profiles.like');
        Route::delete('/profil/{user:username}/begeni', [ProfileController::class, 'unlike'])->name('profiles.unlike');
    });

    Route::middleware('can:admin')->group(function () {
        Route::get('/yonetim/mesajlar', [ContactController::class, 'index'])->name('messages.index');
        Route::delete('/yonetim/mesajlar/{message}', [ContactController::class, 'destroy'])->name('messages.destroy');
        Route::get('/yonetim/tavsiyeler', [ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/yonetim/tavsiyeler/{recommendation}', [ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/yonetim/profiller/{user:username}/{part}', [ProfileController::class, 'remove'])->whereIn('part', ['foto', 'biyografi', 'baglantilar'])->name('profiles.remove');
    });
});
