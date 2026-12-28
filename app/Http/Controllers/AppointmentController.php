<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Schedule;
use App\Models\Unit;
use App\Models\Network;
use App\Services\WorkContext;
use App\Services\ClinicAgenda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\Specialty;
use App\Models\User;
use App\Models\MedicalEncounter;

class AppointmentController extends Controller
{
    /**
     * Agenda da unidade ativa.
     */
public function index(Request $request): View
{
    $user = $request->user();
    $work = WorkContext::current($user);
    $globalConsultation = $work && $work->slug === 'vitallis-admin'
        && !$work->unit_id && !$work->network_id && $user->isVitallisAdmin();
    $agendaNetworks = collect();
    $agendaUnits = collect();
    $agendaNetworkId = null;
    $agendaUnitId = null;
    $context = $this->activeContext($request);

    if ($globalConsultation) {
        // A consulta global não altera a sessão, os vínculos ou o contexto operacional.
        $selection = $request->validate(['network_id'=>'nullable|integer|min:1','unit_id'=>'nullable|integer|min:1']);
        $agendaNetworkId = isset($selection['network_id']) ? (int)$selection['network_id'] : null;
        $agendaUnitId = isset($selection['unit_id']) ? (int)$selection['unit_id'] : null;
        $agendaNetworks = Network::query()->where('active',true)->orderBy('name')->get(['id','name']);
        $agendaUnits = Unit::query()->where('active',true)
            ->whereHas('network',fn($query)=>$query->where('active',true))
            ->orderBy('name')->get(['id','network_id','name','city','state']);
        if ($agendaNetworkId) abort_unless($agendaNetworks->contains('id',$agendaNetworkId),403,'Rede indisponível.');
        $context = null;
        if ($agendaUnitId) {
            $unit=$agendaUnits->firstWhere('id',$agendaUnitId);
            abort_unless($agendaNetworkId && $unit && (int)$unit->network_id===$agendaNetworkId,403,'Unidade indisponível na rede selecionada.');
            $context=(object)['network_id'=>$agendaNetworkId,'unit_id'=>$agendaUnitId];
        }
    } elseif (!$context) {
        abort(403, 'Selecione uma unidade de trabalho para acessar a agenda.');
    }

    // Data selecionada
    try {
        $date = $request->filled('date')
            ? Carbon::createFromFormat('Y-m-d', $request->date)->startOfDay()
            : now()->startOfDay();
    } catch (\Throwable $e) {
        $date = now()->startOfDay();
    }

    $agendaView = compact('user','context','date','globalConsultation','agendaNetworks','agendaUnits','agendaNetworkId','agendaUnitId');
    if (!$context) {
        return view('appointments.index',$agendaView+[
            'schedules'=>collect(),'appointments'=>collect(),'professionals'=>collect(),'specialties'=>collect(),
        ]);
    }

    // Grades válidas para o dia selecionado
    $schedulesQuery = Schedule::query()
        ->with([
            'professional',
            'specialtyRelation',
            'serviceLocation',
        ])
        ->where('network_id', $context->network_id)
        ->where('unit_id', $context->unit_id)
        ->where('active', true)
        ->where('weekday', $date->dayOfWeek)
        ->whereDate('starts_on', '<=', $date->toDateString())
        ->where(function ($query) use ($date) {
            $query
                ->whereNull('ends_on')
                ->orWhereDate('ends_on', '>=', $date->toDateString());
        });

    // Filtro profissional
    if ($request->filled('professional_id')) {
        $schedulesQuery->where(
            'professional_user_id',
            $request->integer('professional_id')
        );
    }

    // Filtro especialidade
    if ($request->filled('specialty_id')) {
        $schedulesQuery->where(
            'specialty_id',
            $request->integer('specialty_id')
        );
    }

    $schedules = $schedulesQuery
        ->orderBy('starts_at')
        ->get();

    // Profissionais disponíveis na unidade
    $professionals = User::query()
        ->whereIn(
            'id',
            Schedule::query()
                ->where('network_id', $context->network_id)
                ->where('unit_id', $context->unit_id)
                ->where('active', true)
                ->whereNotNull('professional_user_id')
                ->select('professional_user_id')
        )
        ->orderBy('name')
        ->get();

    // Especialidades disponíveis na unidade
    $specialties = Specialty::query()
        ->where('active', true)
        ->whereIn(
            'id',
            Schedule::query()
                ->where('network_id', $context->network_id)
                ->where('unit_id', $context->unit_id)
                ->where('active', true)
                ->whereNotNull('specialty_id')
                ->select('specialty_id')
        )
        ->orderBy('name')
        ->get();

    // Agendamentos do dia
    $appointmentsQuery = Appointment::query()
        ->with([
            'patient',
            'professional',
            'schedule.specialtyRelation',
        ])
        ->where('network_id', $context->network_id)
        ->where('unit_id', $context->unit_id)
        ->whereDate('starts_at', $date->toDateString());

    if ($request->filled('professional_id')) {
        $appointmentsQuery->where(
            'professional_user_id',
            $request->integer('professional_id')
        );
    }

    if ($request->filled('specialty_id')) {
        $appointmentsQuery->whereHas(
            'schedule',
            fn ($query) => $query->where(
                'specialty_id',
                $request->integer('specialty_id')
            )
        );
    }

    if ($request->filled('status')) {
        $appointmentsQuery->where('status', $request->status);
    }

    $appointments = $appointmentsQuery
        ->orderBy('starts_at')
        ->get();

    return view('appointments.index', $agendaView + [
        'schedules' => $schedules,
        'appointments' => $appointments,
        'professionals' => $professionals,
        'specialties' => $specialties,
    ]);
}

