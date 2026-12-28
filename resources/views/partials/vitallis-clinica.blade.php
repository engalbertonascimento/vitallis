<style>
.vt-safety-note{padding:8px 12px;margin:6px 0;border:1px solid #fcd68a;border-radius:8px;background:#fffbeb;color:#854d0e;font-size:13px;line-height:1.4}
.vt-safety-note[hidden]{display:none!important}
.vt-safety-note[data-error]{background:#fff1f2;border-color:#fecdd3;color:#9f1239}
.vt-tracked [aria-invalid=true]{outline:2px solid #be123c;outline-offset:1px}
.vt-tracked [aria-disabled=true]{opacity:.65;cursor:wait}
#nursing-root .nr-tabs{position:sticky;top:0;z-index:2;background:white;padding:4px 0}
#nursing-root .nr-tabs [data-vt-error]{box-shadow:inset 0 -3px #be123c}
#nursing-root .nr-tabs [data-vt-error]:after{content:" · Revisar";color:#9f1239}
#vr #vitallis-anamnesis .an-fields textarea:focus,#nursing-root :is(input,textarea):focus{outline:2px solid #047857;outline-offset:1px}
#exams-root #exam-editor :is(input,textarea,select){max-width:100%;box-sizing:border-box}
@media(max-width:850px){#nursing-root .nr-layout,#nursing-root .nr-grid,#vr #vitallis-anamnesis .an-fields{grid-template-columns:minmax(0,1fr)}#nursing-root .nr-wide{grid-column:auto}}
</style>
<script>
(()=>{
'use strict';
const hints={
 chief_complaint:'Descreva o motivo da consulta nas palavras do paciente.',
 history:'Registre o início, a duração e a evolução dos sintomas.',
 physical_exam:'Descreva os achados do exame realizado.',
 assessment:'Registre a avaliação e as hipóteses consideradas.',
 plan:'Descreva a conduta, as orientações e o acompanhamento.',
 medical_history:'Registre antecedentes pessoais e familiares relevantes.',
 allergies:'Informe a substância e a reação relatada. Confira também Problemas e alergias.',
 current_medications:'Informe os medicamentos em uso conforme o relato.',
 lifestyle:'Registre hábitos e condições relevantes para o atendimento.',
 nursing_notes:'Descreva as observações do acolhimento.',
 referral:'Indique o destino e o motivo do encaminhamento.',
 symptom_duration:'Informe o tempo e a unidade.',
 subjective_text:'Registre queixas e informações relatadas.',
 objective_text:'Registre os achados observados e os dados aferidos.',
 assessment_text:'Descreva sua avaliação da evolução.',
 plan_text:'Registre as condutas e os próximos passos.',
 body:'Indique o que deve ser complementado ou corrigido e o motivo.'
};
function start(){
 const main=document.querySelector('main')||document.body;
 const notice=document.createElement('div');
 notice.className='vt-safety-note';notice.setAttribute('role','status');
 notice.hidden=true;main.prepend(notice);
 const network=()=>{
  notice.hidden=navigator.onLine;
  notice.textContent=notice.hidden?'':'O navegador indica conexão limitada. Mantenha a tela aberta e confira se o último registro foi salvo antes de repetir a operação.';
 };
 window.addEventListener('offline',network);window.addEventListener('online',network);network();
 for(const el of document.querySelectorAll('#vr textarea, #nursing-root input[type=text], #ev-form textarea, #vitallis-anamnesis textarea, #nursing-root textarea')){
  if(el.disabled||el.readOnly||!Object.hasOwn(hints,el.name))continue;
  if(el.name==='body'&&!el.id.endsWith('-addendum-body'))continue;
  if(!el.placeholder||el.placeholder==='Registre as informações clínicas pertinentes.')el.placeholder=hints[el.name];
 }
 for(const f of document.querySelectorAll('form[data-vt-clinic]')){
  if(f.classList.contains('vt-tracked'))continue;
  f.classList.add('vt-tracked');
  const msg=document.createElement('div');msg.className='vt-safety-note';msg.hidden=true;
  msg.setAttribute('role','status'); f.prepend(msg);
  const btn=f.querySelector('button[type=submit]');
  let dirty=f.dataset.vtRetry==='1' && f.dataset.vtClinic!=='5',sending=false;
  function update(){
   msg.hidden=!dirty&&!sending;
   msg.textContent=sending?'Enviando… Aguarde a confirmação do sistema.':dirty?'Alterações não salvas. Salve antes de sair.':'';
   if(btn){if(sending)btn.setAttribute('aria-disabled','true');else btn.removeAttribute('aria-disabled')}
  }
  function reveal(el){
   const pane=el.closest('[data-nr-pane]');
   if(pane)f.querySelector('[data-nr-tab="'+pane.dataset.nrPane+'"]')?.click();
  }
  const invalid=[...f.querySelectorAll('[aria-invalid=true]')];
  for(const el of invalid){
   const pane=el.closest('[data-nr-pane]');
   if(pane)f.querySelector('[data-nr-tab="'+pane.dataset.nrPane+'"]')?.setAttribute('data-vt-error','1');
  }
  if(invalid.length){reveal(invalid[0]);invalid[0].focus()}
  f.addEventListener('invalid',e=>{if(e.target===f.querySelector(':invalid'))reveal(e.target)},true);
  for(const ev of ['input','change']) f.addEventListener(ev,e=>{
   if(!e.target.name||e.target.type==='hidden')return;
   dirty=true;update();
  });
  f.addEventListener('submit',e=>{
   if(e.defaultPrevented)return;
   if(sending){e.preventDefault();return}
   sending=true;update();
   queueMicrotask(()=>{if(e.defaultPrevented){sending=false;update()}});
  });
  window.addEventListener('beforeunload',e=>{if(dirty&&!sending){e.preventDefault();e.returnValue=''}});
  window.addEventListener('pageshow',()=>{sending=false;update()});
  update();
 }
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
</script>
