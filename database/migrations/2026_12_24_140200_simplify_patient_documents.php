<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  $slugs=[]; foreach(['administrative','clinical'] as $g) foreach(['scan','download','print','inactivate'] as $a) $slugs[]="patient_documents.$g.$a";
  $ids=DB::table('permissions')->whereIn('slug',$slugs)->pluck('id');
  foreach(['permission_role','user_permission_overrides','unit_permission_overrides'] as $t) if(DB::table($t)->whereIn('permission_id',$ids)->exists()) throw new RuntimeException('Permissoes vinculadas.');
  if(DB::table('patient_documents')->exists() || DB::table('patient_document_events')->exists()) throw new RuntimeException('Documentos existentes.');
  Schema::table('patient_documents',fn(Blueprint $t)=>$t->dropColumn('source'));
  DB::table('permissions')->whereIn('slug',$slugs)->delete();
 }
 public function down(): void { throw new RuntimeException('Restauracao mediante backup.'); }
};