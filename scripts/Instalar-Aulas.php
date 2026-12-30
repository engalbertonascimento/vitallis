<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

try {
    $expected = realpath($argv[1] ?? '');
    $actual = realpath(config('database.connections.sqlite.database') ?? '');
    $apply = ($argv[2] ?? '') === '--confirm-approved';

    if (!$expected || !is_file($expected) || $expected !== $actual
        || config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.url')
        || !$app->environment('local')) {
        throw new RuntimeException('Banco ou ambiente incorreto.');
    }

    $modules = [
        '01-Redes' => 7,
        '02-Unidades' => 7,
        '03-Especialidades' => 7,
        '04-Locais' => 8,
        '05-Funcoes-e-Permissoes' => 13,
        '06-Usuarios' => 11,
    ];

    $pending = [];
    $seen = [];
    $installed = 0;
    $known = DB::table('permissions')->pluck('slug')->all();

    foreach ($modules as $module => $expectedCount) {
        $dir = __DIR__.'/../training/'.$module;
        $catalog = $dir.'/catalog.json';

        $items = json_decode(
            file_get_contents($catalog),
            true,
            32,
            JSON_THROW_ON_ERROR
        );

        if (!array_is_list($items) || count($items) !== $expectedCount) {
            throw new RuntimeException('Catalogo invalido: '.$module);
        }

        foreach ($items as $item) {
            $id = $item['id'];

            if (($item['approved'] ?? false) !== true
                || !preg_match('/\A[a-z0-9][a-z0-9-]{0,95}\z/D', $id)
                || !in_array($item['file'], [$id.'.mp4', $id.'.webm'], true)
                || isset($seen[$id])
                || !$item['permissions']
                || array_diff($item['permissions'], $known)) {
                throw new RuntimeException('Aula invalida: '.$id);
            }

            $seen[$id] = true;
            $source = $dir.'/'.$item['file'];

            if (!is_file($source) || is_link($source)
                || !hash_equals($item['sha256'], hash_file('sha256', $source))) {
                throw new RuntimeException('Hash divergente: '.$id);
            }

            $history = DB::table('help_lessons')
                ->where('slug', $id)->get();

            if ($history->isNotEmpty()) {
                $published = $history->where('published', 1)->values();

                if ($published->count() !== 1) {
                    throw new RuntimeException('Historico conflitante: '.$id);
                }

                $row = $published->first();

                $oldPerms = json_decode($row->permissions, true);
                $newPerms = array_values(array_unique($item['permissions']));

                sort($oldPerms);
                sort($newPerms);

                if (!$row->approved || !$row->approved_at
                    || $row->sha256 !== $item['sha256']
                    || $row->title !== $item['title']
                    || $row->description !== $item['description']
                    || $row->category !== $item['category']
                    || $row->scope !== $item['scope']
                    || (int)$row->duration_ms !== $item['duration_ms']
                    || (int)$row->sort_order !== ($item['order'] ?? 1000)
                    || $oldPerms !== $newPerms
                    || (int)$row->byte_length !== filesize($source)) {
                    throw new RuntimeException('Versao conflitante: '.$id);
                }

                $hash = hash_init('sha256');
                $index = 0;
                $bytes = 0;

                foreach (DB::table('help_video_chunks')
                    ->where('lesson_id', $row->id)
                    ->orderBy('chunk_index')->cursor() as $chunk) {

                    $payload = is_resource($chunk->payload)
                        ? stream_get_contents($chunk->payload)
                        : $chunk->payload;

                    if ((int)$chunk->chunk_index !== $index++) {
                        throw new RuntimeException('Blocos invalidos: '.$id);
                    }

                    $bytes += strlen($payload);
                    hash_update($hash, $payload);
                }

                if ($bytes !== filesize($source)
                    || $index !== (int)$row->chunk_count
                    || !hash_equals($item['sha256'], hash_final($hash))) {
                    throw new RuntimeException('Video instalado invalido: '.$id);
                }

                $installed++;
                echo "JA INSTALADO: $id\n";
                continue;
            }

            $pending[] = ['item' => $item, 'source' => $source];
            echo "VALIDADO: $id\n";
        }
    }

    if (count($seen) !== 53) {
        throw new RuntimeException('Quantidade incorreta de aulas.');
    }

    echo "\nJa instaladas: $installed\n";
    echo 'Pendentes: '.count($pending)."\n";

    if (!$apply || !$pending) {
        echo $apply ? "ACERVO JA INSTALADO\n" : "SIMULACAO APROVADA\n";
        exit(0);
    }

    $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR
        .'vitallis-aulas-'.bin2hex(random_bytes(12));

    if (!mkdir($tmp, 0700)) {
        throw new RuntimeException('Falha ao preparar publicacao.');
    }

    try {
        $manifest = [];

        foreach ($pending as $job) {
            $item = $job['item'];

            if (!copy($job['source'], $tmp.DIRECTORY_SEPARATOR.$item['file'])) {
                throw new RuntimeException('Falha ao copiar '.$item['id']);
            }

            $manifest[] = $item;
        }

        $path = $tmp.DIRECTORY_SEPARATOR.'catalog.json';

        if (file_put_contents($path, json_encode(
            $manifest,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        )) === false) {
            throw new RuntimeException('Falha ao criar catalogo.');
        }

        $code = $kernel->call('help:publish', [
            'manifest' => $path,
            '--expected-db' => $expected,
            '--confirm-approved' => true,
        ]);

        echo $kernel->output();

        if ($code !== 0) {
            throw new RuntimeException('Publicacao reprovada.');
        }

        echo "ACERVO INSTALADO COM SUCESSO\n";
    } finally {
        foreach (glob($tmp.DIRECTORY_SEPARATOR.'*') as $file) {
            unlink($file);
        }

        rmdir($tmp);
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}