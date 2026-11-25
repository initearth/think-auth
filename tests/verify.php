<?php

declare(strict_types=1);

use Initearth\auth\middleware\AuthCheck;
use Initearth\auth\service\Auth;

/**
 * think-auth 自包含验证脚本。
 *
 * 通过覆盖数据库、请求参数与 Cache 依赖的桩类直接验证核心逻辑，
 * 不依赖 vendor，无需启动 ThinkPHP 应用：php tests/verify.php
 */

$packageRoot = dirname(__DIR__);
$failures    = [];
$checks      = 0;

$check = static function (bool $ok, string $message) use (&$failures, &$checks): void {
    $checks++;

    if (!$ok) {
        $failures[] = $message;
    }
};

// ---------------------------------------------------------------------------
// composer.json
// ---------------------------------------------------------------------------
$composer = json_decode((string) file_get_contents($packageRoot . '/composer.json'), true);

$check(is_array($composer), 'composer.json 应为有效 JSON');
$check(($composer['name'] ?? '') === 'initearth/think-auth', '包名应为 initearth/think-auth');
$check(($composer['type'] ?? '') === 'library', 'type 应为 library');
$check(($composer['require']['php'] ?? '') === '^8.0', '应要求 php ^8.0');
$check(($composer['require']['topthink/framework'] ?? '') === '^8.0', '应依赖 topthink/framework ^8.0');
$check(
    ($composer['autoload']['psr-4']['Initearth\\auth\\'] ?? '') === 'src/',
    '应配置 Initearth\\auth 的 PSR-4 自动加载'
);
$check(in_array('src/helper.php', (array) ($composer['autoload']['files'] ?? []), true), '应加载 src/helper.php');
$check(
    in_array('Initearth\\auth\\Service', (array) ($composer['extra']['think']['services'] ?? []), true),
    '应注册 Initearth\\auth\\Service'
);
$check(
    ($composer['extra']['think']['config']['auth'] ?? '') === 'src/config.php',
    '应声明 src/config.php'
);
$check(($composer['scripts']['test'] ?? '') === '@php tests/verify.php', '应提供 composer test 脚本');

// ---------------------------------------------------------------------------
// 文件完整性
// ---------------------------------------------------------------------------
$files = [
    'src/Auth.php',
    'src/Service.php',
    'src/config.php',
    'src/helper.php',
    'src/service/Auth.php',
    'src/middleware/AuthCheck.php',
    'src/model/Role.php',
    'src/model/RoleRule.php',
    'src/model/RoleUser.php',
    'src/model/Rule.php',
    'src/model/User.php',
    'src/command/Config.php',
    'src/command/Install.php',
    'src/database/auth.sql',
    'tests/verify.php',
    'README.md',
    'LICENSE',
];

foreach ($files as $file) {
    $check(is_file($packageRoot . '/' . $file), $file . ' 应存在');
}

// ---------------------------------------------------------------------------
// 默认配置
// ---------------------------------------------------------------------------
$config = require $packageRoot . '/src/config.php';

$check(is_array($config), 'config.php 应返回数组');
$check(($config['auth_on'] ?? null) === 1, '默认 auth_on 应为 1');
$check(($config['auth_type'] ?? null) === 1, '默认 auth_type 应为 1');
$check(($config['auth_user'] ?? '') === 'member', '默认 auth_user 应为 member');
$check(($config['auth_user_pk'] ?? '') === 'id', '默认 auth_user_pk 应为 id');
$check(($config['auth_super_admins'] ?? null) === [], '默认 auth_super_admins 应为空数组');
$check(($config['auth_cache_prefix'] ?? null) === '', '默认 auth_cache_prefix 应为空字符串');
$check(($config['auth_cache_ttl'] ?? null) === 0, '默认 auth_cache_ttl 应为 0');
$check(is_array($config['middleware'] ?? null), '应包含 middleware 配置');
$check(($config['middleware']['apps'] ?? null) === [], '默认 middleware.apps 应为空数组');
$check(($config['middleware']['fail_closed'] ?? null) === true, '默认 middleware.fail_closed 应为 true');
$check(($config['middleware']['user_id'] ?? '') === 'uid', '中间件默认用户 ID 来源应为 uid');

// ---------------------------------------------------------------------------
// 结构性回归检查
// ---------------------------------------------------------------------------
$managerSource = (string) file_get_contents($packageRoot . '/src/service/Auth.php');
$check(!str_contains($managerSource, 'eval('), '条件解析不应使用 eval');
$check(!str_contains($managerSource, 'request->param()'), 'URL 参数校验不应使用含 POST 的 param()');

$readme = (string) file_get_contents($packageRoot . '/README.md');
$check(!str_contains($readme, 'youthvision'), 'README 不应残留其它包的命名空间');
$check(
    str_contains($readme, 'Initearth\\auth\\middleware\\AuthCheck'),
    'README 应使用正确的中间件命名空间'
);

