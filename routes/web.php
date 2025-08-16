<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegIntelController;


Route::get('/', function () {
    return view('welcome');
});
Route::get('/admin/regintel', [RegIntelController::class, 'index'])->name('admin.regintel.index');
