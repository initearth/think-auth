<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Auth;
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use Initearth\ThinkAuth\auth\ConditionParser;
use Initearth\ThinkAuth\auth\RuleRepository;
use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\config\MiddlewareConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\contract\RuleSource;
use Initearth\ThinkAuth\enum\AuthType;
use Initearth\ThinkAuth\facade\Auth as AuthFacade;
use Initearth\ThinkAuth\model\Role;
use Initearth\ThinkAuth\model\RoleRule;
use Initearth\ThinkAuth\model\RoleUser;
use Initearth\ThinkAuth\model\Rule;
use Initearth\ThinkAuth\Tests\Support\IntegrationEnvironment;
use think\Request;
use think\Response;

beforeEach(function (): void {
    IntegrationEnvironment::$current = IntegrationEnvironment::create();
});

afterEach(function (): void {
    $environment                     = IntegrationEnvironment::$current;
    IntegrationEnvironment::$current = null;

    $environment?->close();
});

it('runs basic RBAC and conditional rules against sqlite fixtures', function (): void {
    $app = authIntegrationEnvironment()->app;

    $this->assertSame(1, $app->config->get('auth.auth_on'));

    $authConfig = $app->make(AuthConfig::class);
    $this->assertInstanceOf(AuthConfig::class, $authConfig);

    $mwConfig = $app->make(MiddlewareConfig::class);
    $this->assertInstanceOf(MiddlewareConfig::class, $mwConfig);

    expect($authConfig->type)->toBe(AuthType::Realtime)
        ->and($authConfig->userTable)->toBe('auth_user')
        ->and($mwConfig->ruleResolver)->toBeInstanceOf(Closure::class);

    $this->assertInstanceOf(RuleRepository::class, $app->make(RuleSource::class));
    $this->assertInstanceOf(AuthCache::class, $app->make(AuthCache::class));
    $this->assertInstanceOf(ResponseFactory::class, $app->make(ResponseFactory::class));
    $this->assertInstanceOf(ConditionParser::class, $app->make(ConditionParser::class));

    $auth = $app->make(Auth::class);
    $this->assertInstanceOf(Auth::class, $auth);

    expect($auth->check('user/index', 1))->toBeTrue()
        ->and($auth->check('grade1', 1))->toBeTrue()
        ->and($auth->check('disabled', 1))->toBeFalse()
        ->and($auth->check('anything', 99))->toBeTrue()
        ->and($auth->hasRole(1, '编辑'))->toBeTrue()
        ->and($auth->hasRole(1, '停用角色'))->toBeFalse()
        ->and($auth->roleIds(1))->toBe([1])
        ->and($auth->rules(1))->toContain('grade1');
});

it('writes, reads and clears cached rule lists', function (): void {
    $app   = authIntegrationEnvironment()->app;
    $cache = $app->make(AuthCache::class);
    $this->assertInstanceOf(AuthCache::class, $cache);

    $cache->putRuleList('integration:list', ['user/index'], 60);

    expect($cache->ruleList('integration:list'))->toBe(['user/index'])
        ->and($cache->hasRuleList('integration:list'))->toBeTrue();

    $cache->forget('integration:list');

    expect($cache->ruleList('integration:list'))->toBeNull()
        ->and($cache->hasRuleList('integration:list'))->toBeFalse();

    $cachedConfig = new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'cached']);
    $cachedAuth   = $app->make(Auth::class, ['config' => $cachedConfig], true);
    $this->assertInstanceOf(Auth::class, $cachedAuth);

    $cachedAuth->rules(1, AuthType::Cached);

    expect($cache->ruleList('cached_auth_list_1:2'))->not->toBeNull();

    $cachedAuth->clearCache(1, AuthType::Cached);

    expect($cache->ruleList('cached_auth_list_1:2'))->toBeNull();
});

it('resolves auth through the facade', function (): void {
    authIntegrationEnvironment();

    $facadeResolved = AuthFacade::instance();
    $this->assertInstanceOf(Auth::class, $facadeResolved);

    expect(AuthFacade::check('user/index', 1))->toBeTrue()
        ->and(AuthFacade::hasRole(1, '编辑'))->toBeTrue();
});

