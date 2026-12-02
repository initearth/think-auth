<?php

declare(strict_types=1);

/**
 * ThinkPHP 8.1 真实运行时集成测试。
 *
 * 依赖 vendor/autoload.php，使用真实 App 容器、think\Cache 文件驱动、
 * think-orm + SQLite 数据库与 think\Response，验证 DI 绑定与端到端鉴权。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use Initearth\auth\config\AuthConfig;
use Initearth\auth\config\MiddlewareConfig;
use Initearth\auth\contract\AuthCache;
use Initearth\auth\contract\ResponseFactory;
use Initearth\auth\contract\RuleSource;
use Initearth\auth\enum\AuthType;
use Initearth\auth\facade\Auth as AuthFacade;
use Initearth\auth\middleware\AuthCheck;
use Initearth\auth\model\Role;
use Initearth\auth\service\Auth;
use Initearth\auth\service\ConditionParser;
use Initearth\auth\service\RuleRepository;
use Initearth\auth\Service;
use think\App;
use think\Response;

$failures = [];
$checks   = 0;

$check = static function (bool $ok, string $message) use (&$failures, &$checks): void {
    $checks++;

    if (!$ok) {
        $failures[] = $message;
    }
};

// ---------------------------------------------------------------------------
// 真实应用与配置
// ---------------------------------------------------------------------------
$runtime = sys_get_temp_dir() . '/think-auth-integration-' . bin2hex(random_bytes(6));
mkdir($runtime . '/cache', 0777, true);
$database = $runtime . '/rbac.sqlite';

$app = new App(dirname(__DIR__));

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

// ---------------------------------------------------------------------------
// 建表与数据（SQLite 等价结构）
// ---------------------------------------------------------------------------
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

// ---------------------------------------------------------------------------
// 服务注册与容器解析
// ---------------------------------------------------------------------------
$service = new Service($app);
$service->register();
$app->boot();

$check($app->config->get('auth.auth_on') === 1, '服务应合并默认配置');

$authConfig = $app->make(AuthConfig::class);
$check($authConfig->type === AuthType::Realtime, 'AuthConfig 应由容器解析且类型正确');
$check($authConfig->userTable === 'member', 'AuthConfig 应读取应用配置');

$mwConfig = $app->make(MiddlewareConfig::class);
$check($mwConfig->ruleResolver instanceof Closure, '中间件闭包配置应保留');

$check($app->make(RuleSource::class) instanceof RuleRepository, 'RuleSource 应绑定到 RuleRepository');
$check($app->make(AuthCache::class) instanceof AuthCache, 'AuthCache 应绑定到真实缓存实现');
$check($app->make(ResponseFactory::class) instanceof ResponseFactory, 'ResponseFactory 应完成绑定');
$check($app->make(ConditionParser::class) instanceof ConditionParser, 'ConditionParser 应可自动装配');

/** @var Auth $auth */
$auth = $app->make(Auth::class);
$check($auth instanceof Auth, 'Auth 服务应完成全依赖自动装配');

// ---------------------------------------------------------------------------
// 真实数据库鉴权
// ---------------------------------------------------------------------------
$check($auth->check('user/index', 1) === true, '真实 DB：直接分配的角色规则应通过');
$check($auth->check('grade1', 1) === true, '真实 DB：用户字段条件规则应通过');
$check($auth->check('disabled', 1) === false, '真实 DB：禁用规则不应通过');
$check($auth->check('anything', 99) === true, '超级管理员应绕过规则查询');
$check($auth->hasRole(1, '编辑') === true, '真实 DB：角色名判断应通过');
$check($auth->hasRole(1, '停用角色') === false, '停用角色不应计入用户角色');
$check($auth->roleIds(1) === [1], '真实 DB：仅返回启用角色 ID');
$check(in_array('grade1', $auth->rules(1), true), '真实 DB：规则列表应包含条件规则');

/** @var Auth $auth */
$facadeResolved = AuthFacade::instance();
$check($facadeResolved instanceof Auth, '门面应通过容器解析为服务实例');
$check(AuthFacade::check('user/index', 1) === true, '门面 check 应完成端到端鉴权');
$check(AuthFacade::hasRole(1, '编辑') === true, '门面 hasRole 应返回真实角色判断');

// ---------------------------------------------------------------------------
// 真实 think\Cache 文件驱动
// ---------------------------------------------------------------------------
/** @var AuthCache $cache */
$cache = $app->make(AuthCache::class);
$cache->putRuleList('integration:list', ['user/index'], 60);
$check($cache->ruleList('integration:list') === ['user/index'], '文件缓存应写入并读取规则列表');
$check($cache->hasRuleList('integration:list'), '文件缓存应报告键存在');
$cache->forget('integration:list');
$check($cache->ruleList('integration:list') === null, '文件缓存应正确删除键');

$cachedConfig = new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'cached']);
/** @var Auth $cachedAuth */
$cachedAuth = $app->make(Auth::class, ['config' => $cachedConfig], true);
$cachedAuth->rules(1, AuthType::Cached);
$check($cache->ruleList('cached_auth_list_1:2') !== null, 'auth_type=2 应写入带前缀的缓存键');
$cachedAuth->clearCache(1, AuthType::Cached);
$check($cache->ruleList('cached_auth_list_1:2') === null, 'clearCache 应删除真实缓存');

// ---------------------------------------------------------------------------
// 真实中间件与 Response
// ---------------------------------------------------------------------------
/** @var AuthCheck $middleware */
$middleware = $app->make(AuthCheck::class);
/** @var Request $request */
$request = $app->make('request');
$next    = static fn (think\Request $req): Response => Response::create('ok', 'html', 200);

$passed = $middleware->handle($request, $next);
$check($passed->getCode() === 200, '真实中间件：授权后应继续执行');

$denyMiddleware = $app->make(AuthCheck::class, [
    'config' => new MiddlewareConfig(['rule' => static fn (): string => 'missing/rule', 'user_id' => static fn (): int => 1]),
], true);
$denied = $denyMiddleware->handle($request, $next);
$check($denied instanceof Response && $denied->getCode() === 403, '真实中间件：拒绝时应返回 403 Response');

// ---------------------------------------------------------------------------
// 模型删除钩子与用户数据清理
// ---------------------------------------------------------------------------
Role::destroy(2);
$check((int) $pdo->query('SELECT COUNT(*) FROM test_auth_role_rule WHERE role_id = 2')->fetchColumn() === 0, '删除角色应触发 onAfterDelete 清理关联');

$check($auth->deleteUserData(1) === 1, '删除用户权限应返回剩余关联行数');
$check($auth->check('user/index', 1) === false, '删除关联后应不再拥有权限');

// ---------------------------------------------------------------------------
// 清理
// ---------------------------------------------------------------------------
unset($pdo, $app);
foreach (glob($runtime . '/cache/*') ?: [] as $file) {
    @unlink($file);
}
@rmdir($runtime . '/cache');
foreach (glob($runtime . '/log/*') ?: [] as $file) {
    @unlink($file);
}
@rmdir($runtime . '/log');
@unlink($database);
@rmdir($runtime);

if ($failures !== []) {
    fwrite(STDERR, "集成测试失败（{$checks} 项检查，失败 " . count($failures) . " 项）：\n");

    foreach ($failures as $failure) {
        fwrite(STDERR, '  - ' . $failure . "\n");
    }

    exit(1);
}

echo "集成测试通过：{$checks} 项检查全部成功（topthink/framework "
    . Composer\InstalledVersions::getPrettyVersion('topthink/framework') . "）。\n";
