<?php

namespace App\Services;

use App\Models\Permission;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

final class HelpVideoPublisher
{
    /** Local trusted publisher; validates all metadata, file identity and content hash. */
    public function publish(string $manifest): array
    {
        if (!is_file($manifest) || is_link($manifest) || filesize($manifest)>4*1024*1024) throw new RuntimeException('Manifesto inválido.');
        $root = realpath(dirname($manifest));
        $items = json_decode(file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($items) || !array_is_list($items) || !$items || count($items)>100) throw new RuntimeException('Lista de aulas inválida.');
        $known = array_fill_keys(Permission::query()->pluck('slug')->all(),true);
        $slugs=[];$jobs=[];$total=0;
        foreach ($items as $item) {
            if (!is_array($item) || ($item['approved']??null)!==true
                || !is_string($slug=$item['id']??null) || !preg_match('/\A[a-z0-9][a-z0-9-]{0,95}\z/D',$slug) || isset($slugs[$slug])
                || !is_string($file=$item['file']??null) || !in_array($file,[$slug.'.webm',$slug.'.mp4'],true)
                || !is_string($title=$item['title']??null) || trim($title)==='' || mb_strlen($title)>150
                || !is_string($desc=$item['description']??null) || mb_strlen($desc)>400
                || !is_string($cat=$item['category']??null) || trim($cat)==='' || mb_strlen($cat)>80
                || !in_array($scope=$item['scope']??null,['any','global','unit'],true)
                || !is_array($perms=$item['permissions']??null) || !array_is_list($perms) || !$perms || count($perms)>40
                || !is_int($duration=$item['duration_ms']??null) || $duration<1 || $duration>86400000
                || !is_string($hash=$item['sha256']??null) || !preg_match('/\A[a-f0-9]{64}\z/D',$hash)) {
                throw new RuntimeException('Aula inválida, duplicada ou não aprovada.');
            }
            foreach ($perms as $perm) if (!is_string($perm)||!isset($known[$perm])) throw new RuntimeException('Permissão inexistente.');
            $perms=array_values(array_unique($perms)); sort($perms);
            $path=$root.DIRECTORY_SEPARATOR.$file;
            if (is_link($path)||!is_file($path)||!is_readable($path)||realpath($path)!==$path) throw new RuntimeException('Arquivo não encontrado na pasta de publicação.');
            $size=filesize($path);
            if (!$size||$size>HelpCenter::MAX_BYTES||($total+=$size)>1073741824) throw new RuntimeException('Limite de armazenamento da publicação excedido.');
            $slugs[$slug]=true;
            $jobs[]=['path'=>$path,'data'=>[
                'slug'=>$slug,'title'=>$title,'description'=>$desc,'category'=>$cat,'scope'=>$scope,
                'permissions'=>json_encode($perms,JSON_THROW_ON_ERROR),'mime'=>str_ends_with($file,'.webm')?'video/webm':'video/mp4',
                'byte_length'=>$size,'duration_ms'=>$duration,'sha256'=>$hash,'chunk_count'=>(int)ceil($size/HelpCenter::CHUNK),
                'sort_order'=>is_int($item['order']??null)?$item['order']:1000,
            ]];
        }
        return DB::transaction(function () use ($jobs) {
            $result=[];
            foreach ($jobs as $job) {
                $data=$job['data'];
                $version=(int)DB::table('help_lessons')->where('slug',$data['slug'])->max('version')+1;
                $id=DB::table('help_lessons')->insertGetId($data+[
                    'version'=>$version,'approved'=>false,'published'=>false,'created_at'=>now(),'updated_at'=>now(),
                ]);
                $handle=fopen($job['path'],'rb');
                if (!$handle) throw new RuntimeException('Falha ao abrir vídeo.');
                $hash=hash_init('sha256');$count=0;$size=0;
                try {
                    $stmt=DB::connection()->getPdo()->prepare('INSERT INTO help_video_chunks (lesson_id,chunk_index,payload) VALUES (?,?,?)');
                    while (!feof($handle)) {
                        $chunk=fread($handle,HelpCenter::CHUNK);
                        if ($chunk===false) throw new RuntimeException('Falha de leitura.');
                        if ($chunk==='') {if(feof($handle)) break; throw new RuntimeException('Leitura incompleta.');}
                        if ($count===0 && ($data['mime']==='video/webm' ? substr($chunk,0,4)!=="\x1a\x45\xdf\xa3" : substr($chunk,4,4)!=='ftyp')) throw new RuntimeException('Cabeçalho inválido para o formato.');
                        $size+=strlen($chunk);
                        if ($size>$data['byte_length']) throw new RuntimeException('Arquivo cresceu durante a publicação.');
                        hash_update($hash,$chunk);
                        $stmt->bindValue(1,$id,PDO::PARAM_INT);
                        $stmt->bindValue(2,$count++,PDO::PARAM_INT);
                        $stmt->bindValue(3,$chunk,PDO::PARAM_LOB);
                        if (!$stmt->execute()) throw new RuntimeException('Falha ao armazenar bloco.');
                    }
                } finally {fclose($handle);}
                if ($size!==$data['byte_length']||$count!==$data['chunk_count']||!hash_equals($data['sha256'],hash_final($hash))) throw new RuntimeException('Hash ou comprimento do vídeo divergente.');
                DB::table('help_lessons')->where('slug',$data['slug'])->where('published',true)->update(['published'=>false,'updated_at'=>now()]);
                DB::table('help_lessons')->where('id',$id)->update(['approved'=>true,'published'=>true,'approved_at'=>now(),'updated_at'=>now()]);
                $result[]=$data['slug'].' v'.$version;
            }
            return $result;
        });
    }
}
