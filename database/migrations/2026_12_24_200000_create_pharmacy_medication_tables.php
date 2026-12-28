<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('pharmacy_medications', function(Blueprint $t) {
            $t->id(); $t->foreignId('network_id')->constrained()->restrictOnDelete();
            $t->string('name',180);$t->string('name_key',180);
            $t->string('trade_name',180)->nullable();
            $t->string('code',60);$t->string('code_key',60);$t->string('external_code',80)->nullable();
            $t->string('presentation',180)->nullable();
            foreach(['category_id','class_id','form_id','measure_id'] as $field)
                $t->foreignId($field)->nullable()->constrained('catalog_reference_entries')->restrictOnDelete();
            $t->decimal('pack_quantity',15,6)->nullable();
            $t->json('configuration')->nullable();$t->json('prescribing')->nullable();
            $t->json('safety')->nullable();$t->json('fiscal')->nullable();
            $t->enum('status',['draft','submitted','active','inactive'])->default('draft');
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('validated_by')->nullable()->constrained('users')->restrictOnDelete();$t->timestamp('validated_at')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();$t->unique(['network_id','code_key'],'pmed_code_unique');$t->index(['network_id','status','name_key'],'pmed_list');
        });
        Schema::create('pharmacy_medication_references', function(Blueprint $t) {
            $t->id();$t->foreignId('medication_id')->constrained('pharmacy_medications')->restrictOnDelete();
            $t->foreignId('reference_id')->constrained('catalog_reference_entries')->restrictOnDelete();
            $t->enum('slot',['ingredient','manufacturer','route','frequency']);
            $t->foreignId('measure_id')->nullable()->constrained('catalog_reference_entries')->restrictOnDelete();
            $t->decimal('amount',15,6)->nullable();$t->string('registration',80)->nullable();$t->string('barcode',30)->nullable();
            $t->unique(['medication_id','slot','reference_id'],'pmed_reference_unique');
        });
        Schema::create('pharmacy_medication_associations',function(Blueprint $t){
            $t->id();$t->foreignId('medication_id')->constrained('pharmacy_medications')->restrictOnDelete();
            $t->foreignId('related_medication_id')->constrained('pharmacy_medications')->restrictOnDelete();
            $t->enum('kind',['accessory','related']);$t->decimal('quantity',15,6);
            $t->unique(['medication_id','related_medication_id'],'pmed_association_unique');
        });
        Schema::create('pharmacy_medication_unit_parameters',function(Blueprint $t){
            $t->id();$t->foreignId('medication_id')->constrained('pharmacy_medications')->restrictOnDelete();
            $t->foreignId('network_id')->constrained()->restrictOnDelete();$t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->json('approved')->nullable();$t->json('proposal')->nullable();$t->unsignedInteger('version')->default(1);
            $t->foreignId('updated_by')->constrained('users')->restrictOnDelete();$t->timestamps();
            $t->unique(['medication_id','unit_id'],'pmed_unit_unique');
        });
        Schema::create('pharmacy_medication_events',function(Blueprint $t){
            $t->id();$t->foreignId('medication_id')->constrained('pharmacy_medications')->restrictOnDelete();
            $t->foreignId('network_id')->constrained()->restrictOnDelete();$t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action',40);$t->string('section',30);$t->json('before')->nullable();$t->json('after');$t->timestamp('created_at');
            $t->index(['network_id','medication_id','id'],'pmed_events_scope');
        });
    }
    public function down(): void {
        foreach(['pharmacy_medication_events','pharmacy_medication_unit_parameters','pharmacy_medication_associations','pharmacy_medication_references','pharmacy_medications'] as $table)Schema::dropIfExists($table);
    }
};