foreach (glob($packageRoot . '/src/model/*.php') ?: [] as $modelFile) {
    $source = (string) file_get_contents($modelFile);
    $check(
        preg_match('/function\s+(getName|getPk)\s*\(/', $source) !== 1,
        basename($modelFile) . ' 不应重写 getName/getPk'
    );
}

$sql = (string) file_get_contents($packageRoot . '/src/database/auth.sql');
foreach (['auth_rule', 'auth_role', 'auth_role_user', 'auth_role_rule'] as $table) {
    $check(str_contains($sql, '__PREFIX__' . $table), 'SQL 应创建表：' . $table);
}
foreach ([
    'fk_auth_role_user_role',
    'fk_auth_role_rule_role',
    'fk_auth_role_rule_rule',
] as $fk) {
    $check(str_contains($sql, $fk), 'SQL 应定义外键：' . $fk);
}
$check(substr_count($sql, 'FOREIGN KEY') >= 3, 'SQL 应至少包含 3 个外键约束');
$check(str_contains($sql, 'ON DELETE CASCADE'), '外键应配置 ON DELETE CASCADE');

$installSource = (string) file_get_contents($packageRoot . '/src/command/Install.php');
$check(str_contains($installSource, 'ensureForeignKeys'), 'Install 应包含外键补充逻辑');
$check(str_contains($installSource, 'information_schema.KEY_COLUMN_USAGE'), 'Install 应检测已存在的外键');

$userModelSource = (string) file_get_contents($packageRoot . '/src/model/User.php');
$check(str_contains($userModelSource, 'function deleteAuthData'), 'User 模型应提供 deleteAuthData 接口');
$check(str_contains($userModelSource, 'RoleUser::where'), 'deleteAuthData 应清理用户角色关联');

// ---------------------------------------------------------------------------
// 运行时测试：覆盖 DB / 请求 / Cache 依赖的桩类
// ---------------------------------------------------------------------------
require $packageRoot . '/src/service/Auth.php';
require $packageRoot . '/src/middleware/AuthCheck.php';

final class VerifyAuth extends Auth
{
    // 放宽缓存属性可见性，便于断言；父类方法读写不受影响
    public array $authListCache = [];
    public array $authIndexCache = [];
    public array $roleCache = [];

    /** @var array<int, string> */
    public array $rules = [];

    /** @var array<string, mixed> */
    public array $request = [];

    /** @var array<string, mixed> */
    public array $cache = [];

    /** @var array<int, int|string> */
    public array $roleIdentities = [];

    /** @param array<string, mixed> $config */
    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'auth_on'           => 1,
            'auth_type'         => 1,
            'auth_super_admins' => [],
            'auth_cache_prefix' => '',
            'auth_cache_ttl'    => 0,
        ], $config);
    }

    protected function getAuthList(int $uid, int $type): array
    {
        return $this->rules;
    }

    protected function getRequestParams(): array
    {
        return $this->request;
    }

    protected function getRoleIdentities(int $uid): array
    {
        return $this->roleIdentities;
    }

    protected function cacheGet(string $key, mixed $default = null): mixed
    {
        return $this->cache[$key] ?? $default;
    }

    protected function cacheHas(string $key): bool
    {
        return array_key_exists($key, $this->cache);
    }

    protected function cacheSet(string $key, mixed $value, int $ttl = 0): void
    {
        $this->cache[$key] = $value;
    }

    protected function cacheDelete(string $key): void
    {
        unset($this->cache[$key]);
    }

    public function buildCacheKey(int $uid, int $type): string
    {
        return $this->cacheKey($uid, $type);
    }

    public function buildIndexKey(int $uid): string
    {
        return $this->cacheIndexKey($uid);
    }

    public function seedCaches(int $uid): void
    {
        $this->authListCache[$uid . ':1']  = ['a'];
        $this->authListCache[$uid . ':2']  = ['b'];
        $this->authIndexCache[$uid . ':1'] = ['a' => [[]]];
        $this->authIndexCache[$uid . ':2'] = ['b' => [[]]];
        $this->roleCache[$uid]             = ['ids' => [1], 'identities' => [1]];
        $this->cache['_auth_list_' . $uid . ':1'] = ['a'];
        $this->cache['_auth_list_' . $uid . ':2'] = ['b'];
        $this->cache['_auth_keys_' . $uid] = ['_auth_list_' . $uid . ':1', '_auth_list_' . $uid . ':2'];
        $this->cache['_keep_' . $uid]       = ['x'];
    }
}

// check() 主流程
$auth           = new VerifyAuth();
$auth->rules    = ['user/add', 'user/edit', 'post/index?type=admin&page=1'];
$auth->request  = ['type' => 'admin', 'page' => '1'];

