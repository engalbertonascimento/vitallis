<?php
// Desfecho clínico. A finalização operacional permanece em appointments.complete.
\Illuminate\Support\Facades\Route::post('/pacientes/{patient}/desfechos/{appointment}',
    [\App\Http\Controllers\AppointmentOutcomeController::class,'store'])
    ->whereNumber('patient')->whereNumber('appointment')
    ->middleware(['auth','permission:patients.view','permission:medical_records.view',
        'permission:medical_records.discharge.view','permission:medical_records.discharge.create'])
    ->name('patients.discharge.store');
