<?php

use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

// Aucune route DELETE : une demande reçue n'est jamais supprimée.
Route::middleware(['site', 'throttle:leads'])->group(function () {
    Route::post('/leads', [LeadController::class, 'store']);
    Route::patch('/leads/{id}', [LeadController::class, 'update'])->whereNumber('id');
});