    /**
     * Formulário para novo agendamento.
     */
    public function create(Request $request): View
    {
        $context = $this->activeContext($request);

        if (! $context) {
            abort(
                403,
                'Selecione uma unidade de trabalho antes de criar um agendamento.'
            );
        }

        /*
         * Pacientes disponíveis na rede da unidade atual.
         */
        $patients = Patient::query()
            ->where('active', true)
            ->whereHas(
                'networks',
                function ($query) use ($context) {
                    $query
                        ->where(
                            'networks.id',
                            $context->network_id
                        )
                        ->where(
                            'patient_network.active',
                            true
                        );
                }
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'social_name',
                'cpf',
                'birth_date',
            ]);

        /*
         * Somente grades ativas da unidade atual.
         */
        $schedules = Schedule::query()
            ->with('professional')
            ->where(
                'network_id',
                $context->network_id
            )
            ->where(
                'unit_id',
                $context->unit_id
            )
            ->where('active', true)
            ->orderBy('professional_user_id')
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->get();

        $unit = Unit::findOrFail(
            $context->unit_id
        );

        $origin = $request->filled('return_from')
            ? ClinicAgenda::origin($request->user(),$context,$request->integer('return_from')) : null;
        return view(
            'appointments.create',
            compact(
                'patients',
                'schedules',
                'origin',
                'unit',
                'context'
            )
        );
    }

    /**
     * Salva um novo agendamento.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $context = $this->activeContext($request);

        if (! $context) {
            abort(
                403,
                'Selecione uma unidade de trabalho antes de criar um agendamento.'
            );
        }

        $validated = $request->validate([
            'return_from'=>['nullable','integer','min:1'],
            'walk_in'=>['nullable','boolean'],
            'outside_hours'=>['nullable','boolean'],
            'patient_id' => [
                'required',
                'integer',
                'exists:patients,id',
            ],

            'schedule_id' => [
                'required',
                'integer',
                'exists:schedules,id',
            ],

            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],

            'time' => [
                'required',
                'date_format:H:i',
            ],

            'reason' => [
                'nullable',
                'string',
                'max:255',
            ],

            'administrative_notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        /*
         * Confirma que o paciente pertence à rede atual.
         */
        $patient = Patient::query()
            ->whereKey($validated['patient_id'])
            ->where('active', true)
            ->whereHas(
                'networks',
                function ($query) use ($context) {
                    $query
                        ->where(
                            'networks.id',
                            $context->network_id
                        )
                        ->where(
                            'patient_network.active',
                            true
                        );
                }
            )
            ->first();

        if (! $patient) {
            abort(
                403,
                'O paciente não está disponível na rede atual.'
            );
        }

        /*
         * Confirma que a grade pertence à unidade ativa.
         */
        $schedule = Schedule::query()
            ->whereKey($validated['schedule_id'])
            ->where(
                'network_id',
                $context->network_id
            )
            ->where(
                'unit_id',
                $context->unit_id
            )
            ->where('active', true)
            ->first();

        if (! $schedule) {
            abort(
                403,
                'A agenda selecionada não pertence à unidade atual.'
            );
        }

        $date = Carbon::createFromFormat(
            'Y-m-d',
            $validated['date']
        )->startOfDay();

        /*
         * O dia selecionado precisa corresponder à grade.
         * Carbon: 0 domingo ... 6 sábado.
         */
        if ($date->dayOfWeek !== (int) $schedule->weekday) {
            throw ValidationException::withMessages([
                'date' =>
                    'A agenda selecionada não possui atendimento neste dia da semana.',
            ]);
        }

        if (
            $date->lt($schedule->starts_on->startOfDay())
            || (
                $schedule->ends_on
                && $date->gt(
                    $schedule->ends_on->startOfDay()
                )
            )
        ) {
            throw ValidationException::withMessages([
                'date' =>
                    'A data escolhida está fora do período de validade desta agenda.',
            ]);
        }

        $startsAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $validated['date'].' '.$validated['time']
        );

        $scheduleStartsAt = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $validated['date'].' '.substr($schedule->starts_at,0,5).':00'
        );

        $scheduleEndsAt = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $validated['date'].' '.substr($schedule->ends_at,0,5).':00'
        );

        $endsAt = $startsAt
            ->copy()
            ->addMinutes(
                $schedule->slot_duration_minutes
            );

        /*
         * O horário precisa caber integralmente na grade.
         */
        if (
            $startsAt->lt($scheduleStartsAt)
            || $endsAt->gt($scheduleEndsAt)
        ) {
            throw ValidationException::withMessages([
                'time' =>
                    'O horário informado está fora da grade selecionada.',
            ]);
        }

        /*
         * O horário também precisa respeitar o intervalo
         * configurado na grade.
         */
        $minutesFromScheduleStart =
            $scheduleStartsAt->diffInMinutes(
                $startsAt,
                false
            );

        if (
            $minutesFromScheduleStart < 0
            || $minutesFromScheduleStart
                % $schedule->slot_duration_minutes !== 0
        ) {
            throw ValidationException::withMessages([
                'time' =>
                    'O horário informado não corresponde a um horário válido desta agenda.',
            ]);
        }

        DB::transaction(
            function () use (
                $validated,
                $context,
                $schedule,
                $patient,
                $user,
                $startsAt,
                $endsAt
            ) {
                /*
                 * Bloqueia a grade durante a verificação
                 * para reduzir risco de dupla marcação.
                 */
                Schedule::query()
                    ->whereKey($schedule->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $appointmentsAtSlot = Appointment::query()
                    ->where(
                        'schedule_id',
                        $schedule->id
                    )
                    ->where(
                        'starts_at',
                        $startsAt
                    )
                    ->whereNotIn(
                        'status',
                        [
                            'cancelled',
                            'no_show',
                        ]
                    )
                    ->count();

                if (
                    $appointmentsAtSlot
                    >= $schedule->slot_capacity
                ) {
                    throw ValidationException::withMessages([
                        'time' =>
                            'Este horário não possui mais vagas disponíveis.',
                    ]);
                }

                /*
                 * Não permite duplicar o mesmo paciente
                 * no mesmo horário da mesma agenda.
                 */
                $patientAlreadyScheduled =
                    Appointment::query()
                        ->where(
                            'schedule_id',
                            $schedule->id
                        )
                        ->where(
                            'patient_id',
                            $patient->id
                        )
                        ->where(
                            'starts_at',
                            $startsAt
                        )
                        ->whereNotIn(
                            'status',
                            [
                                'cancelled',
                                'no_show',
                            ]
                        )
                        ->exists();

                if ($patientAlreadyScheduled) {
                    throw ValidationException::withMessages([
                        'patient_id' =>
                            'Este paciente já possui agendamento neste horário.',
                    ]);
                }

                $walk=!empty($validated['walk_in']);
                $outside=ClinicAgenda::checkSlot($context->unit_id,$startsAt,$endsAt,$walk,!empty($validated['outside_hours']));
                $originId=$validated['return_from']??null;
                if($originId){
                    $origin=ClinicAgenda::origin($user,$context,(int)$originId,true);
                    if($walk || (int)$origin->patient_id!==(int)$patient->id)
                        ClinicAgenda::fail('patient_id','Confira o paciente e a modalidade do retorno.');
                }
                $created=Appointment::create([
                    'network_id' =>
                        $context->network_id,

                    'unit_id' =>
                        $context->unit_id,

                    'schedule_id' =>
                        $schedule->id,

                    'patient_id' =>
                        $patient->id,

                    'professional_user_id' =>
                        $schedule->professional_user_id,

                    'starts_at' =>
                        $startsAt,

                    'ends_at' =>
                        $endsAt,

                    'status' =>
                        'scheduled',

                    'reason' =>
                        $validated['reason'] ?? null,

                    'administrative_notes' =>
                        $validated['administrative_notes']
                        ?? null,

                    'created_by_user_id' =>
                        $user->id,
                ]);
                if($walk || $outside || $originId){
                    DB::table('clinic_bookings')->insert(['appointment_id'=>$created->id,'origin_id'=>$originId,
                        'walk_in'=>$walk,'outside_hours'=>$outside,'author_id'=>$user->id,'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        );

        return redirect()
            ->route('appointments.index')
            ->with(
                'success',
                'Agendamento criado com sucesso.'
            );
    }

    /**
     * Resolve o contexto operacional ativo.
     */
    private function activeContext(
        Request $request
    ): ?object {
        $user = $request->user();
        $work = WorkContext::current($user);
        if ($work) {
            // A consulta de uma agenda global nunca se torna contexto de escrita.
            return $work->unit_id && $work->network_id
                ? (object)['network_id'=>$work->network_id,'unit_id'=>$work->unit_id]
                : null;
        }

        /*
         * Primeiro tenta a sessão.
         */
        $networkId = $request->session()->get(
            'active_network_id'
        );

        $unitId = $request->session()->get(
            'active_unit_id'
        );

        if ($networkId && $unitId) {
            return (object) [
                'network_id' => (int) $networkId,
                'unit_id' => (int) $unitId,
            ];
        }

        /*
         * Fallback para user_contexts.
         */
        $context = DB::table('user_contexts')
            ->where(
                'user_id',
                $user->id
            )
            ->first();

        if (
            ! $context
            || ! $context->network_id
            || ! $context->unit_id
        ) {
            return null;
        }

        return (object) [
            'network_id' =>
                (int) $context->network_id,

            'unit_id' =>
                (int) $context->unit_id,
        ];
    }
    /**
 * Registra a chegada do paciente.
 */
public function checkin(
    Request $request,
    Appointment $appointment
): RedirectResponse {

    $context = $this->activeContext($request);

    if (
        ! $context
        || $appointment->network_id !== $context->network_id
        || $appointment->unit_id !== $context->unit_id
    ) {
        abort(403, 'Este agendamento não pertence à unidade atual.');
    }

    if (! in_array($appointment->status, ['scheduled', 'confirmed'])) {
        return back()->with(
            'error',
            'Este atendimento não permite check-in.'
        );
    }

    DB::transaction(function () use ($appointment, $request, $context) {
        $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
        abort_unless((int)$locked->network_id===(int)$context->network_id && (int)$locked->unit_id===(int)$context->unit_id,403);
        if(!$locked->starts_at->isToday())ClinicAgenda::fail('appointment','A chegada só pode ser registrada no dia da consulta.');
        if($locked->getRawOriginal('starts_at')!==$appointment->getRawOriginal('starts_at'))ClinicAgenda::fail('appointment','O horário foi alterado. Atualize a agenda.');
        if (!in_array($locked->status, ['scheduled','confirmed'])) {
            throw ValidationException::withMessages(['appointment'=>'Chegada já registrada.']);
        }
        $at=now();
        $locked->update(['status'=>'waiting','checked_in_at'=>$at]);
        \App\Services\PatientMovement::enter($locked,$request->user()->id,'arrival',$at,null);
    });

    return back()->with(
        'success',
        'Chegada do paciente registrada com sucesso.'
    );
}
/**
 * Registra ausência do paciente.
 */
public function noShow(
    Request $request,
    Appointment $appointment
): RedirectResponse {

    $context = $this->activeContext($request);

    if (
        ! $context
        || $appointment->network_id !== $context->network_id
        || $appointment->unit_id !== $context->unit_id
    ) {
        abort(403, 'Este agendamento não pertence à unidade atual.');
    }

    if (! in_array($appointment->status, ['scheduled', 'confirmed'])) {
        return back()->with(
            'error',
            'Este atendimento não permite registrar ausência.'
        );
    }

    if (now()->lt($appointment->starts_at)) {
        return back()->with(
            'error',
            'Não é possível registrar ausência antes do horário agendado.'
        );
    }

    ClinicAgenda::transition($appointment,[
        'status' => 'no_show',
    ]);

    return back()->with(
        'success',
        'Paciente registrado como não compareceu.'
    );
}

/**
 * Inicia o atendimento e cria o episódio clínico.
 */
public function start(
    Request $request,
    Appointment $appointment
): RedirectResponse {
    $user = $request->user();

    $context = $this->activeContext($request);

    if (
        ! $context
        || (int) $appointment->network_id
            !== (int) $context->network_id
        || (int) $appointment->unit_id
            !== (int) $context->unit_id
    ) {
        abort(
            403,
            'Este agendamento não pertence à unidade atual.'
        );
    }

    /*
     * O atendimento deve ser iniciado pelo profissional
     * responsável ou por alguém com supervisão clínica.
     */
    $isResponsibleProfessional =
        (int) $appointment->professional_user_id
        === (int) $user->id;

    $canSupervise = $user->hasPermission(
        'medical_records.supervise'
    );

    if (
        ! $isResponsibleProfessional
        && ! $canSupervise
        && ! $user->isVitallisAdmin()
    ) {
        abort(
            403,
            'Somente o profissional responsável ou um supervisor autorizado pode iniciar este atendimento.'
        );
    }

    if ($appointment->status !== 'waiting') {
        return back()->with(
            'error',
            'Somente pacientes aguardando podem iniciar atendimento.'
        );
    }

    DB::transaction(
        function () use (
            $appointment,
            $user,
            $context
        ) {
            /*
             * Bloqueia o agendamento para impedir
             * dois profissionais iniciando simultaneamente.
             */
            $lockedAppointment = Appointment::query()
                ->with([
                    'schedule',
                    'medicalEncounter',
                ])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int)$lockedAppointment->network_id===(int)$context->network_id
                && (int)$lockedAppointment->unit_id===(int)$context->unit_id
                && (int)$lockedAppointment->patient_id===(int)$appointment->patient_id
                && (int)$lockedAppointment->professional_user_id===(int)$appointment->professional_user_id,403);
            if ($lockedAppointment->status !== 'waiting') {
                throw ValidationException::withMessages([
                    'appointment' =>
                        'Este atendimento já foi iniciado ou não está mais aguardando.',
                ]);
            }

            $rules = DB::table('unit_settings')->where('unit_id', $lockedAppointment->unit_id)->first();
            if (($rules?->requires_nursing_triage || $rules?->requires_nursing_before_medical)
                && ! DB::table('nursing_assessments')
                    ->where('appointment_id', $lockedAppointment->id)
                    ->where('network_id', $lockedAppointment->network_id)
                    ->where('unit_id', $lockedAppointment->unit_id)
                    ->where('patient_id', $lockedAppointment->patient_id)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'appointment' => 'Realize o acolhimento de enfermagem antes de iniciar o atendimento.',
                ]);
            }

            $startedAt = now();
            \App\Services\PatientMovement::enter($lockedAppointment,$user->id,'medical',$startedAt,$lockedAppointment->schedule?->service_location_id);

            $lockedAppointment->update([
                'status' => 'in_progress',
            ]);

            /*
             * Um agendamento gera somente um episódio clínico.
             *
             * firstOrCreate também protege casos em que uma
             * tentativa anterior criou o episódio antes de
             * uma nova requisição ou repetição do fluxo.
             */
            MedicalEncounter::firstOrCreate(
                [
                    'appointment_id' =>
                        $lockedAppointment->id,
                ],
                [
                    'patient_id' =>
                        $lockedAppointment->patient_id,

                    'network_id' =>
                        $context->network_id,

                    'unit_id' =>
                        $context->unit_id,

                    'professional_user_id' =>
                        $lockedAppointment
                            ->professional_user_id,

                    'specialty_id' =>
                        $lockedAppointment
                            ->schedule
                            ?->specialty_id,

                    'service_location_id' =>
                        $lockedAppointment
                            ->schedule
                            ?->service_location_id,

                    'status' =>
                        'in_progress',

                    'started_at' =>
                        $startedAt,

                    'reason' =>
                        $lockedAppointment->reason,

                    'created_by_user_id' =>
                        $user->id,

                    'updated_by_user_id' =>
                        $user->id,
                ]
            );
        }
    );

    return back()->with(
        'success',
        'Atendimento iniciado e episódio clínico criado com sucesso.'
    );
}

/**
 * Finaliza o atendimento administrativo e clínico.
 */
public function complete(
    Request $request,
    Appointment $appointment
): RedirectResponse {
    $user = $request->user();

    $context = $this->activeContext($request);

    if (
        ! $context
        || (int) $appointment->network_id
            !== (int) $context->network_id
        || (int) $appointment->unit_id
            !== (int) $context->unit_id
    ) {
        abort(
            403,
            'Este agendamento não pertence à unidade atual.'
        );
    }

    $isResponsibleProfessional =
        (int) $appointment->professional_user_id
        === (int) $user->id;

    $canSupervise = $user->hasPermission(
        'medical_records.supervise'
    );

    if (
        ! $isResponsibleProfessional
        && ! $canSupervise
        && ! $user->isVitallisAdmin()
    ) {
        abort(
            403,
            'Somente o profissional responsável ou um supervisor autorizado pode finalizar este atendimento.'
        );
    }

    if ($appointment->status !== 'in_progress') {
        return back()->with(
            'error',
            'Somente atendimentos em andamento podem ser finalizados.'
        );
    }

    $review = DB::transaction(
        function () use (
            $appointment,
            $request,
            $user,
            $context
        ) {
            $lockedAppointment = Appointment::query()
                ->with([
                    'schedule',
                    'medicalEncounter',
                ])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int)$lockedAppointment->network_id===(int)$context->network_id
                && (int)$lockedAppointment->unit_id===(int)$context->unit_id
                && (int)$lockedAppointment->patient_id===(int)$appointment->patient_id
                && (int)$lockedAppointment->professional_user_id===(int)$appointment->professional_user_id,403);
            if ($lockedAppointment->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'appointment' =>
                        'Este atendimento não está mais em andamento.',
                ]);
            }

            $rules = DB::table('unit_settings')->where('unit_id', $lockedAppointment->unit_id)->first();
            if ($rules?->requires_clinical_record_before_completion
                && ! DB::table('medical_encounters as m')
                    ->where('m.appointment_id', $lockedAppointment->id)
                    ->where('m.network_id', $lockedAppointment->network_id)
                    ->where('m.unit_id', $lockedAppointment->unit_id)
                    ->where('m.patient_id', $lockedAppointment->patient_id)
                    ->whereNull('m.deleted_at')
                    ->where(fn ($q) => $q->whereNotNull('m.assessment')->orWhereNotNull('m.history')
                        ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('clinical_evolutions as ce')
                            ->whereColumn('ce.medical_encounter_id', 'm.id')))
                    ->exists()) {
                throw ValidationException::withMessages([
                    'appointment' => 'Registre as informações clínicas antes de finalizar o atendimento.',
                ]);
            }

            if(ClinicAgenda::drafts($lockedAppointment) && !$request->boolean('ack_drafts')){
                return back()->with('clinic_draft_warning',$lockedAppointment->id);
            }
            $completedAt = now();
            \App\Services\PatientMovement::close($lockedAppointment,$user->id,$completedAt);

            $lockedAppointment->update([
                'status' => 'completed',
                'completed_at' => $completedAt,
            ]);

            /*
             * firstOrCreate cobre atendimentos iniciados antes
             * da implantação de medical_encounters.
             */
            $encounter = MedicalEncounter::firstOrCreate(
                [
                    'appointment_id' =>
                        $lockedAppointment->id,
                ],
                [
                    'patient_id' =>
                        $lockedAppointment->patient_id,

                    'network_id' =>
                        $context->network_id,

                    'unit_id' =>
                        $context->unit_id,

                    'professional_user_id' =>
                        $lockedAppointment
                            ->professional_user_id,

                    'specialty_id' =>
                        $lockedAppointment
                            ->schedule
                            ?->specialty_id,

                    'service_location_id' =>
                        $lockedAppointment
                            ->schedule
                            ?->service_location_id,

                    'status' =>
                        'in_progress',

                    'started_at' =>
                        $lockedAppointment->checked_in_at
                        ?? $completedAt,

                    'reason' =>
                        $lockedAppointment->reason,

                    'created_by_user_id' =>
                        $user->id,
                ]
            );

            $encounter->update([
                'status' =>
                    'completed',

                'completed_at' =>
                    $completedAt,

                'updated_by_user_id' =>
                    $user->id,

                'completed_by_user_id' =>
                    $user->id,
            ]);
        }
    );

    if ($review instanceof RedirectResponse) return $review;
    return back()->with(
        'success',
        'Atendimento finalizado com sucesso.'
    );
}

