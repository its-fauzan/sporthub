<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\MasterController;
use App\Models\Court;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome', ['courts'=>Court::with('sportCategory')->where('is_active',true)->latest()->take(6)->get()]))->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/login','auth.form',['mode'=>'login'])->name('login');
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1')->name('login.store');
    Route::view('/register','auth.form',['mode'=>'register'])->name('register');
    Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1')->name('register.store');
    Route::view('/forgot-password','auth.form',['mode'=>'forgot'])->name('password.request');
    Route::post('/forgot-password',[AuthController::class,'forgot'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}',fn (string $token) => view('auth.form',['mode'=>'reset','token'=>$token]))->name('password.reset');
    Route::post('/reset-password',[AuthController::class,'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth','role:admin'])->group(function () {
    Route::get('/dashboard',[\App\Http\Controllers\Admin\ReportController::class,'dashboard'])->name('dashboard');
    Route::prefix('master/{module}')->where(['module'=>'sport-categories|facilities|courts|equipment|blocked-schedules'])->name('master.')->group(function () {
        Route::get('/',[MasterController::class,'index'])->name('index');
        Route::get('/create',[MasterController::class,'create'])->name('create');
        Route::post('/',[MasterController::class,'store'])->name('store');
        Route::get('/{record}',[MasterController::class,'show'])->whereNumber('record')->name('show');
        Route::get('/{record}/edit',[MasterController::class,'edit'])->whereNumber('record')->name('edit');
        Route::put('/{record}',[MasterController::class,'update'])->whereNumber('record')->name('update');
        Route::delete('/{record}',[MasterController::class,'destroy'])->whereNumber('record')->name('destroy');
    });
});

Route::get('/courts',[\App\Http\Controllers\Customer\CourtController::class,'index'])->name('courts.index');
Route::get('/courts/{court}',[\App\Http\Controllers\Customer\CourtController::class,'show'])->name('courts.show');
Route::middleware(['auth','role:customer'])->group(function () {
    Route::get('/checkout',[\App\Http\Controllers\Customer\BookingController::class,'checkout'])->name('customer.checkout.show');
    Route::post('/checkout',[\App\Http\Controllers\Customer\BookingController::class,'store'])->middleware('throttle:10,1')->name('customer.checkout.store');
    Route::get('/my-bookings',[\App\Http\Controllers\Customer\BookingController::class,'index'])->name('customer.bookings.index');
    Route::get('/my-bookings/{booking:booking_code}',[\App\Http\Controllers\Customer\BookingController::class,'show'])->name('customer.bookings.show');
});

Route::middleware(['auth','role:customer','throttle:10,1'])->prefix('my-bookings/{booking:booking_code}')->group(function () {
    Route::post('/payment/token',[\App\Http\Controllers\Customer\PaymentController::class,'token'])->name('customer.payments.token');
    Route::post('/payment/refresh',[\App\Http\Controllers\Customer\PaymentController::class,'refresh'])->name('customer.payments.refresh');
    Route::post('/cancel',[\App\Http\Controllers\Customer\PaymentController::class,'cancel'])->name('customer.bookings.cancel');
});

Route::prefix('admin')->name('admin.')->middleware(['auth','role:admin'])->group(function () {
    Route::resource('bookings',\App\Http\Controllers\Admin\BookingController::class)->only(['index','create','store','show']);
    Route::post('/bookings/{booking}/{action}',[\App\Http\Controllers\Admin\BookingController::class,'action'])->where('action','pay|complete|cancel|refund|refresh')->middleware('throttle:20,1')->name('bookings.action');
    Route::get('/payments',[\App\Http\Controllers\Admin\OperationsController::class,'payments'])->name('payments.index');
    Route::get('/customers',[\App\Http\Controllers\Admin\OperationsController::class,'customers'])->name('customers.index');
    Route::get('/customers/{customer}',[\App\Http\Controllers\Admin\OperationsController::class,'customer'])->name('customers.show');
    Route::get('/schedules',[\App\Http\Controllers\Admin\OperationsController::class,'schedules'])->name('schedules.index');
    Route::get('/reports',[\App\Http\Controllers\Admin\ReportController::class,'index'])->name('reports.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile',[AuthController::class,'profile'])->name('profile.edit');
    Route::put('/profile',[AuthController::class,'updateProfile'])->name('profile.update');
});
