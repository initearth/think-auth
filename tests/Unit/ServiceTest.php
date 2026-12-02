<?php

declare(strict_types=1);

use Initearth\auth\cache\ThinkAuthCache;
use Initearth\auth\config\AuthConfig;
use Initearth\auth\config\MiddlewareConfig;
use Initearth\auth\contract\AuthCache;
use Initearth\auth\contract\ResponseFactory;
use Initearth\auth\contract\RuleSource;
use Initearth\auth\middleware\AuthCheck;
use Initearth\auth\response\ThinkResponseFactory;
use Initearth\auth\Service;
use Initearth\auth\service\Auth as AuthService;
use Initearth\auth\service\AuthContext;
use Initearth\auth\service\RuleRepository;
use think\App;
use think\Cache;
use think\Config;

it('binds typed configuration and request scoped factories into the container', function (): void {
    $app    = $this->createMock(App::class);
    $config = $this->createMock(Config::class);
    $cache  = $this->createMock(Cache::class);

    $config->method('get')
        ->with('auth', [])
        ->willReturn([
            'auth_on'           => 0,
            'auth_cache_prefix' => 'tenant_',
            'middleware'        => ['apps' => ['Admin'], 'allow' => ['user/*']],
        ]);

    $capturedSet = null;
    $config->expects($this->once())
        ->method('set')
        ->willReturnCallback(function (array $value, ?string $name = null) use (&$capturedSet): array {
            $capturedSet = [$value, $name];

            return $value;
        });

    $app->method('__get')->willReturnCallback(
        static fn (string $name) => match ($name) {
            'config' => $config,
            'cache'  => $cache,
            default  => null,
        }
    );

    $instances = [];
    $bindings  = [];

    $app->method('instance')->willReturnCallback(
        function (string $abstract, $instance) use (&$instances, $app) {
            $instances[$abstract] = $instance;

            return $app;
        }
    );
    $app->method('bind')->willReturnCallback(
        function (string $abstract, $concrete = null) use (&$bindings, $app) {
            $bindings[$abstract] = $concrete;

            return $app;
        }
    );

    (new Service($app))->register();

    expect($instances[AuthConfig::class]->enabled)->toBeFalse()
        ->and($instances[AuthConfig::class]->cachePrefix)->toBe('tenant')
        ->and($instances[MiddlewareConfig::class]->apps)->toBe(['admin'])
        ->and($capturedSet[1])->toBe('auth')
        ->and($capturedSet[0]['middleware']['allow'])->toBe(['user/*'])
        ->and($bindings[AuthCache::class])->toBeInstanceOf(Closure::class)
        ->and($bindings[RuleSource::class])->toBe(RuleRepository::class)
        ->and($bindings[ResponseFactory::class])->toBe(ThinkResponseFactory::class)
        ->and($bindings[AuthService::class])->toBeInstanceOf(Closure::class)
        ->and($bindings[AuthCheck::class])->toBeInstanceOf(Closure::class);

    $context1 = ($bindings[AuthContext::class])();
    $context2 = ($bindings[AuthContext::class])();

    expect($context1)->toBeInstanceOf(AuthContext::class)
        ->and($context2)->toBeInstanceOf(AuthContext::class)
        ->and($context1)->not->toBe($context2)
        ->and($bindings[AuthCache::class]($app))->toBeInstanceOf(ThinkAuthCache::class);
});
