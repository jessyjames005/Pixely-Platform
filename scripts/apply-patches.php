<?php

declare(strict_types=1);

$files = [
    __DIR__ . '/../vendor/laravel-json-api/laravel/src/Http/Requests/ResourceQuery.php',
    __DIR__ . '/../vendor/laravel-json-api/laravel/src/Http/Requests/ResourceRequest.php',
];

foreach ($files as $file) {
    if (!file_exists($file)) {
        continue;
    }

    $content = file_get_contents($file);

    // Patch model() in ResourceQuery / ResourceRequest
    $content = str_replace(
        'public function model(): ?object',
        'public function model($key = null, $modelClass = null, ?\Closure $callback = null): ?object' . "\n" . '    {' . "\n" . '        if ($key !== null || $modelClass !== null || $callback !== null) {' . "\n" . '            return parent::model($key, $modelClass, $callback);' . "\n" . '        }',
        $content
    );

    // Patch modelOrFail() in ResourceRequest
    $content = str_replace(
        'public function modelOrFail(): object',
        'public function modelOrFail($key = null, $modelClass = null, ?\Closure $callback = null): object' . "\n" . '    {' . "\n" . '        if ($key !== null || $modelClass !== null || $callback !== null) {' . "\n" . '            return parent::modelOrFail($key, $modelClass, $callback);' . "\n" . '        }',
        $content
    );

    // Patch protected function modelOrFail() in ResourceQuery
    $content = str_replace(
        'protected function modelOrFail(): object',
        'protected function modelOrFail($key = null, $modelClass = null, ?\Closure $callback = null): object' . "\n" . '    {' . "\n" . '        if ($key !== null || $modelClass !== null || $callback !== null) {' . "\n" . '            return parent::modelOrFail($key, $modelClass, $callback);' . "\n" . '        }',
        $content
    );

    file_put_contents($file, $content);
}

echo "Laravel JSON-API FormRequest compatibility patches applied successfully via apply-patches.php.\n";