/**
 * Confirma o agendamento.
 */
public function confirm(
    Request $request,
    Appointment $appointment
): RedirectResponse {
    $context = $this->activeContext($request);

    if (
        ! $context
        || $appointment->network_id !== $context->network_id
        || $appointment->unit_id !== $context->unit_id
    ) {
        abort(403, 'Este agendamento não pertence à unidade atual.');
    }

    if ($appointment->status !== 'scheduled') {
        return back()->with(
            'error',
            'Somente agendamentos pendentes podem ser confirmados.'
        );
    }

    ClinicAgenda::transition($appointment,[
        'status' => 'confirmed',
        'confirmed_at' => now(),
    ]);

    return back()->with(
        'success',
        'Agendamento confirmado com sucesso.'
    );
}


/**
 * Cancela um agendamento.
 */
public function cancel(
    Request $request,
    Appointment $appointment
): RedirectResponse {
    $context = $this->activeContext($request);

    if (
        ! $context
        || $appointment->network_id !== $context->network_id
        || $appointment->unit_id !== $context->unit_id
    ) {
        abort(403, 'Este agendamento não pertence à unidade atual.');
    }

    if (! in_array($appointment->status, ['scheduled', 'confirmed'])) {
        return back()->with(
            'error',
            'Este agendamento não pode mais ser cancelado.'
        );
    }

    ClinicAgenda::transition($appointment,[
        'status' => 'cancelled',
        'cancelled_at' => now(),
        'cancelled_by_user_id' => $request->user()->id,
    ]);

    return back()->with(
        'success',
        'Agendamento cancelado com sucesso.'
    );
}


