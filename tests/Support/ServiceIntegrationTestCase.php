<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

abstract class ServiceIntegrationTestCase extends TestCase
{
    use DatabaseTruncation;

    /** @var list<string> Keep the default settings installed by migrations. */
    protected array $exceptTables = ['settings'];

    protected function beforeTruncatingDatabase(): void
    {
        self::assertSame('mysql', DB::connection()->getDriverName());
        self::assertSame('vendra_integration', DB::connection()->getDatabaseName());
        self::assertSame('redis', config('cache.default'));
        self::assertSame('redis', config('queue.default'));
    }

    /** @param list<string> $arguments */
    protected function phpProcess(array $arguments): Process
    {
        return new Process([PHP_BINARY, ...$arguments], base_path(), [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'API_PLATFORM_CACHE_STORE' => 'array',
            'LOG_CHANNEL' => 'stderr',
            'MAIL_MAILER' => 'array',
            'SESSION_DRIVER' => 'array',
        ], timeout: 25);
    }
}
