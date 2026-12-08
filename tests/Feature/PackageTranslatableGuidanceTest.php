<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

it('defines translatable persistence in the shared model rule', function (): void {
    expect(File::get(base_path('.ai/rules/models.md')))
        ->toContain('Translatable Persistence')
        ->toContain('explicit domain choice')
        ->toContain('listed in a model\'s `$translatable` array')
        ->toContain('JSON database column')
        ->toContain('not listed in `$translatable`')
        ->toContain('scalar database type')
        ->toContain('must not use Spatie Translatable');
});
