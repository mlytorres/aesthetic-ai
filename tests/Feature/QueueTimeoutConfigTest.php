<?php

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

it('keeps every job timeout below the queue retry_after so jobs never run twice', function (string $connection) {
    $retryAfter = (int) config("queue.connections.{$connection}.retry_after");

    $files = Finder::create()->files()->in(app_path('Jobs'))->name('*.php');

    foreach ($files as $file) {
        $class = 'App\\Jobs\\'.Str::of($file->getRelativePathname())->replace(['/', '.php'], ['\\', ''])->toString();

        if (! class_exists($class)) {
            continue;
        }

        $defaults = (new ReflectionClass($class))->getDefaultProperties();
        $timeout = (int) ($defaults['timeout'] ?? 0);

        expect($timeout)->toBeLessThan($retryAfter, "{$class} timeout {$timeout}s must be below {$connection} retry_after {$retryAfter}s");
    }
})->with(['database', 'redis']);
