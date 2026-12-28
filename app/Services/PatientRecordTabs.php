<?php

namespace App\Services;

/**
 * Registro das abas reais do prontuário e das permissões que já as governam.
 * Uma nova aba deve ter seu próprio registro, view e regras de servidor.
 * O catálogo de administração e o menu usam os mesmos nomes e chaves.
 */
final class PatientRecordTabs
{
    public const TABS = [
        'summary' => [
            'label'=>'Panorama',
            'view'=>['medical_records.summary.view'=>'Consultar panorama clínico'],
        ],
        'nursing' => [
            'label'=>'Acolhimento',
            'view'=>['medical_records.nursing.view'=>'Consultar acolhimentos e sinais vitais'],
            'actions'=>['medical_records.nursing.create'=>'Registrar acolhimento'],
        ],
        'anamnesis' => [
            'label'=>'Anamnese',
            'view'=>['medical_records.anamnesis.view'=>'Consultar anamnese'],
            'actions'=>['medical_records.anamnesis.update'=>'Preencher ou atualizar anamnese'],
        ],
        'evolutions' => [
            'label'=>'Evoluções',
            'view'=>['medical_records.evolutions.view'=>'Consultar evoluções'],
            'actions'=>[
                'medical_records.evolutions.medical'=>'Registrar evolução médica',
                'medical_records.evolutions.nursing'=>'Registrar evolução de enfermagem',
            ],
        ],
        'prescriptions' => [
            'label'=>'Prescrições',
            'prefixes'=>['prescriptions.'],
            'view'=>['prescriptions.view'=>'Visualizar prescrições'],
            'actions'=>['prescriptions.create'=>'Criar prescrições','prescriptions.copy'=>'Copiar prescrições anteriores','prescriptions.print'=>'Imprimir prescrições'],
        ],
        'exams' => [
            'label'=>'Exames',
            'prefixes'=>['exams.'],
            'view'=>['exams.view'=>'Visualizar exames'],
            'actions'=>['exams.create'=>'Criar solicitações de exames','exams.print'=>'Imprimir solicitações de exames'],
        ],
        'conditions' => [
            'label'=>'Problemas e alergias',
            'prefixes'=>['medical_records.diagnoses.','medical_records.allergies.'],
            // A aba é compartilhada; cada tipo de registro tem seu próprio acesso.
            'view'=>[
                'medical_records.diagnoses.view'=>'Consultar problemas de saúde',
                'medical_records.allergies.view'=>'Consultar alergias',
            ],
            'actions'=>[
                'medical_records.diagnoses.create'=>'Registrar problemas de saúde',
                'medical_records.diagnoses.update'=>'Atualizar problemas de saúde',
                'medical_records.diagnoses.inactivate'=>'Inativar problemas de saúde',
                'medical_records.allergies.create'=>'Registrar alergias',
                'medical_records.allergies.update'=>'Atualizar alergias',
                'medical_records.allergies.inactivate'=>'Inativar alergias',
            ],
        ],
        'journey' => [
            'label'=>'Jornada',
            'prefixes'=>['medical_records.encounters.','medical_records.journey.'],
            'view'=>['medical_records.encounters.view'=>'Consultar histórico de atendimentos'],
        ],
        'discharge' => [
            'label'=>'Desfecho',
            'view'=>['medical_records.discharge.view'=>'Consultar desfecho'],
            'actions'=>['medical_records.discharge.create'=>'Registrar desfecho'],
        ],
        'documents' => [
            'label'=>'Documentos',
            'view'=>['medical_records.documents.view'=>'Consultar documentos emitidos'],
            'actions'=>['medical_records.documents.create'=>'Emitir documentos no próprio atendimento'],
        ],
        'registration' => [
            'label'=>'Cadastro',
            'catalog_label'=>'Cadastro e anexos',
            'clinical'=>false,
            'prefixes'=>['patients.registration.','patient_documents.'],
            'view'=>['patients.registration.view'=>'Abrir ficha cadastral no prontuário'],
            'actions'=>[
                'patient_documents.administrative.view'=>'Visualizar documentos digitalizados cadastrais',
                'patient_documents.administrative.create'=>'Anexar documentos digitalizados cadastrais',
                'patient_documents.clinical.view'=>'Visualizar documentos digitalizados clínicos',
                'patient_documents.clinical.create'=>'Anexar documentos digitalizados clínicos',
            ],
        ],
    ];

    /** Todas as permissões declaradas podem ser registradas, nunca concedidas automaticamente. */
    public static function permissions(): array
    {
        $permissions=[];
        foreach(self::TABS as $tab) $permissions += $tab['view']+($tab['actions']??[]);
        return $permissions;
    }

    /** Retorna a chave/legenda da aba para permissões atuais e ações futuras no mesmo namespace. */
    public static function location(string $slug): ?array
    {
        foreach(self::TABS as $key=>$tab){
            $prefixes=$tab['prefixes']??['medical_records.'.$key.'.'];
            if(isset($tab['view'][$slug])||isset($tab['actions'][$slug]))
                return [$key,$tab['catalog_label']??$tab['label']];
            foreach($prefixes as $prefix) if(str_starts_with($slug,$prefix))
                return [$key,$tab['catalog_label']??$tab['label']];
        }
        return null;
    }

    public static function visibilityHint(string $slug): ?string
    {
        foreach(self::TABS as $key=>$tab){
            if(!isset($tab['view'][$slug]))continue;
            if($key==='conditions')return $slug==='medical_records.allergies.view'
                ?'Controla as alergias na aba e no acolhimento.':'Controla os problemas de saúde dentro da aba.';
            return 'Controla a visibilidade da aba '.$tab['label'].'.';
        }
        return null;
    }

    /** Não substitui acesso ao paciente, contexto, permissões de ação ou guarda de cada controlador. */
    public static function sections(callable $allows, bool $conditionsAllowed): array
    {
        $patient=$allows('patients.view');
        $clinical=$patient&&$allows('medical_records.view');
        $sections=[];
        foreach(self::TABS as $key=>$tab){
            $permitted=false;
            if($patient&&(!($tab['clinical']??true)||$clinical)){
                // Preserva as regras especiais de PatientConditions (visibilidade de pelo menos um tipo).
                if($key==='conditions')$permitted=$conditionsAllowed;
                else{
                    foreach(array_keys($tab['view']) as $slug){
                        if($allows($slug)){$permitted=true;break;}
                    }
                }
            }
            $sections[$key]=[$tab['label'],$permitted];
        }
        return $sections;
    }
}
