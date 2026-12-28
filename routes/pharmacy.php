<?php

use App\Http\Middleware\RequirePharmacyAccess;
use App\Http\Controllers\PharmacyController;
use Illuminate\Support\Facades\Route;

// Toda rota farmacêutica deve usar a guarda do módulo E a permissão da operação.
Route::prefix('farmacia')->name('pharmacy.')->middleware([
    'auth', RequirePharmacyAccess::class.':pharmacy.view',
])->group(function () {
    Route::get('/', [PharmacyController::class, 'index'])->name('index');
    Route::prefix('medicamentos')->name('medications.')->middleware(RequirePharmacyAccess::class.':pharmacy.medications.view')->group(function () {
        Route::get('/', [\App\Http\Controllers\PharmacyMedicationController::class,'index'])->name('index');
        Route::get('/novo', [\App\Http\Controllers\PharmacyMedicationController::class,'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\PharmacyMedicationController::class,'store'])->name('store');
        Route::get('/{medication}', [\App\Http\Controllers\PharmacyMedicationController::class,'show'])->whereNumber('medication')->name('show');
        Route::put('/{medication}/aba/{tab}', [\App\Http\Controllers\PharmacyMedicationController::class,'update'])->whereNumber('medication')->where('tab','[a-z]+')->name('update');
        Route::patch('/{medication}/situacao', [\App\Http\Controllers\PharmacyMedicationController::class,'transition'])->whereNumber('medication')->name('transition');
        Route::put('/{medication}/parametros-estoque', [\App\Http\Controllers\PharmacyMedicationController::class,'stock'])->whereNumber('medication')->name('stock');
    });
    Route::prefix('cadastros')->name('catalog.')->middleware(RequirePharmacyAccess::class.':pharmacy.catalog.view')->group(function () {
        Route::get('/{kind}', [\App\Http\Controllers\PharmacyCatalogController::class, 'index'])->where('kind','[a-z-]+')->name('index');
        Route::get('/{kind}/novo', [\App\Http\Controllers\PharmacyCatalogController::class, 'create'])->where('kind','[a-z-]+')->name('create');
        Route::post('/{kind}', [\App\Http\Controllers\PharmacyCatalogController::class, 'store'])->where('kind','[a-z-]+')->name('store');
        Route::get('/{kind}/{entry}/editar', [\App\Http\Controllers\PharmacyCatalogController::class, 'edit'])->where('kind','[a-z-]+')->whereNumber('entry')->name('edit');
        Route::put('/{kind}/{entry}', [\App\Http\Controllers\PharmacyCatalogController::class, 'update'])->where('kind','[a-z-]+')->whereNumber('entry')->name('update');
        Route::patch('/{kind}/{entry}/situacao', [\App\Http\Controllers\PharmacyCatalogController::class, 'status'])->where('kind','[a-z-]+')->whereNumber('entry')->name('status');
        Route::get('/{kind}/{entry}/historico', [\App\Http\Controllers\PharmacyCatalogController::class, 'history'])->where('kind','[a-z-]+')->whereNumber('entry')->name('history');
    });
    Route::prefix('operacoes')->name('operations.')->group(function () {
        Route::get('/{section}',[\App\Http\Controllers\PharmacyOperationsController::class,'index'])->where('section','[a-z]+')->name('index');
        Route::post('/{section}/{action}',[\App\Http\Controllers\PharmacyOperationsController::class,'store'])->where('section','[a-z]+')->where('action','[a-z_]+')->name('store');
    });
});