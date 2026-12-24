{{-- Vitallis: orientações visuais para os campos editáveis do prontuário. --}}
<style>
#vr .vr-page input.vt-placeholder::placeholder,#vr .vr-page textarea.vt-placeholder::placeholder{
    color:#64748b;opacity:1
}
</style>
<script id="vt-prontuario-placeholders" data-tab="{{ $activeTab }}">
(()=>{
    'use strict';
    const tab=document.currentScript.dataset.tab;
    const examples={
        nursing:{
            chief_complaint:'Ex.: Dor de cabeça desde ontem.',
            symptom_duration:'Ex.: Há 2 dias',
            medical_history:'Ex.: Condições prévias, cirurgias e antecedentes familiares.',
            allergies:'Ex.: Substância e reação relatada, se houver.',
            current_medications:'Ex.: Nome e informações dos medicamentos em uso.',
            lifestyle:'Ex.: Hábitos de sono, alimentação e atividade física.',
            blood_pressure:'Ex.: 120/80',
            heart_rate:'Ex.: 78',
            respiratory_rate:'Ex.: 18',
            temperature:'Ex.: 36,5',
            oxygen_saturation:'Ex.: 98',
            weight:'Ex.: 72,5',
            height:'Ex.: 170',
            blood_glucose:'Ex.: 95',
            pain_scale:'Ex.: 3',
            nursing_notes:'Ex.: Informações observadas durante o acolhimento.',
            referral:'Ex.: Setor ou profissional de destino e motivo.'
        },
        anamnesis:{
            chief_complaint:'Ex.: Dor de cabeça desde ontem.',
            history:'Ex.: Início, duração, evolução e sintomas associados.',
            physical_exam:'Ex.: Achados do exame físico realizado.',
            assessment:'Ex.: Impressão clínica e hipóteses avaliadas.',
            plan:'Ex.: Conduta definida e orientações ao paciente.',
            medical_history:'Ex.: Antecedentes pessoais e familiares relevantes.',
            current_medications:'Ex.: Medicamentos informados pelo paciente.',
            allergies:'Ex.: Substância e reação relatada, se houver.',
            lifestyle:'Ex.: Hábitos e condições de vida relevantes.'
        },
        evolutions:{
            subjective_text:'Ex.: Sintomas e informações relatadas pelo paciente.',
            objective_text:'Ex.: Achados observados e dados do exame realizado.',
            assessment_text:'Ex.: Avaliação clínica e evolução do quadro.',
            plan_text:'Ex.: Conduta definida e orientações registradas.',
            notes:'Ex.: Informações complementares sobre esta evolução.',
            body:'Ex.: Informação omitida ou correção, com o motivo do adendo.',
            search:'Ex.: Profissional ou registro'
        },
        prescriptions:{
            medication_name:'Ex.: Nome do medicamento',
            presentation:'Informe a apresentação prescrita',
            dose:'Informe a dose prescrita',
            frequency:'Informe a frequência prescrita',
            duration:'Informe a duração prescrita',
            instructions:'Ex.: Orientações específicas para este item.',
            general_instructions:'Ex.: Recomendações gerais fornecidas ao paciente.',
            quantity:'Informe a quantidade'
        },
        exams:{
            exam_name:'Ex.: Nome do exame',
            instructions:'Ex.: Orientações ou condições para realização do exame.',
            clinical_justification:'Ex.: Indicação clínica e motivo da solicitação.',
            justification:'Ex.: Motivo clínico da solicitação.'
        },
        conditions:{
            reaction:'Ex.: Reação relatada após contato com a substância.',
            code:'Ex.: Código CID-10, quando aplicável',
            notes:'Ex.: Contexto clínico e informações complementares.',
            reason:'Ex.: Motivo clínico da alteração.'
        },
        journey:{
            notes:'Ex.: Informações sobre a movimentação.',
            reason:'Ex.: Motivo da movimentação ou do encaminhamento.',
            observations:'Ex.: Observações sobre a passagem pelo setor.',
            destination:'Ex.: Setor de destino',
            search:'Ex.: Unidade, setor ou profissional'
        },
        discharge:{
            conduct:'Ex.: Conduta clínica adotada durante a consulta.',
            guidance:'Ex.: Orientações fornecidas ao paciente.',
            instructions:'Ex.: Recomendações para continuidade do cuidado.',
            notes:'Ex.: Informações complementares do desfecho.',
            interval_value:'Ex.: 30'
        },
        registration:{
            category:'Ex.: RG, CPF ou comprovante de residência',
            title:'Ex.: RG – frente e verso',
            description:'Ex.: Frente e verso estão no mesmo PDF.',
            search:'Ex.: Título ou tipo de documento'
        },
        summary:{
            search:'Ex.: Informação do prontuário'
        }
    };
    const common={
        notes:'Ex.: Informações complementares.',
        observations:'Ex.: Informações relevantes para o registro.',
        description:'Ex.: Descreva a informação relevante.',
        reason:'Informe o motivo',
        justification:'Informe a justificativa',
        instructions:'Informe as orientações',
        search:'Digite para buscar',
        query:'Digite para buscar',
        q:'Digite para buscar',
        name:'Informe o nome'
    };
    const selector='input,textarea';
    const types=new Set(['text','search','tel','url','email','number','password']);
    function fold(value){
        return String(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    }
    function fieldKey(el){
        const name=el.name||'';
        const parts=name.match(/[^\[\]]+/g)||[];
        return (parts.at(-1)||el.dataset.field||'').toLowerCase();
    }
    function labelText(el){
        const direct=el.getAttribute('aria-label');
        if(direct&&direct.trim())return direct.trim();
        const labelled=el.getAttribute('aria-labelledby');
        if(labelled){
            const value=labelled.split(/\s+/).map(id=>document.getElementById(id)?.textContent?.trim()||'').join(' ').trim();
            if(value)return value;
        }
        const label=el.labels?.[0]||el.closest('label');
        if(!label)return '';
        const copy=label.cloneNode(true);
        copy.querySelectorAll('input,textarea,select,button,small,svg,[role="status"],[aria-hidden="true"]').forEach(node=>node.remove());
        return (copy.textContent||'').replace(/\s+/g,' ').replace(/\s*\*\s*$/,'').replace(/\s*\(opcional\)\s*$/i,'').trim();
    }
    function placeholderFor(el){
        const key=fieldKey(el),label=labelText(el),lower=fold(label);
        const formKey=el.form?.elements?.namedItem('_conditions_form')?.value||'';
        if(tab==='conditions'){
            if(key==='label'){
                if(/substancia|agente|alerg/.test(lower))return 'Ex.: Nome da substância ou agente';
                return 'Ex.: Nome da condição clínica';
            }
            if(key==='reason'&&(/inativ/.test(lower)||String(formKey).startsWith('inactive-')))return 'Ex.: Motivo clínico da inativação.';
            if(key==='notes'&&(formKey==='review'||/justificativa.*avaliacao/.test(lower)))return 'Ex.: Como a informação sobre alergias foi verificada.';
        }
        const specific=examples[tab]?.[key]||common[key];
        if(specific)return specific;
        // Campos dinâmicos que não possuem name (por exemplo, quantidade da dose).
        const marker=fold([el.dataset.field,el.dataset.part,el.dataset.input,el.id,label].filter(Boolean).join(' '));
        if(/(busc|pesquis|search|filter|filtro)/.test(marker))return 'Digite para buscar';
        if(/quantidade|quantity|amount/.test(marker))return 'Informe a quantidade';
        if(/dose/.test(marker))return 'Informe a dose prescrita';
        if(/duracao|duration/.test(marker))return 'Informe a duração';
        if(/frequencia|frequency/.test(marker))return 'Informe a frequência';
        if(el.type==='email')return 'Ex.: nome@exemplo.com';
        if(el.type==='tel')return 'Ex.: (71) 90000-0000';
        if(el.type==='url')return 'Ex.: https://exemplo.com';
        const safe=label.replace(/^[\s:\-]+|[\s:\-]+$/g,'');
        if(safe&&safe.length<=90)return 'Informe '+safe.charAt(0).toLocaleLowerCase('pt-BR')+safe.slice(1);
        return el.tagName==='TEXTAREA'?'Descreva as informações pertinentes.':'Digite a informação solicitada';
    }
    function apply(el){
        if(!el.matches(selector)||el.readOnly||el.disabled||el.matches(':disabled')||el.getAttribute('aria-readonly')==='true')return;
        if(el.tagName==='INPUT'&&!types.has(el.type))return;
        // Não introduz dicas em senhas ou campos que não representam conteúdo clínico/cadastral.
        if(el.type==='password'||el.closest('[aria-readonly="true"]'))return;
        const old=el.getAttribute('placeholder');
        const broad=tab==='evolutions'&&['Registre as informações clínicas pertinentes.','Registre informações complementares.'].includes(old);
        if(old&&old.trim()&&!broad)return;
        const hint=placeholderFor(el);
        if(hint){
            el.setAttribute('placeholder',hint);
            el.classList.add('vt-placeholder');
        }
    }
    function scan(root){
        if(root.nodeType===1&&root.matches(selector))apply(root);
        root.querySelectorAll?.(selector).forEach(apply);
    }
    function init(){
        const page=document.querySelector('#vr .vr-page');
        if(!page)return;
        scan(page);
        // Atende linhas incluídas posteriormente e campos liberados por uma ação de edição.
        const observer=new MutationObserver(records=>{
            for(const record of records){
                if(record.type==='attributes'){scan(record.target);continue}
                for(const node of record.addedNodes)if(node.nodeType===1)scan(node);
            }
        });
        observer.observe(page,{subtree:true,childList:true,attributes:true,attributeFilter:['disabled','readonly','aria-readonly','type','name']});
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();
})();
</script>