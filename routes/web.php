<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\UserContextController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SpecialtyController;
use App\Http\Controllers\ServiceLocationController;


/*
|--------------------------------------------------------------------------
| Autenticação
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');
});

/*
|--------------------------------------------------------------------------
| Página inicial
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Área autenticada
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:dashboard.view',
])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

});

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->post('/logout', [LoginController::class, 'destroy'])
    ->name('logout');
    
    
/*
|--------------------------------------------------------------------------
| Redes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:network.view',
    'vitallis.admin',
])->group(function () {

    Route::get('/redes', [NetworkController::class, 'index'])
        ->name('networks.index');

});

Route::middleware([
    'auth',
    'permission:network.manage',
    'vitallis.admin',
])->group(function () {

    Route::get('/redes/nova', [NetworkController::class, 'create'])
        ->name('networks.create');

    Route::post('/redes', [NetworkController::class, 'store'])
        ->name('networks.store');

    Route::get('/redes/{network}/editar', [NetworkController::class, 'edit'])
        ->name('networks.edit');

    Route::put('/redes/{network}', [NetworkController::class, 'update'])
        ->name('networks.update');

    Route::patch('/redes/{network}/status', [NetworkController::class, 'toggleStatus'])
        ->name('networks.toggle-status');

});
/*
|--------------------------------------------------------------------------
| Unidades
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:unit.view',
])->group(function () {

    Route::get('/unidades', [UnitController::class, 'index'])
        ->name('units.index');

});

Route::middleware([
    'auth',
    'permission:unit.manage',
])->group(function () {

    Route::get('/unidades/nova', [UnitController::class, 'create'])
        ->name('units.create');

    Route::post('/unidades', [UnitController::class, 'store'])
        ->name('units.store');

    Route::get('/unidades/{unit}/editar', [UnitController::class, 'edit'])
        ->name('units.edit');

    Route::put('/unidades/{unit}', [UnitController::class, 'update'])
        ->name('units.update');

    Route::patch('/unidades/{unit}/status', [UnitController::class, 'toggleStatus'])
        ->name('units.toggle-status');

});
/*
|--------------------------------------------------------------------------
| Usuários
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:users.view',
])->group(function () {

    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('users.index');

});

Route::middleware([
    'auth',
    'permission:users.create',
])->group(function () {

    Route::get('/usuarios/novo', [UserController::class, 'create'])
        ->name('users.create');

    Route::post('/usuarios', [UserController::class, 'store'])
        ->name('users.store');

});

Route::middleware([
    'auth',
    'permission:users.update',
])->group(function () {

    Route::get('/usuarios/{user}/editar', [UserController::class, 'edit'])
        ->name('users.edit');

    Route::put('/usuarios/{user}', [UserController::class, 'update'])
        ->name('users.update');

    Route::patch('/usuarios/{user}/status', [UserController::class, 'toggleStatus'])
        ->name('users.toggle-status');

});
Route::post('/pacientes/busca-rapida', [PatientController::class, 'quickPatientSearch'])
    ->middleware(['auth', 'permission:patients.view', 'permission:medical_records.view', 'throttle:60,1'])
    ->name('patients.quick-search');
/*
|--------------------------------------------------------------------------
| Pacientes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:patients.view',
])->group(function () {

    Route::get('/pacientes', [PatientController::class, 'index'])
        ->name('patients.index');

    Route::get('/pacientes/{patient}', [PatientController::class, 'show'])
        ->name('patients.show');
});

Route::middleware([
    'auth',
    'permission:patients.create',
])->group(function () {

    Route::get('/pacientes/novo', [PatientController::class, 'create'])
        ->name('patients.create');

    Route::post('/pacientes', [PatientController::class, 'store'])
        ->name('patients.store');
});

Route::middleware([
    'auth',
    'permission:patients.update',
])->group(function () {

    Route::get('/pacientes/{patient}/editar', [PatientController::class, 'edit'])
        ->name('patients.edit');

    Route::put('/pacientes/{patient}', [PatientController::class, 'update'])
        ->name('patients.update');

    Route::patch('/pacientes/{patient}/status', [PatientController::class, 'toggleStatus'])
        ->name('patients.toggle-status');
});

/*
| Cadastro
*/
Route::middleware([
    'auth',
    'permission:patients.create',
])->group(function () {

    Route::get('/pacientes/novo', [PatientController::class, 'create'])
        ->name('patients.create');

    Route::post('/pacientes', [PatientController::class, 'store'])
        ->name('patients.store');
});


