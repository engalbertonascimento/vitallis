@if(session('clinic_draft_warning'))
@php
    $review=\App\Models\Appointment::query()->whereKey(session('clinic_draft_warning'))
        ->where('unit_id',session('active_unit_id'))->where('network_id',session('active_network_id'))->where('status','in_progress')->first();
@endphp
@if($review && auth()->user()->hasPermission('appointments.complete') && ((int)$review->professional_user_id===(int)auth()->id() || auth()->user()->hasPermission('medical_records.supervise')))
<div class="vt-safety-note" role="alert">
<strong>Consulta #{{ $review->id }} · Paciente nº {{ $review->patient_id }} · {{ $review->starts_at->format('d/m/Y H:i') }}</strong>
<p>Existe um rascunho de evolução ou desfecho. O atendimento continua aberto. Revise o prontuário antes de encerrar. Após o encerramento, o rascunho poderá ficar sem edição.</p>
<div class="flex flex-wrap gap-3">
@if(auth()->user()->hasPermission('medical_records.view') && auth()->user()->hasPermission('patients.view'))
<a class="underline" href="{{ route('patients.show',$review->patient_id) }}">Revisar prontuário</a>
@endif
<form action="{{ route('appointments.complete',$review) }}" method="POST" data-vit-confirm="Encerrar com rascunho?" data-danger="1" data-message="A consulta #{{ $review->id }} será encerrada sem concluir o rascunho." data-primary="Encerrar mesmo assim">
@csrf
@method('PATCH')
<input type="hidden" name="ack_drafts" value="1">
<button type="submit" class="underline">Encerrar mesmo assim</button>
</form>
</div></div>
@endif
@endif