$check($auth->check('user/add', 7), 'or 命中单个规则');
$check($auth->check('user/add,missing', 7), 'or 任一命中即通过');
$check(!$auth->check('user/add,missing', 7, 1, 'url', 'and'), 'and 需要全部命中');
$check($auth->check('post/index?type=admin&page=1', 7), '带参数规则命中');
$check($auth->check('post/index?page=1&type=admin', 7), '候选参数顺序不影响匹配');
$check(!$auth->check('post/index?type=guest', 7), '参数值不符不通过');
$check($auth->check('user/add', 7, 1, 'other'), '非 url 模式不校验请求参数');

$adminAuth         = new VerifyAuth(['auth_super_admins' => [7]]);
$adminAuth->rules  = [];
$check($adminAuth->check('anything', 7), '超级管理员绕过规则检查');
$check(!$adminAuth->check('anything', 8), '非超级管理员仍受规则限制');

$offAuth         = new VerifyAuth(['auth_on' => 0]);
$offAuth->rules  = [];
$check($offAuth->check('anything', 9), 'auth_on=0 时一律通过');

// 角色判断
$roleAuth               = new VerifyAuth();
$roleAuth->roleIdentities = [2, '编辑'];
$check($roleAuth->hasRole(7, 2), '数字角色 ID 命中');
$check($roleAuth->hasRole(7, '2'), '数字字符串角色 ID 命中');
$check($roleAuth->hasRole(7, '编辑'), '角色名命中');
$check(!$roleAuth->hasRole(7, '不存在'), '未知角色不通过');
$check($roleAuth->hasAnyRole(7, ['不存在', '编辑']), '任意角色命中');
$check($roleAuth->hasAllRoles(7, ['2', '编辑']), '全部角色命中');
$check(!$roleAuth->hasAllRoles(7, []), '空角色列表不通过');

// 缓存清理
$cacheAuth = new VerifyAuth();
$cacheAuth->seedCaches(7);
$cacheAuth->clearCache(7);
$check(!isset($cacheAuth->authListCache['7:1'], $cacheAuth->authListCache['7:2']), '默认清理全部 type 的规则缓存');
$check(!isset($cacheAuth->authIndexCache['7:1'], $cacheAuth->authIndexCache['7:2']), '默认清理全部 type 的索引缓存');
$check(!isset($cacheAuth->roleCache[7]), '清理角色缓存');
$check(!isset($cacheAuth->cache['_auth_list_7:1'], $cacheAuth->cache['_auth_list_7:2']), '默认清理全部 type 的 Cache 鉴权缓存');
$check(!isset($cacheAuth->cache['_auth_keys_7']), '默认清理用户缓存键索引');
$check(isset($cacheAuth->cache['_keep_7']), '不误删无关 Cache 键');

$cacheAuth2 = new VerifyAuth();
$cacheAuth2->seedCaches(8);
$cacheAuth2->clearCache(8, 1);
$check(!isset($cacheAuth2->authListCache['8:1'], $cacheAuth2->cache['_auth_list_8:1']), '指定 type 清理对应分组');
$check(isset($cacheAuth2->authListCache['8:2'], $cacheAuth2->cache['_auth_list_8:2']), '指定 type 不影响其它分组');
$check($cacheAuth2->cache['_auth_keys_8'] === ['_auth_list_8:2'], '指定 type 同步更新缓存键索引');

// 缓存键前缀隔离
$plainAuth = new VerifyAuth();
$check($plainAuth->buildCacheKey(7, 1) === '_auth_list_7:1', '默认缓存键不带前缀');
$check($plainAuth->buildIndexKey(7) === '_auth_keys_7', '默认索引键不带前缀');
$prefixedAuth = new VerifyAuth(['auth_cache_prefix' => 'admin']);
$check($prefixedAuth->buildCacheKey(7, 1) === 'admin_auth_list_7:1', '缓存键应用前缀隔离');
$check($prefixedAuth->buildIndexKey(7) === 'admin_auth_keys_7', '索引键应用前缀隔离');

// 条件表达式与类型安全比较（反射调用纯函数）
$ref   = new ReflectionClass(Auth::class);
$base  = $ref->newInstanceWithoutConstructor();
$cmp   = $ref->getMethod('compare');
$cond  = $ref->getMethod('evaluateCondition');
$parse = $ref->getMethod('parseValue');
$match = $ref->getMethod('matchParams');

$check($cmp->invoke($base, '0', '=', false) === false, "'0' 不应等于 false");
$check($cmp->invoke($base, null, '=', '') === false, 'null 不应等于空字符串');
$check($cmp->invoke($base, '1', '=', 1) === true, '数字字符串应等于整数');
$check($cmp->invoke($base, '150', '>', 100) === true, '数值大小比较');

