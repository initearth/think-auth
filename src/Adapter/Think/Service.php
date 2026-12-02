<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think;

use Closure;
use Initearth\ThinkAuth\Adapter\Cache\ThinkAuthCache;
use Initearth\ThinkAuth\Adapter\Jwt\JwtIdentityResolver;
use Initearth\ThinkAuth\Adapter\Think\Command\Config;
use Initearth\ThinkAuth\Adapter\Think\Command\Install;
use Initearth\ThinkAuth\Adapter\Think\Middleware\AuthCheck;
use Initearth\ThinkAuth\Adapter\Think\Middleware\JwtAuth;
use Initearth\ThinkAuth\Config\AuthConfig;
use Initearth\ThinkAuth\Config\MiddlewareConfig;
use Initearth\ThinkAuth\Contract\AuthCache;
use Initearth\ThinkAuth\Contract\IdentityResolver;
use Initearth\ThinkAuth\Contract\RuleSource;
use Initearth\ThinkAuth\Domain\Auth as AuthService;
use Initearth\ThinkAuth\Domain\AuthContext;
use Initearth\ThinkAuth\Domain\ConditionParser;
use Initearth\ThinkAuth\Repository\RuleRepository;
use Initearth\ThinkJwt\Adapter\Think\Middleware\Authenticate;
use Initearth\ThinkResponse\Response;
use think\App;
use think\Request;
use think\Service as BaseService;

/**
 * ThinkPHP 原生服务注册入口。
 */
class Service extends BaseService
{
    public function register(): void
    {
        /** @var array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|null> $default */
        $default = require dirname(__DIR__, 2) . '/config.php';
        $raw     = $this->app->config->get('auth', []);
        $config  = array_replace_recursive($default, is_array($raw) ? $raw : []);

        $this->app->config->set($config, 'auth');

        $this->app->instance(AuthConfig::class, new AuthConfig($config));

        /** @var array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null> $middleware */
        $middleware = is_array($config['middleware'] ?? null) ? $config['middleware'] : [];
        $middlewareConfig = new MiddlewareConfig($middleware);
        $this->app->instance(MiddlewareConfig::class, $middlewareConfig);

        $this->app->bind(
            AuthCache::class,
            static fn (App $app): AuthCache => new ThinkAuthCache($app->cache)
        );
        $this->app->bind(RuleSource::class, RuleRepository::class);

        $this->app->bind(IdentityResolver::class, static function (MiddlewareConfig $config): IdentityResolver {
            $class = $config->identity;

            return new $class($config->identityClaim, $config->identitySubjectFallback);
        });

        $this->app->bind(AuthContext::class, static fn (): AuthContext => new AuthContext());

        $this->app->bind(AuthService::class, static function (
            App $app,
            AuthConfig $config,
            RuleSource $source,
            AuthCache $cache,
            ConditionParser $parser
        ): AuthService {
            $request = $app->make('request');

            if (!$request instanceof Request) {
                throw new \LogicException('think\Request 未正确绑定到容器。');
            }

            return new AuthService($config, $source, $cache, $parser, $request);
        });

        $this->app->bind(AuthCheck::class, static function (
            App $app,
            MiddlewareConfig $config,
            IdentityResolver $identity,
            Response $response
        ): AuthCheck {
            $auth = $app->make(AuthService::class);

            if (!$auth instanceof AuthService) {
                throw new \LogicException('认证服务未能由容器解析。');
            }

            return new AuthCheck($auth, $config, $identity, $app, $response);
        });

        $this->app->bind(JwtAuth::class, static function (App $app, AuthCheck $check): JwtAuth {
            $jwt = $app->make(Authenticate::class);

            if (!$jwt instanceof Authenticate) {
                throw new \LogicException('JWT 认证中间件未能由容器解析。');
            }

            return new JwtAuth($jwt, $check);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                'auth:config'  => Config::class,
                'auth:install' => Install::class,
            ]);
        }

        try {
            $middleware = $this->app->middleware ?? null;

            if (is_object($middleware) && method_exists($middleware, 'alias')) {
                $middleware->alias([
                    'auth'     => AuthCheck::class,
                    'auth.jwt' => JwtAuth::class,
                ]);
            }
        } catch (\Throwable) {
            // 宿主未注册 middleware 服务时跳过别名。
        }
    }
}
