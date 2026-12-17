<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Customer\CourtController;

Route::get('/courts/{court}/availability',[CourtController::class,'availability'])->middleware('throttle:60,1')->name('api.courts.availability');
