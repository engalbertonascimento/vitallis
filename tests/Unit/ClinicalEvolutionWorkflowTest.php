<?php

namespace Tests\Unit;

use App\Services\ClinicalEvolutionWorkflow as Workflow;
use PHPUnit\Framework\TestCase;

class ClinicalEvolutionWorkflowTest extends TestCase
{
    public function test_empty_payload_is_not_a_final_evolution(): void
    {
        $this->assertFalse(Workflow::hasContent(Workflow::soap(['notes' => '   ', 'evolution_type'=>'medical'])));
    }

    public function test_zero_pain_is_not_lost(): void
    {
        $soap = Workflow::soap(['pain' => 0]);
        $this->assertSame('Dor: 0/10', $soap['objective']);
        $this->assertTrue(Workflow::hasContent($soap));
    }

    public function test_empty_pain_is_not_an_assessment(): void
    {
        $this->assertSame('', Workflow::soap(['pain' => ''])['objective']);
    }

    public function test_soap_preserves_structured_and_written_information(): void
    {
        $soap = Workflow::soap([
            'situation'=>'Nova queixa', 'symptoms'=>['Cefaleia','Náuseas'],
            'subjective_text'=>'Relato complementar', 'general'=>'Bom estado geral',
            'consciousness'=>'Alerta e orientado', 'pain'=>3, 'objective_text'=>'Registro objetivo',
            'assessment_choice'=>'Quadro estável', 'assessment_text'=>'Avaliação complementar',
            'conduct'=>['Orientações ao paciente'], 'plan_text'=>'Plano individual', 'notes'=>'Observação',
        ]);
        $this->assertSame('Nova queixa. Sintomas: Cefaleia, Náuseas. Relato complementar', $soap['subjective']);
        $this->assertSame('Bom estado geral. Alerta e orientado. Dor: 3/10. Registro objetivo', $soap['objective']);
        $this->assertSame('Quadro estável. Avaliação complementar', $soap['assessment']);
        $this->assertSame('Orientações ao paciente. Plano individual. Observação', $soap['plan']);
    }

    public function test_only_free_text_can_be_concluded(): void
    {
        $this->assertTrue(Workflow::hasContent(Workflow::soap(['subjective_text'=>'Texto registrado'])));
    }
    public function test_automatic_type_only_when_unambiguous(): void
    {
        $this->assertSame('medical', Workflow::typeForPermissions(['medical'=>'Médica']));
        $this->assertSame('nursing', Workflow::typeForPermissions(['nursing'=>'Enfermagem']));
        $this->assertNull(Workflow::typeForPermissions(['medical'=>'Médica','nursing'=>'Enfermagem']));
        $this->assertNull(Workflow::typeForPermissions([]));
    }
}
