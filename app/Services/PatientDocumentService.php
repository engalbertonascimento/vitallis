<?php
namespace App\Services;

use App\Models\{Patient,User};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;

class PatientDocumentService
{
    public const FORMATS = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'];
    public const LIMIT = 10485760;

    public function __construct(private PatientDocumentAccess $access) {}

    private function documents(Patient $patient, object $work)
    {
        return DB::table('patient_documents')->where('patient_id', $patient->id)
            ->where('network_id', $work->network_id)->where('unit_id', $work->unit_id)
            ->whereNull('inactivated_at');
    }

    public function history(Patient $patient, User $actor)
    {
        $work = $this->access->context($patient, $actor);
        $types = array_filter(PatientDocumentAccess::TYPES,
            fn($type) => $this->access->allows($actor, $type, 'view'));
        abort_unless($types, 403);
        return $this->documents($patient, $work)->whereIn('classification', array_values($types))
            ->orderByDesc('id')->simplePaginate(25, [
                'id','title','category','classification','document_date','created_at','mime_type','file_size'
            ]);
    }

    protected function disk()
    {
        $root = config('filesystems.disks.local.root');
        abort_unless(config('filesystems.disks.local.driver') === 'local' && is_string($root)
            && realpath($root) !== false && realpath($root) === realpath(storage_path('app/private'))
            && !is_link($root), 503);
        return Storage::disk('local');
    }

    private function event(int $id, object $work, string $action): void
    {
        DB::table('patient_document_events')->insert([
            'patient_document_id'=>$id, 'actor_user_id'=>$work->user_id,
            'actor_role_id'=>$work->role_id, 'network_id'=>$work->network_id,
            'unit_id'=>$work->unit_id, 'action'=>$action, 'created_at'=>now()
        ]);
    }

    private function validateFile(UploadedFile $file): array
    {
        $reject = static function () {
            throw ValidationException::withMessages(['file'=>'Use um PDF, JPG ou PNG válido de até 10 MB.']);
        };
        if (!$file->isValid() || !$file->getSize() || $file->getSize() > self::LIMIT) $reject();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'jpeg') $ext = 'jpg';
        if (!isset(self::FORMATS[$mime]) || self::FORMATS[$mime] !== $ext) $reject();
        $bytes = file_get_contents($file->getPathname());
        if ($bytes === false || strlen($bytes) !== $file->getSize()) $reject();
        if ($ext === 'pdf') {
            if (!str_starts_with($bytes, '%PDF-') || !str_ends_with(rtrim($bytes), '%%EOF')) $reject();
        } else {
            $size = @getimagesizefromstring($bytes);
            if (!$size || $size['mime'] !== $mime || $size[0]*$size[1] > 40000000) $reject();
        }
        return [$bytes, $mime, $ext];
    }

    public function attach(Patient $patient, User $actor, array $data, UploadedFile $file): void
    {
        $work = $this->access->context($patient, $actor);
        abort_unless($this->access->allows($actor, $data['classification'], 'create'), 403);
        [$bytes, $mime, $ext] = $this->validateFile($file);
        $disk = $this->disk();
        $path = "patient-documents/{$work->network_id}/{$work->unit_id}/{$patient->id}/"
            .bin2hex(random_bytes(24)).'.'.$ext;
        $name = preg_replace('/[[:cntrl:]]/u', '', basename(str_replace(chr(92), '/', $file->getClientOriginalName())));
        try {
            if (!$disk->put($path, $bytes, ['visibility'=>'private'])) throw new \RuntimeException('Falha ao salvar anexo.');
            DB::transaction(function () use ($patient,$work,$data,$bytes,$path,$name,$mime) {
                $id = DB::table('patient_documents')->insertGetId([
                    'patient_id'=>$patient->id, 'network_id'=>$work->network_id, 'unit_id'=>$work->unit_id,
                    'uploaded_by_user_id'=>$work->user_id, 'classification'=>$data['classification'],
                    'category'=>$data['category'], 'title'=>$data['title'], 'document_date'=>$data['document_date'] ?? null,
                    'description'=>$data['description'] ?? null, 'original_filename'=>mb_substr($name ?: 'anexo',0,255),
                    'storage_disk'=>'local', 'file_path'=>$path, 'mime_type'=>$mime, 'file_size'=>strlen($bytes),
                    'checksum_sha256'=>hash('sha256',$bytes), 'created_at'=>now(), 'updated_at'=>now()
                ]);
                $this->event($id, $work, 'uploaded');
            });
        } catch (\Throwable $e) {
            if (!$disk->delete($path)) logger()->error('Falha ao limpar arquivo de anexo sem registro.');
            throw $e;
        }
    }

    public function preview(Patient $patient, User $actor, int $id)
    {
        $work = $this->access->context($patient, $actor);
        $doc = $this->documents($patient,$work)->where('id',$id)->first();
        abort_unless($doc && $this->access->allows($actor, $doc->classification, 'view'), 404);
        $ext = self::FORMATS[$doc->mime_type] ?? null;
        $prefix = "patient-documents/{$work->network_id}/{$work->unit_id}/{$patient->id}/";
        abort_unless($ext && $doc->storage_disk === 'local'
            && preg_match('~^'.preg_quote($prefix,'~').'[a-f0-9]{48}[.]'.$ext.'$~D', $doc->file_path)
            && $doc->file_size > 0 && $doc->file_size <= self::LIMIT, 404);
        $disk = $this->disk();
        abort_unless($disk->exists($doc->file_path) && $disk->size($doc->file_path) === (int)$doc->file_size, 404);
        $bytes = $disk->get($doc->file_path);
        abort_unless(is_string($bytes) && hash_equals($doc->checksum_sha256,hash('sha256',$bytes)), 409);
        $this->event($id, $work, 'viewed');
        return response($bytes,200,[
            'Content-Type'=>$doc->mime_type, 'Content-Disposition'=>'inline; filename="documento.'.$ext.'"',
            'Cache-Control'=>'no-store, private', 'X-Content-Type-Options'=>'nosniff',
            'X-Frame-Options'=>'SAMEORIGIN', 'Referrer-Policy'=>'no-referrer',
            'Content-Security-Policy'=>"frame-ancestors 'self'; base-uri 'none'; form-action 'none'"
        ]);
    }
}
