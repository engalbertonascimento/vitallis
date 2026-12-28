<?php

namespace Tests\Feature;

use App\Services\ClinicTriage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ClinicTriageTest extends TestCase
{
    public function test_updated_views_compile(): void
    {
        $views = [
            'appointments/create.blade.php',
            'appointments/reschedule.blade.php',
            'attendance/board.blade.php',
            'layouts/app.blade.php',
            'partials/vitallis-clinica.blade.php',
            'patients/record/anamnesis.blade.php',
            'patients/record/exams.blade.php',
            'patients/record/nursing.blade.php',
            'roles/_matrix-script.blade.php',
            'roles/_matrix.blade.php',
            'roles/edit.blade.php',
        ];
        foreach ($views as $view) {
            $source = file_get_contents(resource_path('views/'.$view));
            $compiled = app('blade.compiler')->compileString($source);
            $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE), $view);
        }
    }

    public function test_role_editor_keeps_filters_and_no_automatic_checklist(): void
    {
        $matrix = file_get_contents(resource_path('views/roles/_matrix.blade.php'));
        $editor = file_get_contents(resource_path('views/roles/edit.blade.php'));
        $script = file_get_contents(resource_path('views/roles/_matrix-script.blade.php'));
        foreach (['data-vrp-search', 'data-vrp-modules', 'data-vrp-subtabs', 'data-vrp-model-open', 'data-vrp-permission'] as $marker) {
            $this->assertStringContainsString($marker, $matrix);
        }
        $this->assertStringContainsString('data-vrp-save', $editor);
        $this->assertStringNotContainsString('roles._clinic-check', $editor);
        $this->assertStringNotContainsString('reviewClinic', $script);
        $this->assertStringNotContainsString('data-clinic-slug', $matrix);
    }

    private function values(): array
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('CREATE TABLE appointments (id INTEGER PRIMARY KEY, patient_id INT, network_id INT, unit_id INT, status TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE nursing_assessments (id INTEGER PRIMARY KEY, appointment_id INT, patient_id INT, network_id INT, unit_id INT, professional_user_id INT, chief_complaint TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement("INSERT INTO appointments VALUES (1,2,3,4,'waiting',NULL),(2,2,3,4,'waiting',NULL),(3,2,3,4,'completed',NULL),(4,2,3,4,'waiting','2026-01-01')");
        return ['patient_id'=>2,'network_id'=>3,'unit_id'=>4,'professional_user_id'=>5,'chief_complaint'=>'Teste'];
    }

    public function test_only_selected_visit_is_linked_once(): void
    {
        $data = $this->values() + ['appointment_id'=>2];
        ClinicTriage::record($data);
        $this->assertSame([1], ClinicTriage::available(2,3,4)->pluck('id')->all());
        $this->assertDatabaseHas('appointments',['id'=>2,'status'=>'waiting']);
        $this->assertDatabaseHas('nursing_assessments',$data);
        $this->expectException(ValidationException::class);
        ClinicTriage::record($data);
    }

    public function test_wrong_scope_or_unavailable_visit_cannot_be_linked(): void
    {
        $data = $this->values() + ['appointment_id'=>1];
        foreach ([['patient_id'=>9],['unit_id'=>9],['network_id'=>9],['appointment_id'=>3],
            ['appointment_id'=>4],['appointment_id'=>99],['appointment_id'=>null]] as $change) {
            try {
                ClinicTriage::record($change + $data);
                $this->fail('Vínculo inválido aceito.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('appointment_id',$e->errors());
            }
        }
        $this->assertDatabaseCount('nursing_assessments',0);
    }

    public function test_standalone_record_does_not_release_other_visits(): void
    {
        ClinicTriage::record(['patient_id'=>8]+$this->values());
        $this->assertSame(2,ClinicTriage::available(2,3,4)->count());
        $this->assertDatabaseHas('nursing_assessments',['patient_id'=>8,'appointment_id'=>null]);
    }
}
