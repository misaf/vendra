<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\StorefrontOrderLocaleResolver;
use Closure;
use Illuminate\Http\Request;
use Misaf\VendraLocalization\Http\Middleware\SetLocale;
use Misaf\VendraLocalization\LocaleManager;
use Misaf\VendraOrderApi\ApiResource\OrderResource;
use Symfony\Component\HttpFoundation\Response;

final readonly class LocalizeOrderApi
{
    public function __construct(
        private SetLocale $setLocale,
        private LocaleManager $localeManager,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (($request->route()?->defaults['_api_resource_class'] ?? null) !== OrderResource::class) {
            return $next($request);
        }

        $previousLocale = app()->getLocale();

        try {
            return $this->setLocale->handle($request, $next, StorefrontOrderLocaleResolver::class);
        } finally {
            $this->localeManager->apply($previousLocale);
        }
    }
}
