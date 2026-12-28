<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('patient_movements', function(Blueprint $t){
  $t->id();
  foreach(['patient','network','unit','appointment'] as $key) $t->foreignId($key.'_id')->constrained()->restrictOnDelete();
  $t->foreignId('service_location_id')->nullable()->constrained()->restrictOnDelete();
  $t->foreignId('entered_by')->constrained('users')->restrictOnDelete();
  $t->foreignId('exited_by')->nullable()->constrained('users')->restrictOnDelete();
  $t->string('stage',30); $t->string('location_name')->nullable();
  $t->dateTime('entered_at'); $t->dateTime('exited_at')->nullable();
  $t->index(['patient_id','network_id','unit_id','entered_at']);
  $t->unique(['appointment_id','stage']);
 }); }
 public function down(): void { Schema::dropIfExists('patient_movements'); }
};