/**
 * Tela para reagendar um atendimento.
 */
public function reschedule(
    Request $request,
    Appointment $appointment
): View {
    $context = $this->activeContext($request);

    if (
        ! $context
        || $appointment->network_id !== $context->network_id
        || $appointment->unit_id !== $context->unit_id
    ) {
        abort(403, 'Este agendamento não pertence à unidade atual.');
    }

    if (! in_array($appointment->status, ['scheduled', 'confirmed'])) {
        abort(422, 'Este agendamento não pode ser reagendado.');
    }

    $appointment->load([
        'patient',
        'professional',
        'schedule.specialtyRelation',
    ]);

    $schedules = Schedule::query()
        ->with([
            'professional',
            'specialtyRelation',
            'serviceLocation',
        ])
        ->where('network_id', $context->network_id)
        ->where('unit_id', $context->unit_id)
        ->where('active', true)
        ->orderBy('professional_user_id')
        ->orderBy('weekday')
        ->orderBy('starts_at')
        ->get();

    return view('appointments.reschedule', [
        'appointment' => $appointment,
        'schedules' => $schedules,
        'context' => $context,
    ]);
}

/**
 * Salva o reagendamento.
 */
public function updateSchedule(
    Request $request,
    Appointment $appointment
): RedirectResponse {
    $context = $this->activeContext($request);

    if (
        ! $context
        || $appointment->network_id !== $context->network_id
        || $appointment->unit_id !== $context->unit_id
    ) {
        abort(403, 'Este agendamento não pertence à unidade atual.');
    }

    if (! in_array($appointment->status, ['scheduled', 'confirmed'])) {
        return back()->with(
            'error',
            'Este agendamento não pode ser reagendado.'
        );
    }

    $validated = $request->validate([
        'schedule_id' => [
            'required',
            'integer',
            'exists:schedules,id',
        ],
        'date' => [
            'required',
            'date_format:Y-m-d',
            'after_or_equal:today',
        ],
        'time' => [
            'required',
            'date_format:H:i',
        ],
    ]);

    $schedule = Schedule::query()
        ->whereKey($validated['schedule_id'])
        ->where('network_id', $context->network_id)
        ->where('unit_id', $context->unit_id)
        ->where('active', true)
        ->firstOrFail();

    $date = Carbon::createFromFormat(
        'Y-m-d',
        $validated['date']
    )->startOfDay();

    if ($date->dayOfWeek !== (int) $schedule->weekday) {
        throw ValidationException::withMessages([
            'date' => 'A grade selecionada não possui atendimento neste dia.',
        ]);
    }

    if (
        $date->lt($schedule->starts_on->startOfDay())
        || (
            $schedule->ends_on
            && $date->gt($schedule->ends_on->startOfDay())
        )
    ) {
        throw ValidationException::withMessages([
            'date' => 'A data está fora da validade desta grade.',
        ]);
    }

    $startsAt = Carbon::createFromFormat(
        'Y-m-d H:i',
        $validated['date'].' '.$validated['time']
    );

    $scheduleStartsAt = Carbon::createFromFormat(
        'Y-m-d H:i:s',
        $validated['date'].' '.substr($schedule->starts_at,0,5).':00'
    );

    $scheduleEndsAt = Carbon::createFromFormat(
        'Y-m-d H:i:s',
        $validated['date'].' '.substr($schedule->ends_at,0,5).':00'
    );

    $endsAt = $startsAt
        ->copy()
        ->addMinutes($schedule->slot_duration_minutes);

    if (
        $startsAt->lt($scheduleStartsAt)
        || $endsAt->gt($scheduleEndsAt)
    ) {
        throw ValidationException::withMessages([
            'time' => 'O horário está fora da grade selecionada.',
        ]);
    }

    $minutesFromStart = $scheduleStartsAt->diffInMinutes(
        $startsAt,
        false
    );

    if (
        $minutesFromStart < 0
        || $minutesFromStart % $schedule->slot_duration_minutes !== 0
    ) {
        throw ValidationException::withMessages([
            'time' => 'O horário não corresponde a um intervalo válido da grade.',
        ]);
    }

    DB::transaction(function () use (
        $appointment,
        $schedule,
        $startsAt,
        $endsAt,
        $request
    ) {
        Schedule::query()
            ->whereKey($schedule->id)
            ->lockForUpdate()
            ->firstOrFail();

        $appointmentsAtSlot = Appointment::query()
            ->where('schedule_id', $schedule->id)
            ->where('starts_at', $startsAt)
            ->whereKeyNot($appointment->id)
            ->whereNotIn('status', [
                'cancelled',
                'no_show',
            ])
            ->count();

        if ($appointmentsAtSlot >= $schedule->slot_capacity) {
            throw ValidationException::withMessages([
                'time' => 'Este horário não possui mais vagas disponíveis.',
            ]);
        }

        $fresh=Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
        if($fresh->status!==$appointment->status || $fresh->getRawOriginal('starts_at')!==$appointment->getRawOriginal('starts_at')
            || $fresh->unit_id!==$appointment->unit_id || $fresh->patient_id!==$appointment->patient_id)
            ClinicAgenda::fail('time','O agendamento foi alterado. Atualize a agenda.');
        if(Appointment::query()->whereKeyNot($appointment->id)->where('patient_id',$appointment->patient_id)
            ->where('schedule_id',$schedule->id)->where('starts_at',$startsAt)->whereNotIn('status',['cancelled','no_show'])->exists())
            ClinicAgenda::fail('time','Este paciente já está agendado nesse horário.');
        $walk=(bool)DB::table('clinic_bookings')->where('appointment_id',$appointment->id)->value('walk_in');
        $outside=ClinicAgenda::checkSlot($appointment->unit_id,$startsAt,$endsAt,$walk,$request->boolean('outside_hours'));
        if($outside)DB::table('clinic_bookings')->updateOrInsert(['appointment_id'=>$appointment->id],
            ['outside_hours'=>true,'author_id'=>$request->user()->id,'updated_at'=>now()]);
        $appointment->update([
            'schedule_id' => $schedule->id,
            'professional_user_id' => $schedule->professional_user_id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,

            // Reagendamento volta para pendente de confirmação.
            'status' => 'scheduled',
            'confirmed_at' => null,
            'checked_in_at' => null,
        ]);
    });

    return redirect()
        ->route('appointments.index', [
            'date' => $startsAt->format('Y-m-d'),
        ])
        ->with(
            'success',
            'Agendamento reagendado com sucesso.'
        );
}

}
