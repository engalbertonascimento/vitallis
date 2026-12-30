<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class HelpCenter
{
    public const CHUNK = 1048576;
    public const MAX_BYTES = 536870912;

    public function visible(User $user): Collection
    {
        $work = WorkContext::current($user);
        if (!$user->active || !$work) return collect();

        $known = array_fill_keys(Permission::query()->pluck('slug')->all(), true);
        $effective = [];
        $lessons = [];
        $items = DB::table('help_lessons')->where('approved', true)->where('published', true)
            ->whereNotNull('approved_at')->orderBy('sort_order')->orderBy('title')->orderBy('slug')->get();

        // Se houve adulteração e mais de uma versão está publicada, ocultar todas.
        $counts = $items->countBy('slug');
        foreach ($items as $item) {
            $permissions = json_decode($item->permissions, true);
            if ($counts[$item->slug] !== 1 || !preg_match('/\A[a-z0-9][a-z0-9-]{0,95}\z/D', $item->slug)
                || !in_array($item->scope, ['any','global','unit'], true)
                || !in_array($item->mime, ['video/webm','video/mp4'], true)
                || !is_array($permissions) || !array_is_list($permissions) || !$permissions || count($permissions)>40
                || $item->version < 1 || $item->byte_length < 1 || $item->byte_length > self::MAX_BYTES
                || (int)$item->chunk_count !== (int)ceil($item->byte_length/self::CHUNK)) continue;

            $global = $work->slug === 'vitallis-admin' && !$work->network_id && !$work->unit_id;
            if (($item->scope === 'global' && !$global) || ($item->scope === 'unit' && !$work->unit_id)) continue;
            foreach ($permissions as $permission) {
                if (!is_string($permission) || !isset($known[$permission])) continue 2;
                $effective[$permission] ??= $user->hasPermission($permission);
                if (!$effective[$permission]) continue 2;
            }
            $lessons[] = [
                'id'=>$item->slug,'row_id'=>(int)$item->id,'version'=>(int)$item->version,
                'title'=>$item->title,'description'=>$item->description,'category'=>$item->category,
                'mime'=>$item->mime,'size'=>(int)$item->byte_length,'chunk_count'=>(int)$item->chunk_count,
            ];
        }
        return collect($lessons);
    }

    public function complete(array $entry): bool
    {
        // Verifica metadados de todos os blocos sem carregar o conteúdo.
        $stats = DB::table('help_video_chunks')->where('lesson_id',$entry['row_id'])
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(length(payload)),0) AS bytes, MIN(chunk_index) AS first_index, MAX(chunk_index) AS last_index')
            ->first();
        if ((int)$stats->n !== $entry['chunk_count'] || (int)$stats->bytes !== $entry['size']
            || (int)$stats->first_index !== 0 || (int)$stats->last_index !== $entry['chunk_count']-1) return false;
        $lastSize = $entry['size'] - ($entry['chunk_count']-1)*self::CHUNK;
        return !DB::table('help_video_chunks')->where('lesson_id',$entry['row_id'])
            ->whereRaw('((chunk_index < ? AND length(payload) <> ?) OR (chunk_index = ? AND length(payload) <> ?))',
                [$entry['chunk_count']-1,self::CHUNK,$entry['chunk_count']-1,$lastSize])->exists();
    }

    public function stream(array $entry, int $start, int $end): void
    {
        $first = intdiv($start,self::CHUNK);
        $last = intdiv($end,self::CHUNK);
        for ($index=$first; $index<=$last; $index++) {
            if (connection_aborted()) return;
            $data = DB::table('help_video_chunks')->where('lesson_id',$entry['row_id'])
                ->where('chunk_index',$index)->value('payload');
            if (is_resource($data)) $data = stream_get_contents($data);
            $offset = $index*self::CHUNK;
            $from = max(0,$start-$offset);
            $length = min(self::CHUNK,$end-$offset+1)-$from;
            if (!is_string($data) || strlen($data)<$from+$length) throw new \RuntimeException('Bloco de vídeo indisponível.');
            echo substr($data,$from,$length);
            unset($data);
            flush();
        }
    }
}
