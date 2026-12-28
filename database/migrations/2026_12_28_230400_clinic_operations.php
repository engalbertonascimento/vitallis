<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    private const RIGHTS = [
        'appointments.returns'=>'Consultar e agendar retornos indicados',
        'clinic_cash.view'=>'Consultar caixa da unidade',
        'clinic_cash.receive'=>'Registrar recebimentos',
        'clinic_cash.reverse'=>'Estornar recebimentos',
        'clinic_cash.close'=>'Fechar o caixa da unidade',
        'medical_records.documents.view'=>'Consultar documentos emitidos',
        'medical_records.documents.create'=>'Emitir documentos no próprio atendimento',
        'medical_records.evolutions.nutrition'=>'Registrar evolução de nutrição',
        'medical_records.evolutions.psychology'=>'Registrar evolução de psicologia',
        'medical_records.evolutions.physiotherapy'=>'Registrar evolução de fisioterapia',
    ];

    public function up(): void
    {
        Schema::create('clinic_bookings', function(Blueprint $t){
            $t->foreignId('appointment_id')->primary()->constrained('appointments')->restrictOnDelete();
            $t->foreignId('origin_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $t->boolean('walk_in')->default(false);
            $t->boolean('outside_hours')->default(false);
            $t->foreignId('author_id')->constrained('users');
            $t->timestamps();
        });
        Schema::create('clinic_documents', function(Blueprint $t){
            $t->id();
            $t->uuid('token')->unique();
            foreach(['appointment'=>'appointments','network'=>'networks','unit'=>'units','patient'=>'patients','author'=>'users','role'=>'roles'] as $field=>$table)
                $t->foreignId($field.'_id')->constrained($table)->restrictOnDelete();
            $t->string('kind',30);
            $t->string('registration',100);
            $t->string('author_name');
            $t->string('patient_name');
            $t->string('unit_name');
            $t->text('body');
            $t->timestamps();
            $t->index(['unit_id','patient_id']);
        });
        Schema::create('clinic_cash_entries', function(Blueprint $t){
            $t->id();
            $t->uuid('token')->unique();
            $t->foreignId('unit_id')->constrained('units');
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('appointment_id')->nullable()->constrained('appointments');
            $t->date('business_day');
            $t->string('kind',16);
            $t->string('method',16)->nullable();
            $t->bigInteger('cents');
            $t->foreignId('reversal_of')->nullable()->unique()->constrained('clinic_cash_entries');
            $t->string('reason')->nullable();
            $t->timestamps();
            $t->index(['unit_id','business_day']);
        });
        foreach(self::RIGHTS as $slug=>$name){
            if(!DB::table('permissions')->where('slug',$slug)->exists())
                DB::table('permissions')->insert(compact('name','slug')+['created_at'=>now(),'updated_at'=>now()]);
        }
    }

    public function down(): void
    {
        $tables=['clinic_cash_entries','clinic_documents','clinic_bookings'];
        foreach($tables as $table)if(DB::table($table)->exists())
            throw new RuntimeException('Há registros clínicos ou de caixa. Reversão de banco cancelada.');
        foreach($tables as $table)Schema::drop($table);
        // As permissões podem ser anteriores à instalação ou ter vínculos. Preservar a matriz.
    }
};
