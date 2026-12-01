<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send all active FAQs to the Python AI Engine so the chatbot index is (re)built.
Artisan::command('chatbot:sync', function () {
    $r = \App\Http\Controllers\Admin\FaqController::pushIndex(app(\App\Services\AiService::class));
    ($r['ok'] ?? false)
        ? $this->info("Chatbot index built: {$r['count']} FAQs, engine {$r['engine']}.")
        : $this->error('AI Engine not reachable: ' . ($r['error'] ?? 'unknown error'));
})->purpose('Rebuild the FAQ chatbot index in the AI Engine');

// Show every configured AI Engine (main + fallbacks) and whether it answers.
Artisan::command('ai:status', function () {
    $rows = array_map(fn ($s) => [
        $s['url'], $s['ok'] ? 'online' : 'OFFLINE', $s['ms'] !== null ? $s['ms'] . ' ms' : '-',
        $s['model'] ?? '-', $s['trained'] ? 'yes' : 'no', $s['chatbot'] ?? '-',
    ], app(\App\Services\AiService::class)->statusAll());
    $this->table(['Engine', 'Status', 'Latency', 'Model', 'Trained', 'FAQs indexed'], $rows);
})->purpose('Check every configured AI Engine');

// Keep a free cloud host (Hugging Face Spaces, Render, ...) awake and the chatbot index loaded.
// Runs with the Laravel scheduler: `php artisan schedule:work` (dev) or a cron entry / Task Scheduler job.
Artisan::command('ai:ping', function () {
    $ai = app(\App\Services\AiService::class);
    $h = $ai->health();
    if (! ($h['ok'] ?? false)) {
        return $this->error($h['error'] ?? 'AI Engine offline');
    }
    if (($h['chatbot']['count'] ?? 0) === 0) {
        \App\Http\Controllers\Admin\FaqController::pushIndex($ai);   // engine restarted with an empty index
    }
    $this->info('AI Engine awake at ' . $h['url']);
})->purpose('Wake up the AI Engine and re-sync the chatbot if needed');

Schedule::command('ai:ping')->everyTenMinutes()->withoutOverlapping();