it('allows and denies requests through the middleware', function (): void {
    $app = authIntegrationEnvironment()->app;

    $middleware = $app->make(AuthCheck::class);
    $this->assertInstanceOf(AuthCheck::class, $middleware);

    $request = $app->make('request');
    $this->assertInstanceOf(Request::class, $request);

    $next = static fn (Request $current): Response => Response::create('ok', 'html', 200);

    expect($middleware->handle($request, $next)->getCode())->toBe(200);

    $denyMiddleware = $app->make(AuthCheck::class, [
        'config' => new MiddlewareConfig([
            'rule'    => static fn (): string => 'missing/rule',
            'user_id' => static fn (): int => 1,
        ]),
    ], true);
    $this->assertInstanceOf(AuthCheck::class, $denyMiddleware);

    expect($denyMiddleware->handle($request, $next)->getCode())->toBe(403);

    $app->cache->set('integration_uid', 1);

    $allowMiddleware = $app->make(AuthCheck::class, [
        'config' => new MiddlewareConfig([
            'allow'   => ['user/index'],
            'rule'    => static fn (): string => 'user/index',
            'user_id' => static fn (): int => 0,
        ]),
    ], true);
    $this->assertInstanceOf(AuthCheck::class, $allowMiddleware);

    expect($allowMiddleware->handle($request, $next)->getCode())->toBe(200);

    $cachedUidMiddleware = $app->make(AuthCheck::class, [
        'config' => new MiddlewareConfig([
            'rule'    => static fn (): string => 'user/index',
            'user_id' => 'integration_uid',
        ]),
    ], true);
    $this->assertInstanceOf(AuthCheck::class, $cachedUidMiddleware);

    expect($cachedUidMiddleware->handle($request, $next)->getCode())->toBe(200);

    $deniedAppMiddleware = $app->make(AuthCheck::class, [
        'config' => new MiddlewareConfig([
            'apps'        => ['other'],
            'fail_closed' => true,
        ]),
    ], true);
    $this->assertInstanceOf(AuthCheck::class, $deniedAppMiddleware);

    expect($deniedAppMiddleware->handle($request, $next)->getCode())->toBe(403);
});

it('removes role assignments and user data with cache cleanup', function (): void {
    $environment = authIntegrationEnvironment();
    $app         = $environment->app;
    $pdo         = $environment->pdo;

    Role::destroy(2);

    $config = $app->make(AuthConfig::class);
    $this->assertInstanceOf(AuthConfig::class, $config);

    $statement = $pdo->query('SELECT COUNT(*) FROM test_' . $config->roleRuleTable . ' WHERE role_id = 2');
    $this->assertInstanceOf(\PDOStatement::class, $statement);

    $remainingRules = (int) $statement->fetchColumn();
    $statement->closeCursor();

    $auth = $app->make(Auth::class);
    $this->assertInstanceOf(Auth::class, $auth);

    expect($remainingRules)->toBe(0)
        ->and($auth->deleteUserData(1))->toBe(1)
        ->and($auth->check('user/index', 1))->toBeFalse();
});

it('uses configured RBAC table names for queries, relations and model events', function (): void {
    IntegrationEnvironment::$current?->close();

    IntegrationEnvironment::$current = IntegrationEnvironment::create([
        'user'      => 'admin_user',
        'role'      => 'admin_role',
        'rule'      => 'admin_rule',
        'role_user' => 'admin_role_user',
        'role_rule' => 'admin_role_rule',
    ]);

    $environment = authIntegrationEnvironment();
    $app         = $environment->app;
    $config      = $app->make(AuthConfig::class);

    $this->assertInstanceOf(AuthConfig::class, $config);

    expect($config->roleTable)->toBe('admin_role')
        ->and($config->ruleTable)->toBe('admin_rule')
        ->and($config->roleUserTable)->toBe('admin_role_user')
        ->and($config->roleRuleTable)->toBe('admin_role_rule')
        ->and((new Role())->getTable())->toBe('test_admin_role')
        ->and((new Rule())->getTable())->toBe('test_admin_rule')
        ->and((new RoleUser())->getTable())->toBe('test_admin_role_user')
        ->and((new RoleRule())->getTable())->toBe('test_admin_role_rule');

    $auth = $app->make(Auth::class);
    $this->assertInstanceOf(Auth::class, $auth);

    expect($auth->check('user/index', 1))->toBeTrue()
        ->and($auth->roleIds(1))->toBe([1])
        ->and($auth->hasRole(1, '编辑'))->toBeTrue();

    Role::destroy(2);

    $statement = $environment->pdo->query('SELECT COUNT(*) FROM test_admin_role_rule WHERE role_id = 2');
    $this->assertInstanceOf(\PDOStatement::class, $statement);

    expect((int) $statement->fetchColumn())->toBe(0);
});
