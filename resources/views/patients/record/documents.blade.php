@php
    $docWork=\App\Services\PatientConditions::scope($patient,auth()->user());
    abort_unless($docWork && $ok('medical_records.documents.view'),403);
    $types=\App\Http\Controllers\ClinicOperationsController::TYPES;
    $registrations=\App\Http\Controllers\ClinicOperationsController::registrations(auth()->id())->get();
    $docScope=['network_id'=>$docWork->network_id,'unit_id'=>$docWork->unit_id,'patient_id'=>$patient->id];
    $issued=\Illuminate\Support\Facades\DB::table('clinic_documents')->where($docScope)->orderByDesc('id')->simplePaginate(8,['*'],'docs_page')->withQueryString();
    $visits=$patient->active && $ok('medical_records.documents.create')
        ? \App\Models\Appointment::where($docScope)->where('professional_user_id',auth()->id())->where('status','in_progress')->get():collect();
@endphp
@include('clinic.style')
<div class="vc4 vc-scroll" style="padding:12px;max-height:65vh;overflow:auto">
@if($visits->isNotEmpty() && !$registrations->count())
<p class="vt-safety-note">Atualize o registro profissional no cadastro de usuário para poder emitir documentos.</p>
@elseif($visits->isNotEmpty())
<form class="vc-card" method="post" data-vt-clinic="documents" data-vit-confirm="Registrar documento?" data-message="Confira o paciente e o texto. O documento ficará no histórico sem edição posterior." data-primary="Registrar" action="{{ route('clinic.issue',$patient) }}">
@csrf
<input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
<h2>Novo documento · {{ $patient->name }}</h2>
@if($errors->any())<p class="vc-error" role="alert">{{ $errors->first() }}</p>@endif
<div class="vc-fields">
<label>Atendimento<select name="appointment_id" required>
@if($visits->count()>1)<option value="">Escolha o atendimento</option>@endif
@foreach($visits as $visit)<option value="{{ $visit->id }}" @selected(old('appointment_id')==$visit->id)>#{{ $visit->id }} · {{ $visit->starts_at->format('d/m/Y H:i') }}</option>@endforeach</select></label>
<label>Tipo<select name="kind" required><option value="">Escolha o documento</option>@foreach($types as $key=>$type)<option value="{{ $key }}" @selected(old('kind')===$key)>{{ $type }}</option>@endforeach</select></label>
<label>Registro profissional<select name="registration_id" required><option value="">Selecione seu registro</option>@foreach($registrations as $reg)<option value="{{ $reg->id }}" @selected(old('registration_id')==$reg->id)>{{ $reg->council }} / {{ $reg->registration_state }} · {{ $reg->registration_number }}</option>@endforeach</select></label>
</div>
<label>Texto do documento<textarea name="body" rows="5" maxlength="6000" required placeholder="Redija o texto que será impresso e confira as datas.">{{ old('body') }}</textarea></label>
<div class="vc-row" style="margin-top:12px"><small>Emissão para assinatura manual pelo profissional responsável.</small><button class="vc-btn">Registrar documento</button></div>
</form>
@endif
<section class="vc-card"><h2>Documentos desta unidade</h2>
@forelse($issued as $doc)
<div class="vc-row vc-item"><div><b>{{ $types[$doc->kind] }} #{{ $doc->id }}</b><small>{{ \Illuminate\Support\Carbon::parse($doc->created_at)->format('d/m/Y H:i') }} · {{ $doc->author_name }}</small></div>
<a class="vc-btn vc-alt" href="{{ route('clinic.print',[$patient,$doc->id]) }}" target="_blank" rel="noopener">Abrir para impressão</a></div>
@empty<p class="vc-note">Nenhum documento emitido nesta unidade.</p>@endforelse
{{ $issued->links() }}</section>
</div>
