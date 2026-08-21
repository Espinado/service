<?php

use App\Http\Controllers\AppVersionController;
use Illuminate\Support\Facades\Route;

Route::get('/app-version', AppVersionController::class)->name('app-version');

Route::redirect('/', '/dashboard');

Route::redirect('/login', '/dashboard')->name('login');

Route::livewire('/dashboard', 'dashboard')->name('dashboard');

Route::livewire('/vehicles/create', 'vehicles.create')->name('vehicles.create');
Route::livewire('/vehicles/{vehicle}', 'vehicles.show')->name('vehicles.show');
Route::livewire('/vehicles/{vehicle}/repairs/create', 'repairs.create')->name('repairs.create');
