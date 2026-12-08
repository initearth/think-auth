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
use Initearth\ThinkAuth\Service;
use Initearth\ThinkEnums\service\EnumService;
use Initearth\ThinkResponse\Service as ThinkResponseService;
use think\App;
use think\Response;

it('runs RBAC end to end with the real ThinkPHP runtime', function (): void {
    $runtime  = sys_get_temp_dir() . '/think-auth-integration-' . bin2hex(random_bytes(6));
    $database = $runtime . '/rbac.sqlite';
    mkdir($runtime . '/cache', 0777, true);

    try {
        $app = new App(dirname(__DIR__, 2));

        $app->config->set([
            'default'     => 'sqlite',
            'connections' => [
                'sqlite' => [
                    'type'          => 'sqlite',
                    'database'      => $database,
                    'prefix'        => 'test_',
                    'debug'         => true,
                    'fields_strict' => false,
                ],
            ],
        ], 'database');

        $app->config->set([
            'default' => 'file',
            'stores'  => [
                'file' => [
                    'type'   => 'file',
                    'path'   => $runtime . '/cache' . DIRECTORY_SEPARATOR,
                    'prefix' => 'auth_test_',
                ],
            ],
        ], 'cache');

        $app->config->set([
            'default'  => 'file',
            'channels' => [
                'file' => [
                    'type' => 'file',
                    'path' => $runtime . '/log',
                ],
            ],
        ], 'log');

        $app->config->set([
            'auth_type'         => 1,
            'auth_user'         => 'member',
            'auth_super_admins' => [99],
            'middleware'        => [
                'apps'    => [],
                'rule'    => static fn (): string => 'user/index',
                'user_id' => static fn (): int => 1,
            ],
        ], 'auth');

        $pdo = new PDO('sqlite:' . $database);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE test_auth_rule (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, title TEXT, condition TEXT, status INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_role (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, status INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_role_user (user_id INTEGER, role_id INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_role_rule (role_id INTEGER, rule_id INTEGER)');
        $pdo->exec('CREATE TABLE test_member (id INTEGER PRIMARY KEY AUTOINCREMENT, score INTEGER)');
        $pdo->exec("INSERT INTO test_auth_rule VALUES (1, 'user/index', '用户列表', '', 1)");
        $pdo->exec("INSERT INTO test_auth_rule VALUES (2, 'grade1', '积分达标', '{score}>=100', 1)");
        $pdo->exec("INSERT INTO test_auth_rule VALUES (3, 'disabled', '已禁用', '', 0)");
        $pdo->exec("INSERT INTO test_auth_role VALUES (1, '编辑', 1)");
        $pdo->exec("INSERT INTO test_auth_role VALUES (2, '停用角色', 0)");
        $pdo->exec('INSERT INTO test_auth_role_user VALUES (1, 1), (1, 2)');
        $pdo->exec('INSERT INTO test_auth_role_rule VALUES (1, 1), (1, 2), (2, 1)');
        $pdo->exec('INSERT INTO test_member VALUES (1, 150)');

        (new EnumService($app))->register();
        (new ThinkResponseService($app))->register();
        (new Service($app))->register();
        $app->boot();

        $this->assertSame(1, $app->config->get('auth.auth_on'));

        /** @var AuthConfig $authConfig */
        $authConfig = $app->make(AuthConfig::class);
        $this->assertSame(AuthType::Realtime, $authConfig->type);
        $this->assertSame('member', $authConfig->userTable);

        /** @var MiddlewareConfig $mwConfig */
        $mwConfig = $app->make(MiddlewareConfig::class);
        $this->assertInstanceOf(Closure::class, $mwConfig->ruleResolver);
        $this->assertInstanceOf(RuleRepository::class, $app->make(RuleSource::class));
        $this->assertInstanceOf(AuthCache::class, $app->make(AuthCache::class));
        $this->assertInstanceOf(ResponseFactory::class, $app->make(ResponseFactory::class));
        $this->assertInstanceOf(ConditionParser::class, $app->make(ConditionParser::class));

        /** @var Auth $auth */
        $auth = $app->make(Auth::class);
        $this->assertInstanceOf(Auth::class, $auth);
        $this->assertTrue($auth->check('user/index', 1));
        $this->assertTrue($auth->check('grade1', 1));
        $this->assertFalse($auth->check('disabled', 1));
        $this->assertTrue($auth->check('anything', 99));
        $this->assertTrue($auth->hasRole(1, '编辑'));
        $this->assertFalse($auth->hasRole(1, '停用角色'));
        $this->assertSame([1], $auth->roleIds(1));
        $this->assertContains('grade1', $auth->rules(1));

        /** @var Auth $facadeResolved */
        $facadeResolved = AuthFacade::instance();
        $this->assertInstanceOf(Auth::class, $facadeResolved);
        $this->assertTrue(AuthFacade::check('user/index', 1));
        $this->assertTrue(AuthFacade::hasRole(1, '编辑'));

        /** @var AuthCache $cache */
        $cache = $app->make(AuthCache::class);
        $cache->putRuleList('integration:list', ['user/index'], 60);
        $this->assertSame(['user/index'], $cache->ruleList('integration:list'));
        $this->assertTrue($cache->hasRuleList('integration:list'));
        $cache->forget('integration:list');
        $this->assertNull($cache->ruleList('integration:list'));

        $cachedConfig = new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'cached']);
        /** @var Auth $cachedAuth */
        $cachedAuth = $app->make(Auth::class, ['config' => $cachedConfig], true);
        $cachedAuth->rules(1, AuthType::Cached);
        $this->assertNotNull($cache->ruleList('cached_auth_list_1:2'));
        $cachedAuth->clearCache(1, AuthType::Cached);
        $this->assertNull($cache->ruleList('cached_auth_list_1:2'));

        /** @var AuthCheck $middleware */
        $middleware = $app->make(AuthCheck::class);
        /** @var \think\Request $request */
        $request = $app->make('request');
        $next    = static fn (\think\Request $req): Response => Response::create('ok', 'html', 200);

        $passed = $middleware->handle($request, $next);
        $this->assertSame(200, $passed->getCode());

        /** @var AuthCheck $denyMiddleware */
        $denyMiddleware = $app->make(AuthCheck::class, [
            'config' => new MiddlewareConfig([
                'rule'    => static fn (): string => 'missing/rule',
                'user_id' => static fn (): int => 1,
            ]),
        ], true);
        $denied = $denyMiddleware->handle($request, $next);
        $this->assertInstanceOf(Response::class, $denied);
        $this->assertSame(403, $denied->getCode());

        /** @var AuthCache $cache */
        $cache = $app->make(AuthCache::class);
        $app->cache->set('integration_uid', 1);

        /** @var AuthCheck $allowMiddleware */
        $allowMiddleware = $app->make(AuthCheck::class, [
            'config' => new MiddlewareConfig([
                'allow'   => ['user/index'],
                'rule'    => static fn (): string => 'user/index',
                'user_id' => static fn (): int => 0,
            ]),
        ], true);
        $this->assertSame(200, $allowMiddleware->handle($request, $next)->getCode());

        /** @var AuthCheck $cachedUidMiddleware */
        $cachedUidMiddleware = $app->make(AuthCheck::class, [
            'config' => new MiddlewareConfig([
                'rule'    => static fn (): string => 'user/index',
                'user_id' => 'integration_uid',
            ]),
        ], true);
        $this->assertSame(200, $cachedUidMiddleware->handle($request, $next)->getCode());

        /** @var AuthCheck $deniedAppMiddleware */
        $deniedAppMiddleware = $app->make(AuthCheck::class, [
            'config' => new MiddlewareConfig([
                'apps'        => ['other'],
                'fail_closed' => true,
            ]),
        ], true);
        $this->assertSame(403, $deniedAppMiddleware->handle($request, $next)->getCode());

        Role::destroy(2);
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM test_auth_role_rule WHERE role_id = 2')->fetchColumn());
        $this->assertSame(1, $auth->deleteUserData(1));
        $this->assertFalse($auth->check('user/index', 1));

        try {
            $app->db->close();
        } catch (\Throwable) {
            // Connection manager may not expose close() in every framework build.
        }

        unset($pdo, $app);
        gc_collect_cycles();
    } finally {
        $remove = static function (string $path) use (&$remove): void {
            if (is_dir($path)) {
                foreach (scandir($path) ?: [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }

                    $remove($path . DIRECTORY_SEPARATOR . $item);
                }

                @rmdir($path);

                return;
            }

            if (is_file($path) || is_link($path)) {
                @unlink($path);
            }
        };

        gc_collect_cycles();
        $remove($runtime);
    }
});