/*
| Listagem e visualização
*/
Route::middleware([
    'auth',
    'permission:patients.view',
])->group(function () {

    Route::get('/pacientes', [PatientController::class, 'index'])
        ->name('patients.index');

    Route::get('/pacientes/{patient}', [PatientController::class, 'show'])
        ->whereNumber('patient')
        ->name('patients.show');
});


/*
| Edição
*/
Route::middleware([
    'auth',
    'permission:patients.update',
])->group(function () {

    Route::get('/pacientes/{patient}/editar', [PatientController::class, 'edit'])
        ->whereNumber('patient')
        ->name('patients.edit');

    Route::put('/pacientes/{patient}', [PatientController::class, 'update'])
        ->whereNumber('patient')
        ->name('patients.update');

    Route::patch('/pacientes/{patient}/status', [PatientController::class, 'toggleStatus'])
        ->whereNumber('patient')
        ->name('patients.toggle-status');
});
/*
|--------------------------------------------------------------------------
| Contexto operacional
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get(
        '/contexto',
        [UserContextController::class, 'index']
    )->name('context.index');

    Route::put(
        '/contexto',
        [UserContextController::class, 'update']
    )->name('context.update');

});
/*
|--------------------------------------------------------------------------
| Funções e Permissões
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:roles.view',
])->group(function () {

    Route::get(
        '/funcoes-permissoes',
        [RolePermissionController::class, 'index']
    )->name('roles.index');

    Route::get('/funcoes-permissoes/{role}/tela-inicial', [RolePermissionController::class, 'homePage'])
        ->whereNumber('role')->name('roles.home-page');
    Route::put('/funcoes-permissoes/{role}/tela-inicial', [RolePermissionController::class, 'updateHomePage'])
        ->whereNumber('role')->middleware('permission:unit_permissions.manage')->name('roles.update-home-page');

    Route::get('/funcoes-permissoes/lista', [RolePermissionController::class, 'listing'])->name('roles.list');

    Route::get(
        '/funcoes-permissoes/{role}/editar',
        [RolePermissionController::class, 'edit']
    )
        ->whereNumber('role')
        ->name('roles.edit');
});


/*
|--------------------------------------------------------------------------
| Permissões específicas da Unidade
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:unit_permissions.manage',
])->group(function () {

    Route::put(
        '/funcoes-permissoes/{role}',
        [RolePermissionController::class, 'update']
    )
        ->whereNumber('role')
        ->name('roles.update-unit-permissions');
});


/*
|--------------------------------------------------------------------------
| Gerenciamento de Funções
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:roles.manage',
])->group(function () {

    Route::get(
        '/funcoes-permissoes/nova',
        [RolePermissionController::class, 'create']
    )->name('roles.create');

    Route::post(
        '/funcoes-permissoes',
        [RolePermissionController::class, 'store']
    )->name('roles.store');

    Route::put(
        '/funcoes-permissoes/{role}/padrao',
        [RolePermissionController::class, 'updateDefaults']
    )
        ->whereNumber('role')
        ->name('roles.update-defaults');
});
/*
|--------------------------------------------------------------------------
| Agenda - Visualização
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:appointments.view',
])->group(function () {

    Route::get(
        '/agenda',
        [AppointmentController::class, 'index']
    )->name('appointments.index');

});


/*
|--------------------------------------------------------------------------
| Agenda - Agendamentos
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:appointments.create',
])->group(function () {

    Route::get(
        '/agenda/novo',
        [AppointmentController::class, 'create']
    )->name('appointments.create');

    Route::post(
        '/agenda',
        [AppointmentController::class, 'store']
    )->name('appointments.store');

});
/*
|--------------------------------------------------------------------------
| Grades de Agenda
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:schedules.view',
])->group(function () {

    Route::get(
        '/agenda/grades',
        [ScheduleController::class, 'index']
    )->name('schedules.index');

});


Route::middleware([
    'auth',
    'permission:schedules.create',
])->group(function () {

    Route::get(
        '/agenda/grades/nova',
        [ScheduleController::class, 'create']
    )->name('schedules.create');

    Route::post(
        '/agenda/grades',
        [ScheduleController::class, 'store']
    )->name('schedules.store');

});


Route::middleware([
    'auth',
    'permission:schedules.update',
])->group(function () {

    Route::get(
        '/agenda/grades/{schedule}/editar',
        [ScheduleController::class, 'edit']
    )
        ->whereNumber('schedule')
        ->name('schedules.edit');

    Route::put(
        '/agenda/grades/{schedule}',
        [ScheduleController::class, 'update']
    )
        ->whereNumber('schedule')
        ->name('schedules.update');

});
/*
|--------------------------------------------------------------------------
| Especialidades
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:specialties.view',
])->group(function () {

    Route::get(
        '/especialidades',
        [SpecialtyController::class, 'index']
    )->name('specialties.index');
});

Route::middleware([
    'auth',
    'permission:specialties.manage',
])->group(function () {

    Route::get(
        '/especialidades/nova',
        [SpecialtyController::class, 'create']
    )->name('specialties.create');

    Route::post(
        '/especialidades',
        [SpecialtyController::class, 'store']
    )->name('specialties.store');

    Route::get(
        '/especialidades/{specialty}/editar',
        [SpecialtyController::class, 'edit']
    )
        ->whereNumber('specialty')
        ->name('specialties.edit');

    Route::put(
        '/especialidades/{specialty}',
        [SpecialtyController::class, 'update']
    )
        ->whereNumber('specialty')
        ->name('specialties.update');

    Route::patch(
        '/especialidades/{specialty}/status',
        [SpecialtyController::class, 'toggleStatus']
    )
        ->whereNumber('specialty')
        ->name('specialties.toggle-status');
});
/*
|--------------------------------------------------------------------------
| Locais de Atendimento
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:service_locations.view',
])->group(function () {

    Route::get(
        '/locais-atendimento',
        [ServiceLocationController::class, 'index']
    )->name('service-locations.index');

});


Route::middleware([
    'auth',
    'permission:service_locations.manage',
])->group(function () {

    Route::get(
        '/locais-atendimento/novo',
        [ServiceLocationController::class, 'create']
    )->name('service-locations.create');

    Route::post(
        '/locais-atendimento',
        [ServiceLocationController::class, 'store']
    )->name('service-locations.store');

    Route::get(
        '/locais-atendimento/{serviceLocation}/editar',
        [ServiceLocationController::class, 'edit']
    )
        ->whereNumber('serviceLocation')
        ->name('service-locations.edit');

    Route::put(
        '/locais-atendimento/{serviceLocation}',
        [ServiceLocationController::class, 'update']
    )
        ->whereNumber('serviceLocation')
        ->name('service-locations.update');

    Route::patch(
        '/locais-atendimento/{serviceLocation}/status',
        [ServiceLocationController::class, 'toggleStatus']
    )
        ->whereNumber('serviceLocation')
        ->name('service-locations.toggle-status');

});
/*
|--------------------------------------------------------------------------
| Demais Cadastros
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->get(
    '/cadastros',
    function () {
        $user = auth()->user();

        if (
            ! $user->hasPermission('specialties.view')
            && ! $user->hasPermission('service_locations.view')
        ) {
            abort(403);
        }

        return view('registries.index');
    }
)->name('registries.index');
/*
|--------------------------------------------------------------------------
| Agenda - Check-in
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:appointments.checkin',
])->group(function () {

    Route::patch(
        '/agenda/{appointment}/checkin',
        [AppointmentController::class, 'checkin']
    )->name('appointments.checkin');

});

Route::middleware([
    'auth',
    'permission:appointments.no_show',
])->group(function () {

    Route::patch(
        '/agenda/{appointment}/no-show',
        [AppointmentController::class, 'noShow']
    )->name('appointments.no_show');

});

Route::middleware([
    'auth',
    'permission:appointments.confirm',
])->patch(
    '/agenda/{appointment}/confirmar',
    [AppointmentController::class, 'confirm']
)->name('appointments.confirm');

Route::middleware([
    'auth',
    'permission:appointments.reschedule',
])->get(
    '/agenda/{appointment}/reagendar',
    [AppointmentController::class, 'reschedule']
)->name('appointments.reschedule');

Route::middleware([
    'auth',
    'permission:appointments.cancel',
])->patch(
    '/agenda/{appointment}/cancelar',
    [AppointmentController::class, 'cancel']
)->name('appointments.cancel');

Route::middleware([
    'auth',
    'permission:appointments.reschedule',
])->patch(
    '/agenda/{appointment}/reagendar',
    [AppointmentController::class, 'updateSchedule']
)->name('appointments.reschedule.update');

/*
|--------------------------------------------------------------------------
| Agenda - Iniciar / Finalizar Atendimento
|--------------------------------------------------------------------------
*/
Route::middleware([
    'auth',
    'permission:appointments.start',
])->patch(
    '/agenda/{appointment}/iniciar',
    [AppointmentController::class, 'start']
)->name('appointments.start');

