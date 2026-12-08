<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('stores package resources according to their cluster assignment', function (): void {
    $resourceFiles = collect(File::allFiles(base_path('packages')))
        ->filter(fn (SplFileInfo $file): bool => Str::contains(
            $file->getPathname(),
            DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Filament'.DIRECTORY_SEPARATOR,
        ))
        ->filter(fn (SplFileInfo $file): bool => Str::endsWith($file->getFilename(), 'Resource.php'));

    expect($resourceFiles)->not->toBeEmpty();

    foreach ($resourceFiles as $resourceFile) {
        $path = $resourceFile->getPathname();
        $contents = File::get($path);
        $hasCluster = preg_match('/protected static [^;]+\\$cluster\\s*=/', $contents) === 1;
        $expectedDirectory = $hasCluster
            ? DIRECTORY_SEPARATOR.'Filament'.DIRECTORY_SEPARATOR.'Clusters'.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR
            : DIRECTORY_SEPARATOR.'Filament'.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR;

        expect($path)->toContain($expectedDirectory);
    }
});

it('documents the resource location invariant in the shared Filament rule', function (): void {
    expect(File::get(base_path('.ai/rules/filament.md')))
        ->toContain('src/Filament/Clusters/Resources/')
        ->toContain('src/Filament/Resources/');
});
