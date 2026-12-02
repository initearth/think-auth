<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Adapter\Jwt\JwtIdentityResolver;
use Initearth\ThinkAuth\Adapter\Think\Middleware\AuthCheck;
use Initearth\ThinkAuth\Adapter\Think\Middleware\JwtAuth;
use Initearth\ThinkAuth\Adapter\Think\Model\Role;
use Initearth\ThinkAuth\Adapter\Think\Service as AuthServiceProvider;
use Initearth\ThinkAuth\Config\AuthConfig;
use Initearth\ThinkAuth\Config\MiddlewareConfig;
use Initearth\ThinkAuth\Contract\AuthCache;
use Initearth\ThinkAuth\Contract\IdentityResolver;
use Initearth\ThinkAuth\Contract\RuleSource;
use Initearth\ThinkAuth\Domain\Auth as AuthService;
use Initearth\ThinkAuth\Enum\AuthErrorCode;
use Initearth\ThinkAuth\Enum\AuthType;
use Initearth\ThinkAuth\Facade\Auth as AuthFacade;
use Initearth\ThinkAuth\Repository\RuleRepository;
use Initearth\ThinkEnum\Service\EnumService;
use Initearth\ThinkJwt\Adapter\Think\Service as JwtServiceProvider;
use Initearth\ThinkJwt\Application\JwtService;
use Initearth\ThinkJwt\Contracts\AtomicClaimDriver;
use Initearth\ThinkResponse\Service as ResponseService;
use think\App;
use think\Request;
use think\Response;

