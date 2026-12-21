<?php

namespace App\Services;

use Dedoc\Scramble\Configuration\OperationTransformers;
use Dedoc\Scramble\Configuration\SecurityDocumentationContext;
use Dedoc\Scramble\Contracts\SecurityDocumentationStrategy;
use Dedoc\Scramble\GeneratorConfig;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * Mendokumentasikan skema keamanan API AngkasaBooth:
 * - bearerAuth  → Sanctum token (admin dashboard & booth)
 * - clientTokenAuth → share token client lewat header X-Client-Token
 */
class ApiSecurityStrategy implements SecurityDocumentationStrategy
{
    private const BEARER = 'bearerAuth';

    private const CLIENT = 'clientTokenAuth';

    public function configure(SecurityDocumentationContext $context): GeneratorConfig
    {
        $bearer = SecurityScheme::http('bearer', 'Sanctum')->as(self::BEARER);
        $client = SecurityScheme::apiKey('header', 'X-Client-Token')->as(self::CLIENT);

        return $context->config
            ->withDocumentTransformers(function (OpenApi $openApi) use ($bearer, $client) {
                $openApi->secure($bearer);
                $openApi->secure($client);
            })
            ->withOperationTransformers(function (OperationTransformers $transformers) {
                $transformers->prepend(function (Operation $operation, RouteInfo $routeInfo): void {
                    $middleware = $routeInfo->route->gatherMiddleware();

                    $operation->security = match (true) {
                        in_array('client.token', $middleware, true) => [new SecurityRequirement([self::CLIENT => []])],
                        $this->hasSanctumAuth($middleware) => [new SecurityRequirement([self::BEARER => []])],
                        default => [],
                    };
                });
            });
    }

    /**
     * @param  array<int, string>  $middleware
     */
    private function hasSanctumAuth(array $middleware): bool
    {
        return collect($middleware)->contains(
            fn (string $item) => $item === 'auth' || str_starts_with($item, 'auth:')
        );
    }
}
