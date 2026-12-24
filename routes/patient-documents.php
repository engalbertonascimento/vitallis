<?php
use App\Http\Controllers\PatientDocumentController;
use Illuminate\Support\Facades\Route;

(static function () {
    $base = null;
    foreach (Route::getRoutes() as $route) {
        if ($route->getName() === 'patients.show') $base = $route;
    }
    if (!$base || !str_contains($base->uri(), '{patient}') || $base->getDomain()
        || $base->parameterNames() !== ['patient']) {
        throw new RuntimeException('Formato de patients.show inesperado. Confira routes/web.php.');
    }
    $uri = $base->uri().'/documentos-digitalizados';
    Route::middleware(array_unique(array_merge(['auth'], $base->middleware())))
        ->group(static function () use ($uri) {
            Route::get($uri, [PatientDocumentController::class,'index'])->name('patients.documents.index');
            Route::post($uri, [PatientDocumentController::class,'store'])->name('patients.documents.store');
            Route::get($uri.'/{document}', [PatientDocumentController::class,'show'])
                ->whereNumber('document')->name('patients.documents.show');
        });
})();
