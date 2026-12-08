<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth;

use Closure;
use Initearth\ThinkAuth\adapter\think\Cache;
use Initearth\ThinkAuth\command\Config;
use Initearth\ThinkAuth\command\Install;
use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\config\MiddlewareConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\contract\RuleSource;
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use Initearth\ThinkAuth\adapter\think\Response;
use Initearth\ThinkAuth\Auth as AuthService;
use Initearth\ThinkAuth\auth\ConditionParser;
use Initearth\ThinkAuth\auth\RuleRepository;
use Initearth\ThinkAuth\model\Role;
use Initearth\ThinkAuth\model\RoleRule;
use Initearth\ThinkAuth\model\RoleUser;
use Initearth\ThinkAuth\model\Rule;
use Initearth\ThinkAuth\model\User;
use think\App;
use think\Model;
use think\Request;
use think\Service as BaseService;

/**
 * ThinkPHP 8.1 原生服务注册入口。
 *
 * 只声明容器绑定与命令，不持有任何请求级状态。
 */
class Service extends BaseService
{
    public function register(): void
    {
        /** @var array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|null> $default */
        $default = require __DIR__ . '/config.php';
        $raw     = $this->app->config->get('auth', []);
        $config  = array_replace_recursive($default, is_array($raw) ? $raw : []);

        $this->app->config->set($config, 'auth');

        // 配置对象：由数组一次性收敛为带类型的不可变状态
        $authConfig = new AuthConfig($config);
        $this->app->instance(AuthConfig::class, $authConfig);

        // 模型表名统一由配置注入：静态查询、关联预加载与删除事件都会
        // 使用同一套 RBAC 表，避免多处硬编码 auth_* 表名。
        Model::maker(static function (Model $model) use ($authConfig): void {
            $table = match (true) {
                $model instanceof User     => $authConfig->userTable,
                $model instanceof Role     => $authConfig->roleTable,
                $model instanceof Rule     => $authConfig->ruleTable,
                $model instanceof RoleUser => $authConfig->roleUserTable,
                $model instanceof RoleRule => $authConfig->roleRuleTable,
                default                    => null,
            };

            if ($table !== null) {
                $model->setOption('name', $table);
            }
        });

        /** @var array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null> $middleware */
        $middleware = is_array($config['middleware'] ?? null) ? $config['middleware'] : [];
        $this->app->instance(MiddlewareConfig::class, new MiddlewareConfig($middleware));

        // 接口 → 实现：宿主可覆盖任意绑定以替换缓存、数据源或响应策略
        $this->app->bind(
            AuthCache::class,
            static fn (App $app): AuthCache => new Cache($app->cache)
        );
        $this->app->bind(RuleSource::class, RuleRepository::class);
        $this->app->bind(ResponseFactory::class, Response::class);

        // 显式声明核心服务的构造过程，门面与容器解析走同一条路径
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
            AuthCache $cache,
            ResponseFactory $responses
        ): AuthCheck {
            $auth = $app->make(AuthService::class);

            if (!$auth instanceof AuthService) {
                throw new \LogicException('认证服务未能由容器解析。');
            }

            return new AuthCheck($auth, $config, $cache, $app, $responses);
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
                $middleware->alias(['auth' => AuthCheck::class]);
            }
        } catch (\Throwable) {
            // 宿主未注册 middleware 服务时跳过别名，核心认证不受影响。
        }
    }
}
