<?php

use App\Http\Controllers\AnimalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AnimalController::class, 'index'])->name('animals.index');
Route::post('/animals', [AnimalController::class, 'store'])->name('animals.store');
Route::redirect('/supabase', '/')->name('supabase.index');
Route::redirect('/supabase/animals/{animal}', '/')->whereNumber('animal')->name('supabase.show');
Route::get('/animals/cards', [AnimalController::class, 'cards'])->name('animals.cards');

Route::get('/animals/receipt-status', [AnimalController::class, 'receiptStatus'])->name('animals.receipt-status');
