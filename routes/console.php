<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Publicação local: nunca expor esta operação por HTTP.
Artisan::command('help:publish {manifest} {--expected-db=} {--confirm-approved}', function () {
    $expected=$this->option('expected-db');
    $actual=config('database.connections.sqlite.database');
    if (!$this->option('confirm-approved') || !is_string($expected) || !is_string($actual)
        || config('database.default')!=='sqlite' || config('database.connections.sqlite.url')
        || !realpath($expected) || realpath($expected)!==realpath($actual)
        || !app()->environment('local')) {
        $this->error('Publicação bloqueada: confirme o banco SQLite local e a aprovação.');
        return 1;
    }
    try {
        foreach (app(\App\Services\HelpVideoPublisher::class)->publish($this->argument('manifest')) as $title) {
            $this->info('PUBLICADO: '.$title);
        }
        return 0;
    } catch (\Throwable $e) {
        $this->error('Publicação revertida: '.$e->getMessage());
        return 1;
    }
})->purpose('Publicar somente videoaulas aprovadas no banco SQLite local');
