<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegIntelController;

Route::get('/regintel/updates', [RegIntelController::class, 'updates']);
Route::get('/regintel/sources', [RegIntelController::class, 'sources']);