Route::middleware([
    'auth',
    'permission:appointments.complete',
])->patch(
    '/agenda/{appointment}/finalizar',
    [AppointmentController::class, 'complete']
)->name('appointments.complete');
/*
|--------------------------------------------------------------------------
| Anamnese clínica
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:medical_records.update',
])->put(
    '/atendimentos-clinicos/{encounter}/anamnese',
    [\App\Http\Controllers\MedicalAnamnesisController::class, 'update']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:medical_records.anamnesis.view',
  3 => 'permission:medical_records.anamnesis.update',
))->name('medical-anamnesis.update');

/*
|--------------------------------------------------------------------------
| Acolhimento de Enfermagem
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:medical_records.create',
])->post(
    '/pacientes/{patient}/acolhimentos',
    [\App\Http\Controllers\NursingAssessmentController::class, 'store']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:medical_records.nursing.view',
  3 => 'permission:medical_records.nursing.create',
  4 => 'permission:medical_records.allergies.view',
))->name('nursing.store');

/*
|--------------------------------------------------------------------------
| Evoluções Clínicas
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:medical_records.create',
])->post(
    '/atendimentos-clinicos/{encounter}/evolucoes',
    [\App\Http\Controllers\ClinicalEvolutionController::class, 'store']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:medical_records.evolutions.view',
))->name('clinical-evolutions.store');

// Vitallis: rascunhos, conclusão e adendos de evoluções clínicas.
Route::middleware([
    'auth',
    'permission:patients.view',
    'permission:medical_records.view',
    'permission:medical_records.evolutions.view',
    'permission:medical_records.create',
])->group(function () {
    Route::post('/atendimentos-clinicos/{encounter}/evolucoes/fluxo',
        [\App\Http\Controllers\ClinicalEvolutionWorkflowController::class, 'write'])
        ->whereNumber('encounter')->name('clinical-evolutions.workflow');
    Route::post('/evolucoes-clinicas/{evolution}/adendos',
        [\App\Http\Controllers\ClinicalEvolutionWorkflowController::class, 'addendum'])
        ->whereNumber('evolution')->name('clinical-evolutions.addenda');
});


/*
|--------------------------------------------------------------------------
| Prescrições Médicas
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:prescriptions.create',
])->post(
    '/atendimentos-clinicos/{encounter}/prescricoes',
    [\App\Http\Controllers\MedicalPrescriptionController::class, 'store']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:prescriptions.view',
))->name('medical-prescriptions.store');

/*
|--------------------------------------------------------------------------
| Impressão de Prescrições
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:prescriptions.view',
])->get(
    '/prescricoes/{prescription}/imprimir',
    [\App\Http\Controllers\PrescriptionPrintController::class, 'show']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:prescriptions.print',
))->name('medical-prescriptions.print');

/*
|--------------------------------------------------------------------------
| Solicitações de Exames
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:exams.create',
])->post(
'/atendimentos-clinicos/{encounter}/exames',
    [\App\Http\Controllers\MedicalExamRequestController::class, 'store']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:exams.view',
))->name('medical-exams.store');

/*
|--------------------------------------------------------------------------
| Impressão de Solicitações de Exames
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:exams.view',
])->get(
    '/solicitacoes-exames/{examRequest}/imprimir',
    [\App\Http\Controllers\MedicalExamPrintController::class, 'show']
)->middleware(array (
  0 => 'permission:patients.view',
  1 => 'permission:medical_records.view',
  2 => 'permission:exams.print',
))->name('medical-exams.print');

/*
|--------------------------------------------------------------------------
| Configurações Administrativas da Unidade
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get(
        '/unidades/{unit}/configuracoes',
        [\App\Http\Controllers\UnitSettingController::class, 'edit']
    )->name('unit-settings.edit');

    Route::put(
        '/unidades/{unit}/configuracoes',
        [\App\Http\Controllers\UnitSettingController::class, 'update']
    )->name('unit-settings.update');
});

Route::middleware('auth')->get(
    '/configuracoes-unidades',
    [\App\Http\Controllers\UnitSettingController::class, 'index']
)->name('unit-settings.index');

/*
|--------------------------------------------------------------------------
| Almoxarifado
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'permission:warehouse.view'])->group(function () {
    Route::get(
        '/almoxarifado',
        [\App\Http\Controllers\WarehouseController::class, 'index']
    )->name('warehouse.index');

    Route::post(
        '/almoxarifado/materiais',
        [\App\Http\Controllers\WarehouseController::class, 'storeItem']
    )->name('warehouse.items.store');

    Route::post(
        '/almoxarifado/entradas',
        [\App\Http\Controllers\WarehouseController::class, 'storeEntry']
    )->name('warehouse.entries.store');

    Route::post(
        '/almoxarifado/saidas',
        [\App\Http\Controllers\WarehouseController::class, 'storeExit']
    )->name('warehouse.exits.store');
});

/*
|--------------------------------------------------------------------------
| Inventário do Almoxarifado
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'permission:warehouse.inventory.manage',
])->group(function () {
    Route::get(
        '/almoxarifado/unidades/{unit}/inventarios',
        [\App\Http\Controllers\WarehouseInventoryController::class, 'index']
    )->name('warehouse.inventories.index');

    Route::post(
        '/almoxarifado/unidades/{unit}/inventarios',
        [\App\Http\Controllers\WarehouseInventoryController::class, 'store']
    )->name('warehouse.inventories.store');
});

Route::middleware([
    'auth',
    'permission:warehouse.inventory.manage',
])->group(function () {
    Route::get(
        '/almoxarifado/unidades/{unit}/inventarios/{inventory}',
        [\App\Http\Controllers\WarehouseInventoryController::class, 'show']
    )->name('warehouse.inventories.show');

    Route::put(
        '/almoxarifado/unidades/{unit}/inventarios/{inventory}/conferencia',
        [\App\Http\Controllers\WarehouseInventoryController::class, 'saveCount']
    )->name('warehouse.inventories.count');
});

// Almoxarifado - Conclusão da conferência
Route::post(
    '/almoxarifado/unidades/{unit}/inventarios/{inventory}/concluir',
    [\App\Http\Controllers\WarehouseInventoryController::class, 'submit']
)->middleware([
    'auth',
    'permission:warehouse.inventory.manage',
    'permission:warehouse.inventory.submit',
])->name('warehouse.inventories.submit');

// Almoxarifado - Aprovação do inventário
Route::post(
    '/almoxarifado/unidades/{unit}/inventarios/{inventory}/aprovar',
    [\App\Http\Controllers\WarehouseInventoryController::class, 'approve']
)->middleware([
    'auth',
    'permission:warehouse.inventory.manage',
    'permission:warehouse.inventory.approve',
])->name('warehouse.inventories.approve');

// Gestão de credenciais: fluxo independente da edição cadastral.
Route::middleware('auth')->group(function () {
    Route::get('/alterar-senha', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'create'])->name('password.change');
    Route::post('/alterar-senha', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'store'])
        ->middleware('throttle:5,15')->name('password.change.store');
    Route::post('/usuarios/{user}/redefinir-senha', [UserController::class, 'resetPassword'])
        ->middleware(['permission:users.password.reset', 'vitallis.admin', 'throttle:5,1'])->name('users.reset-password');
});

// Patrimônio
Route::middleware(['auth'])->group(function () {

    Route::get(
        '/patrimonio/unidades/{unit}/bens',
        [\App\Http\Controllers\AssetController::class, 'index']
    )->name('assets.index');

    Route::post(
        '/patrimonio/unidades/{unit}/bens',
        [\App\Http\Controllers\AssetController::class, 'store']
    )->name('assets.store');
});
// Lista de atendimento
Route::middleware(['auth','permission:appointments.view'])->group(function () {
    Route::get('/lista-atendimento', [\App\Http\Controllers\AttendanceListController::class,'index'])
        ->name('attendance.index');
    Route::patch('/lista-atendimento/{id}/{operation}', [\App\Http\Controllers\AttendanceListController::class,'execute'])
        ->whereNumber('id')->whereIn('operation',['checkin','confirm','start','complete','no_show','cancel'])
        ->name('attendance.execute');
});

// Problemas e alergias: escopo e permissões específicas validados no controlador.
Route::middleware(['auth','permission:patients.view','permission:medical_records.view'])->group(function () {
    Route::post('/pacientes/{patient}/condicoes/{kind}', [\App\Http\Controllers\PatientConditionsController::class,'store'])
        ->whereNumber('patient')->whereIn('kind',['problem','allergy'])->name('patients.conditions.store');
    Route::put('/pacientes/{patient}/condicoes/{kind}/{entry}', [\App\Http\Controllers\PatientConditionsController::class,'update'])
        ->whereNumber('patient')->whereNumber('entry')->whereIn('kind',['problem','allergy'])->name('patients.conditions.update');
    Route::patch('/pacientes/{patient}/condicoes/{kind}/{entry}/inativar', [\App\Http\Controllers\PatientConditionsController::class,'inactivate'])
        ->whereNumber('patient')->whereNumber('entry')->whereIn('kind',['problem','allergy'])->name('patients.conditions.inactivate');
    Route::post('/pacientes/{patient}/avaliacao-alergias', [\App\Http\Controllers\PatientConditionsController::class,'review'])
        ->whereNumber('patient')->name('patients.conditions.review');
});

require __DIR__.'/patient-documents.php';

require __DIR__.'/patient-discharge.php';

require __DIR__.'/pharmacy.php';

// Ambulatório • permissões por função, com unidade ativa obrigatória.
Route::middleware(['auth','permission:appointments.view','permission:patients.view'])
    ->controller(\App\Http\Controllers\ClinicOperationsController::class)->group(function(){
        Route::get('/clinica/retornos','returns')->middleware(['permission:appointments.returns','permission:appointments.create'])->name('clinic.returns');
        Route::get('/clinica/caixa','cash')->middleware('permission:clinic_cash.view')->name('clinic.cash');
        Route::post('/clinica/caixa','postCash')->middleware('permission:clinic_cash.view')->name('clinic.cash.post');
    });
Route::middleware(['auth','permission:patients.view','permission:medical_records.view','permission:medical_records.documents.view'])
    ->controller(\App\Http\Controllers\ClinicOperationsController::class)->group(function(){
        Route::post('/clinica/pacientes/{patient}/documentos','issue')->middleware('permission:medical_records.documents.create')->name('clinic.issue');
        Route::get('/clinica/pacientes/{patient}/documentos/{document}','printDocument')->whereNumber('document')->name('clinic.print');
    });

// Central de Ajuda: a autorização de cada aula ocorre no servidor.
Route::middleware('auth')->group(function () {
    Route::get('/central-de-ajuda', [\App\Http\Controllers\HelpCenterController::class, 'index'])
        ->name('help-center.index');
    Route::get('/central-de-ajuda/video/{lesson}', [\App\Http\Controllers\HelpCenterController::class, 'video'])
        ->where('lesson', '[a-z0-9][a-z0-9-]{0,95}')
        ->name('help-center.video');
});