it('runs RBAC with the real container, cache, database and response', function (): void {
    $runtime  = sys_get_temp_dir() . '/think-auth-' . bin2hex(random_bytes(6));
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
            'enum'     => [AuthErrorCode::class],
            'messages' => [
                401101 => '未获取到有效登录身份',
                403001 => '没有访问权限',
            ],
            'exception' => ['enable' => false],
        ], 'response');

        $app->config->set([
            'token_mode'           => 'access_only',
            'active_key_id'        => 'main',
            'keys'                 => [
                'main' => [
                    'algorithm' => 'HS256',
                    'secret'    => str_repeat('a', 32),
                ],
            ],
            'access_ttl'           => 3600,
            'refresh_ttl'          => 86400,
            'absolute_session_ttl' => 86400 * 30,
            'leeway'               => 30,
            'atomic_claim_driver'  => 'phpredis',
            'issuer'               => 'auth-test',
            'audience'             => 'auth-test-client',
        ], 'jwt');

        $app->config->set([
            'auth_type'         => 1,
            'auth_user'         => 'member',
            'auth_super_admins' => [99],
            'middleware'        => [
                'apps' => [],
                'rule' => static fn (): string => 'user/index',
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
        $pdo->exec("INSERT INTO test_auth_rule VALUES (3, 'disabled', '禁用规则', '', 0)");
        $pdo->exec("INSERT INTO test_auth_role VALUES (1, '编辑', 1)");
        $pdo->exec("INSERT INTO test_auth_role VALUES (2, '停用角色', 0)");
        $pdo->exec('INSERT INTO test_auth_role_user VALUES (1, 1), (1, 2)');
        $pdo->exec('INSERT INTO test_auth_role_rule VALUES (1, 1), (1, 2), (2, 1)');
        $pdo->exec('INSERT INTO test_member VALUES (1, 150)');

        (new EnumService($app))->register();
        (new ResponseService($app))->register();
        (new JwtServiceProvider($app))->register();
        (new AuthServiceProvider($app))->register();

        $app->instance(AtomicClaimDriver::class, new class () implements AtomicClaimDriver {
            public function claim(string $key, int $ttl): bool
            {
                return true;
            }
        });

        $app->instance(IdentityResolver::class, new class () implements IdentityResolver {
            public function resolve(Request $request): int
            {
                return 1;
            }
        });

        $app->boot();

        /** @var AuthService $auth */
        $auth = $app->make(AuthService::class);

        expect($app->make(RuleSource::class))->toBeInstanceOf(RuleRepository::class)
            ->and($app->make(AuthCache::class))->toBeInstanceOf(AuthCache::class)
            ->and($auth->check('user/index', 1))->toBeTrue()
            ->and($auth->check('grade1', 1))->toBeTrue()
            ->and($auth->check('disabled', 1))->toBeFalse()
            ->and($auth->check('anything', 99))->toBeTrue()
            ->and($auth->hasRole(1, '编辑'))->toBeTrue()
            ->and($auth->hasRole(1, '停用角色'))->toBeFalse()
            ->and($auth->roleIds(1))->toBe([1])
            ->and(AuthFacade::check('user/index', 1))->toBeTrue();

        /** @var AuthCache $cache */
        $cache = $app->make(AuthCache::class);
        $cache->putRuleList('integration:list', ['user/index'], 60);

        expect($cache->ruleList('integration:list'))->toBe(['user/index']);
        $cache->forget('integration:list');
        expect($cache->ruleList('integration:list'))->toBeNull();

        $cachedConfig = new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'cached']);
        /** @var AuthService $cachedAuth */
        $cachedAuth = $app->make(AuthService::class, ['config' => $cachedConfig], true);
        $cachedAuth->rules(1, AuthType::Cached);

        expect($cache->ruleList('cached_auth_list_1:2'))->not->toBeNull();
        $cachedAuth->clearCache(1, AuthType::Cached);
        expect($cache->ruleList('cached_auth_list_1:2'))->toBeNull();

        /** @var Request $request */
        $request = $app->make('request');
        $next    = static fn (Request $req): Response => Response::create('ok', 'html', 200);

        /** @var AuthCheck $middleware */
        $middleware = $app->make(AuthCheck::class);
        $passed     = $middleware->handle($request, $next);

        expect($passed->getCode())->toBe(200);

        $app->instance(MiddlewareConfig::class, new MiddlewareConfig([
            'rule' => static fn (): string => 'missing/rule',
        ]));

        /** @var AuthCheck $denyMiddleware */
        $denyMiddleware = $app->make(AuthCheck::class, [], true);
        $denied         = $denyMiddleware->handle($request, $next);
        $body           = json_decode((string) $denied->getContent(), true);

        expect($denied->getCode())->toBe(403)
            ->and($body['status'])->toBe('error')
            ->and($body['code'])->toBe(403001)
            ->and($body['message'])->toBe('没有访问权限');

        /** @var JwtService $jwt */
        $jwt    = $app->make(JwtService::class);
        $issued = $jwt->issue('1', ['user_id' => 1]);

        /** @var array<string, bool|float|int|string|null> $issuedData */
        $issuedData = $issued->data ?? [];
        $token      = $issuedData['access_token'] ?? null;

        expect($issued->successful)->toBeTrue()
            ->and($token)->toBeString();

        $app->instance(MiddlewareConfig::class, new MiddlewareConfig([
            'rule' => static fn (): string => 'user/index',
        ]));
        $app->instance(IdentityResolver::class, new JwtIdentityResolver());

        $jwtRequest = (new Request())->withServer([
            'HTTP_AUTHORIZATION' => 'Bearer ' . (string) $token,
        ]);
        $jwtNext = static fn (Request $req): Response => Response::create('ok', 'html', 200);

        /** @var JwtAuth $jwtMiddleware */
        $jwtMiddleware = $app->make(JwtAuth::class, [], true);
        $jwtPassed     = $jwtMiddleware->handle($jwtRequest, $jwtNext);

        expect($jwtPassed)->toBeInstanceOf(Response::class)
            ->and($jwtPassed->getCode())->toBe(200);

        Role::destroy(2);

        expect((int) $pdo->query('SELECT COUNT(*) FROM test_auth_role_rule WHERE role_id = 2')->fetchColumn())->toBe(0)
            ->and($auth->deleteUserData(1))->toBe(1)
            ->and($auth->check('user/index', 1))->toBeFalse();
    } finally {
        if (isset($app)) {
            try {
                $app->db->connect()->close();
            } catch (\Throwable) {
                // 连接已关闭时忽略
            }
        }

        unset($pdo, $app);

        $removeTree = static function (string $directory) use (&$removeTree): void {
            foreach (glob($directory . '/*') ?: [] as $file) {
                if (is_dir($file)) {
                    $removeTree($file);
                    @rmdir($file);
                    continue;
                }

                @unlink($file);
            }
        };

        $removeTree($runtime . '/cache');
        $removeTree($runtime . '/log');
        @rmdir($runtime . '/cache');
        @rmdir($runtime . '/log');
        @unlink($database);
        @rmdir($runtime);
    }
});