$check($cond->invoke($base, "{nickname} = 'Tom and Jerry' or {score}>10", ['nickname' => 'Tom and Jerry', 'score' => 1]) === true, '引号内 and 不被误拆');
$check($cond->invoke($base, '{score}>=100 and {score}<200', ['score' => 150]) === true, 'and 区间条件');
$check($cond->invoke($base, '{score}>10 or {score}<0', ['score' => 5]) === false, 'or 两支都不成立');
$check($cond->invoke($base, "{nickname} = 'Tom\\'s'", ['nickname' => "Tom's"]) === true, '转义单引号还原后匹配');
$check($cond->invoke($base, '{nickname} = "a\\"b"', ['nickname' => 'a"b']) === true, '转义双引号还原后匹配');

$check($parse->invoke($base, "'Tom\\'s'") === "Tom's", 'parseValue 应去除引号并反转义');
$check($parse->invoke($base, 'null') === null, 'parseValue 应识别 null');
$check($match->invoke($base, ['a' => '1'], ['a' => 1]) === true, '请求参数按字符串比较');
$check($match->invoke($base, ['a' => '1'], ['a' => '2', 'b' => '3']) === false, '缺少规则参数不通过');

// 中间件白名单
$stubAuth = new class extends Auth {
    public function __construct()
    {
    }
};
$mwMethod = new ReflectionMethod(AuthCheck::class, 'isAllowed');
$mwMethod->setAccessible(true);

$mw = new AuthCheck($stubAuth, ['allow' => ['', 'user/login']]);
$check($mwMethod->invoke($mw, 'user/login') === true, '白名单空串不短路');
$check($mwMethod->invoke($mw, 'user/index') === false, '白名单不误匹配');
$mw = new AuthCheck($stubAuth, ['allow' => ['admin/*']]);
$check($mwMethod->invoke($mw, 'admin/user/index') === true, '白名单前缀通配');

// 中间件从 Cache 读取用户 ID
final class VerifyAuthCheck extends AuthCheck
{
    /** @var array<string, mixed> */
    public array $cache = [];

    protected function cacheGet(string $key, mixed $default = null): mixed
    {
        return $this->cache[$key] ?? $default;
    }

    public function userIdFromCache(mixed $source): int
    {
        return $this->resolveUserIdFromCache($source);
    }

    public function shouldAuthFor(string $appName): bool
    {
        return $this->isAppAllowed($appName, (array) ($this->config['apps'] ?? []));
    }

    public function decisionFor(string $appName): string
    {
        return $this->decideApp($appName);
    }
}

$mwCache = new VerifyAuthCheck($stubAuth, ['user_id' => 'uid']);
$mwCache->cache['uid'] = 42;
$check($mwCache->userIdFromCache('uid') === 42, '中间件从 Cache 读取用户 ID');
$mwCache->cache = [];
$check($mwCache->userIdFromCache('uid') === 0, 'Cache 中无用户 ID 时返回 0');
$check($mwCache->userIdFromCache(123) === 0, '非字符串来源不从 Cache 读取');

// 多应用：只鉴权指定应用
$mwAll = new VerifyAuthCheck($stubAuth, ['apps' => []]);
$check($mwAll->shouldAuthFor('admin') === true, 'apps 留空时所有应用都鉴权');
$mwAll = new VerifyAuthCheck($stubAuth, ['apps' => ['*']]);
$check($mwAll->shouldAuthFor('api') === true, "apps 含 * 时所有应用都鉴权");
$mwApps = new VerifyAuthCheck($stubAuth, ['apps' => ['Admin', 'backend']]);
$check($mwApps->shouldAuthFor('admin') === true, '应用名大小写不敏感');
$check($mwApps->shouldAuthFor('backend') === true, '列表中的应用需要鉴权');
$check($mwApps->shouldAuthFor('api') === false, '不在列表中的应用放行');
$check($mwApps->decisionFor('admin') === 'auth', '列表中的应用需要鉴权（决策）');
$check($mwApps->decisionFor('api') === 'skip', '不在列表中的应用放行（决策）');
$check($mwApps->decisionFor('') === 'deny', '无法解析应用名时默认拒绝');
$mwFailOpen = new VerifyAuthCheck($stubAuth, ['apps' => ['admin'], 'fail_closed' => false]);
$check($mwFailOpen->decisionFor('') === 'skip', 'fail_closed=false 时放行');

// ---------------------------------------------------------------------------
// 输出
// ---------------------------------------------------------------------------
if ($failures !== []) {
    fwrite(STDERR, "验证失败（{$checks} 项检查，失败 " . count($failures) . " 项）：\n");

    foreach ($failures as $failure) {
        fwrite(STDERR, '  - ' . $failure . "\n");
    }

    exit(1);
}

echo "验证通过：{$checks} 项检查全部成功。\n";
