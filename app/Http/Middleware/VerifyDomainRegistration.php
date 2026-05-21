<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * VerifyDomainRegistration - 验证域名是否已登记
 *
 * 所有域名必须在 config/domains.php 中登记才能使用。
 * 禁止未登记直接部署。
 */
class VerifyDomainRegistration
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $domainConfig = config('domains', []);

        $isRegistered = $this->isDomainRegistered($host, $domainConfig);

        if (!$isRegistered) {
            Log::warning('Unregistered domain access attempt', [
                'host' => $host,
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'error' => 'Domain not registered',
                'message' => 'This domain is not registered in the system configuration.',
                'registered_domains' => $this->getRegisteredDomains($domainConfig),
            ], 403);
        }

        $request->attributes->set('domain_type', $this->getDomainType($host, $domainConfig));
        $request->attributes->set('domain_config', $this->getDomainConfig($host, $domainConfig));

        return $next($request);
    }

    protected function isDomainRegistered(string $host, array $config): bool
    {
        foreach ($config['core'] ?? [] as $coreDomain) {
            if ($coreDomain['domain'] === $host) {
                return true;
            }
        }

        foreach ($config['registered'] ?? [] as $registeredDomain) {
            if ($registeredDomain['domain'] === $host) {
                return true;
            }
        }

        return false;
    }

    protected function getDomainType(string $host, array $config): string
    {
        foreach ($config['core'] ?? [] as $key => $coreDomain) {
            if ($coreDomain['domain'] === $host) {
                return $coreDomain['type'] ?? 'unknown';
            }
        }

        foreach ($config['registered'] ?? [] as $key => $registeredDomain) {
            if ($registeredDomain['domain'] === $host) {
                return $registeredDomain['type'] ?? 'unknown';
            }
        }

        return 'unknown';
    }

    protected function getDomainConfig(string $host, array $config): ?array
    {
        foreach ($config['core'] ?? [] as $key => $coreDomain) {
            if ($coreDomain['domain'] === $host) {
                return array_merge($coreDomain, ['key' => $key]);
            }
        }

        foreach ($config['registered'] ?? [] as $key => $registeredDomain) {
            if ($registeredDomain['domain'] === $host) {
                return array_merge($registeredDomain, ['key' => $key]);
            }
        }

        return null;
    }

    protected function getRegisteredDomains(array $config): array
    {
        $domains = [];

        foreach ($config['core'] ?? [] as $key => $coreDomain) {
            $domains[] = [
                'domain' => $coreDomain['domain'],
                'type' => $coreDomain['type'],
                'purpose' => $coreDomain['purpose'],
                'fixed' => $coreDomain['fixed'] ?? false,
            ];
        }

        foreach ($config['registered'] ?? [] as $key => $registeredDomain) {
            $domains[] = [
                'domain' => $registeredDomain['domain'],
                'type' => $registeredDomain['type'],
                'purpose' => $registeredDomain['purpose'],
            ];
        }

        return $domains;
    }
}
