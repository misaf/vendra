<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

it('defines the Vendra transitive API policy in the shared package rule', function (): void {
    $policyStatements = [
        'Treat a Vendra dependency intentionally exposed through the public API of a directly required Vendra platform package as part of the supported public contract of that package.',
        'Do not add a redundant direct Composer requirement solely because source code imports a type from that exposed dependency.',
        'Apply this only to Vendra platform packages listed under `require`; never extend it to `require-dev`, `suggest`, incidental implementation dependencies, or third-party packages. Removing or replacing an exposed dependency is a breaking change; keep `self.version` alignment across the Vendra package graph.',
    ];

    $rule = File::get(base_path('.ai/rules/packages.md'));

    foreach ($policyStatements as $policyStatement) {
        expect(mb_substr_count($rule, $policyStatement))->toBe(1);
    }
});
