<?php

use App\Http\Controllers\LocationSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/location/search', LocationSearchController::class)
    ->name('location.search');
