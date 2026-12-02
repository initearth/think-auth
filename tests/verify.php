<?php

declare(strict_types=1);

// ---------------------------------------------------------------------------
// ThinkPHP 最小桩：仅在未安装 vendor 时提供类型约束所需的类名。
// ---------------------------------------------------------------------------
final class VerifyRequest
{
    public function __construct(
        public ?string $app = null,
        /** @var array<string, bool|float|int|string|null|array> */
        public array $params = [],
        public string $controllerName = 'index',
        public string $actionName = 'index'
    ) {
    }

    /** @return array<string, bool|float|int|string|null|array> */
    public function get(): array
    {
        return $this->params;
    }

    public function controller(): string
    {
        return $this->controllerName;
    }

    public function action(): string
    {
        return $this->actionName;
    }
}

final class VerifyResponse
{
    public function __construct(public string $body = '', public int $status = 200)
    {
    }
}

final class VerifyApp
{
    public object $http;

    public function __construct(string $appName = '')
    {
        $this->http = new class ($appName) {
            public function __construct(public string $name)
            {
            }

            public function getName(): string
            {
                return $this->name;
            }
        };
    }
}

if (!class_exists('think\Request', false)) {
    class_alias(VerifyRequest::class, 'think\Request');
}
if (!class_exists('think\Response', false)) {
    class_alias(VerifyResponse::class, 'think\Response');
}
if (!class_exists('think\App', false)) {
    class_alias(VerifyApp::class, 'think\App');
}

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
// 加载被测类（不依赖 vendor）
// ---------------------------------------------------------------------------
foreach (['AppDecision', 'AuthType', 'CheckMode', 'RuleRelation'] as $enum) {
    require $packageRoot . '/src/enum/' . $enum . '.php';
}
foreach (['AuthCache', 'ResponseFactory', 'RuleSource'] as $contract) {
    require $packageRoot . '/src/contract/' . $contract . '.php';
}
require $packageRoot . '/src/config/AuthConfig.php';
require $packageRoot . '/src/config/MiddlewareConfig.php';
require $packageRoot . '/src/value/RuleName.php';
require $packageRoot . '/src/value/RoleSet.php';
require $packageRoot . '/src/service/AuthContext.php';
require $packageRoot . '/src/service/ConditionParser.php';
require $packageRoot . '/src/service/Auth.php';
require $packageRoot . '/src/middleware/AuthCheck.php';

use Initearth\auth\config\AuthConfig;
use Initearth\auth\config\MiddlewareConfig;
use Initearth\auth\contract\AuthCache;
use Initearth\auth\contract\ResponseFactory;
use Initearth\auth\contract\RuleSource;
use Initearth\auth\enum\AppDecision;
use Initearth\auth\enum\AuthType;
use Initearth\auth\enum\CheckMode;
use Initearth\auth\enum\RuleRelation;
use Initearth\auth\middleware\AuthCheck;
use Initearth\auth\service\Auth;
use Initearth\auth\service\AuthContext;
use Initearth\auth\service\ConditionParser;
use Initearth\auth\value\RuleName;
use Initearth\auth\value\RoleSet;
use think\App;

// ---------------------------------------------------------------------------
// 测试替身
// ---------------------------------------------------------------------------
final class VerifyRuleSource implements RuleSource
{
    /** @var array<int, list<int>> */
    public array $roles = [];

    /** @var array<int, list<array<string, bool|float|int|string|null>>> */
    public array $records = [];

    /** @var list<array{name: string, condition: string}> */
    public array $rules = [];

    /** @var array<int, array<string, bool|float|int|string|null>> */
    public array $users = [];

    public int $ruleCalls = 0;
    public int $deleted   = 0;

    public function roleIds(int $uid): array
    {
        return $this->roles[$uid] ?? [];
    }

    public function roleRecords(array $roleIds): array
    {
        $records = [];

        foreach ($roleIds as $id) {
            foreach ($this->records[$id] ?? [] as $record) {
                $records[] = $record;
            }
        }

        return $records;
    }

    public function activeRules(array $roleIds): array
    {
        $this->ruleCalls++;

        return $this->rules;
    }

    public function userData(int $uid, string $table, string $primaryKey): array
    {
        return $this->users[$uid] ?? [];
    }

    public function deleteUserRoles(int $uid): int
    {
        $this->deleted++;

        return 1;
    }
}

final class VerifyAuthCache implements AuthCache
{
    /** @var array<string, bool|float|int|string|null|array> */
    public array $store = [];

    public function ruleList(string $key): ?array
    {
        $value = $this->store[$key] ?? null;

        return is_array($value) ? $value : null;
    }

    public function hasRuleList(string $key): bool
    {
        return array_key_exists($key, $this->store);
    }

    public function putRuleList(string $key, array $rules, int $ttl): void
    {
        $this->store[$key] = $rules;
    }

    public function keyIndex(string $key): array
    {
        $value = $this->store[$key] ?? [];

        return is_array($value) ? $value : [];
    }

    public function putKeyIndex(string $key, array $keys): void
    {
        $this->store[$key] = $keys;
    }

    public function forget(string $key): void
    {
        unset($this->store[$key]);
    }

    public function value(string $key): bool|float|int|string|null
    {
        $value = $this->store[$key] ?? null;

        return match (true) {
            is_bool($value), is_float($value), is_int($value), is_string($value) => $value,
            default                                                             => null,
        };
    }
}

final class VerifyResponseFactory implements ResponseFactory
{
    public function create(Closure $factory, \think\Request $request): \think\Response
    {
        $response = $factory($request);

        return $response instanceof \think\Response
            ? $response
            : new \think\Response('403 未授权访问', 403);
    }

    public function forbidden(string $message): \think\Response
    {
        return new \think\Response($message, 403);
    }
}

// ---------------------------------------------------------------------------
// composer.json 与文件完整性
// ---------------------------------------------------------------------------
$composer = json_decode((string) file_get_contents($packageRoot . '/composer.json'), true);

$check(is_array($composer), 'composer.json 应为有效 JSON');
$check(($composer['require']['php'] ?? '') === '^8.4', 'php 约束应为 ^8.4');
$check(($composer['require']['topthink/framework'] ?? '') === '^8.1', '应依赖 topthink/framework ^8.1');
$check(!isset($composer['autoload']['files']), '不应再通过 autoload.files 注入全局函数');
$check(!preg_match('/symfony\/polyfill-/', (string) file_get_contents($packageRoot . '/composer.json')), '不应声明 symfony/polyfill 兼容包');
$check(($composer['config']['sort-packages'] ?? false) === true, '应开启 sort-packages');
$check(($composer['autoload-dev']['psr-4']['Initearth\\auth\\tests\\'] ?? '') === 'tests/', 'autoload-dev 应映射 tests 命名空间');
$check(in_array('/tests/', (array) ($composer['autoload']['exclude-from-classmap'] ?? []), true), '生产自动加载应排除 tests 目录');
$check(
    in_array('Initearth\\auth\\Service', (array) ($composer['extra']['think']['services'] ?? []), true),
    '应注册 Initearth\\auth\\Service'
);
$check(
    ($composer['extra']['think']['config']['auth'] ?? '') === 'src/config.php',
    '应声明 src/config.php'
);

$files = [
    'src/Service.php',
    'src/config.php',
    'src/facade/Auth.php',
    'src/enum/AuthType.php',
    'src/enum/CheckMode.php',
    'src/enum/RuleRelation.php',
    'src/enum/AppDecision.php',
    'src/contract/AuthCache.php',
    'src/contract/RuleSource.php',
    'src/contract/ResponseFactory.php',
    'src/config/AuthConfig.php',
    'src/config/MiddlewareConfig.php',
    'src/value/RuleName.php',
    'src/value/RoleSet.php',
    'src/cache/ThinkAuthCache.php',
    'src/response/ThinkResponseFactory.php',
    'src/service/Auth.php',
    'src/service/AuthContext.php',
    'src/service/ConditionParser.php',
    'src/service/RuleRepository.php',
    'src/middleware/AuthCheck.php',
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
$check(!is_file($packageRoot . '/src/Auth.php'), '静态 Auth 门面应删除');
$check(!is_file($packageRoot . '/src/helper.php'), '全局助手应删除');

$facadeSource = (string) file_get_contents($packageRoot . '/src/facade/Auth.php');
$check(str_contains($facadeSource, 'extends Facade'), '门面应继承 think\Facade');
$check(str_contains($facadeSource, 'getFacadeClass(): string'), '门面应声明解析目标');
$check(substr_count($facadeSource, '@method static') >= 12, '门面应提供完整 @method PHPDoc');

$attributes = (string) file_get_contents($packageRoot . '/.gitattributes');
$check(str_contains($attributes, '/tests              export-ignore'), '发布包应排除 tests 目录');
$check(str_contains($attributes, '/composer.lock      export-ignore'), '发布包应排除 composer.lock');

// 结构性回归：源码中不应出现旧式全局耦合与 untyped 声明
$deprecatedCount = 0;

foreach (glob($packageRoot . '/src/*.php') ?: [] as $sourceFile) {
    $source = (string) file_get_contents($sourceFile);

    $normalized = str_replace("\r\n", "\n", $source);
    $check(str_starts_with($normalized, '<?php' . "\n\n" . 'declare(strict_types=1);'), basename($sourceFile) . ' 应开启严格类型');
    $check(!str_contains($source, 'mixed'), basename($sourceFile) . ' 不应使用 mixed');
    $check(!preg_match('/\b(?:app|config|cache|request|response)\(/', $source), basename($sourceFile) . ' 不应调用全局助手');
    $check(!preg_match('/use think\\\\facade\\\\/', $source), basename($sourceFile) . ' 不应引用门面');
    $check(!preg_match('/[^-]>Cache::/', $source), basename($sourceFile) . ' 不应静态调用 Cache');

    $deprecatedCount += substr_count($source, '#[\\Deprecated');
}

foreach (glob($packageRoot . '/src/*/*.php') ?: [] as $sourceFile) {
    $source = (string) file_get_contents($sourceFile);

    $normalized = str_replace("\r\n", "\n", $source);
    $check(str_starts_with($normalized, '<?php' . "\n\n" . 'declare(strict_types=1);'), basename($sourceFile) . ' 应开启严格类型');
    $check(!str_contains($source, 'mixed'), basename($sourceFile) . ' 不应使用 mixed');
    $check(!preg_match('/\b(?:app|config|cache|request|response)\(/', $source), basename($sourceFile) . ' 不应调用全局助手');
    $check(!preg_match('/use think\\\\facade\\\\/', $source), basename($sourceFile) . ' 不应引用门面');
    $check(!preg_match('/[^-]>Cache::/', $source), basename($sourceFile) . ' 不应静态调用 Cache');

    $deprecatedCount += substr_count($source, '#[\\Deprecated');
}
$check($deprecatedCount >= 3, '应使用 #[\Deprecated] 标记废弃方法');

$sql = (string) file_get_contents($packageRoot . '/src/database/auth.sql');
foreach (['auth_rule', 'auth_role', 'auth_role_user', 'auth_role_rule'] as $table) {
    $check(str_contains($sql, '__PREFIX__' . $table), 'SQL 应创建表：' . $table);
}

// ---------------------------------------------------------------------------
// 枚举、属性钩子与不对称可见性
// ---------------------------------------------------------------------------
$check(AuthType::fromConfig('2') === AuthType::Cached, '字符串的 2 应映射为 Cached 枚举');
$check(AuthType::fromConfig(1) === AuthType::Realtime, '整数的 1 应映射为 Realtime 枚举');
$check(AuthType::Cached->usesCache(), 'Cached 类型应启用缓存');
$check(CheckMode::fromConfig(' URL ') === CheckMode::Url, '模式配置应归一化');
$check(RuleRelation::fromConfig('and') === RuleRelation::All, '关系配置应映射枚举');
$check(AppDecision::Deny->value === 'deny', '决策枚举应为字符串型');

$config = new AuthConfig([
    'auth_on'           => 0,
    'auth_cache_prefix' => ' admin_ ',
    'auth_super_admins' => ['7', 9],
]);
$check(!$config->enabled, 'auth_on=0 应关闭鉴权');
$check($config->cachePrefix === 'admin', 'set 钩子应归一化缓存前缀');
$check($config->cacheKeyBase === 'admin', 'get 钩子应生成派生属性');
$check($config->isSuperAdmin(7) && $config->isSuperAdmin(9), '超级管理员 ID 应归一化为整数');

$writeBlocked = false;

try {
    $config->cachePrefix = 'hacked';
} catch (\Error) {
    $writeBlocked = true;
}
$check($writeBlocked, 'public private(set) 应阻止外部写入');

$ruleName = new RuleName('POST/Index?B=2&A=1');
$check($ruleName->node === 'post/index', 'RuleName 应归一化节点');
$check($ruleName->params['b'] === '2', 'RuleName 应小写化参数键');
$check(str_starts_with($ruleName->value, 'post/index?'), 'RuleName 计算属性应包含参数');
$check((string) $ruleName === $ruleName->jsonSerialize(), 'RuleName 应可字符串化与序列化');

// ---------------------------------------------------------------------------
// 条件解析器
// ---------------------------------------------------------------------------
$parser = new ConditionParser();

$check($parser->compare('0', '=', false) === false, "'0' 不应等于 false");
$check($parser->compare(null, '=', '') === false, 'null 不应等于空字符串');
$check($parser->compare('1', '=', 1) === true, '数字字符串应等于整数');
$check($parser->compare('150', '>', 100) === true, '数值大小比较');
$check($parser->evaluate("{nickname} = 'Tom and Jerry' or {score}>10", ['nickname' => 'Tom and Jerry', 'score' => 1]), '引号内 and 不被误拆');
$check($parser->evaluate('{score}>=100 and {score}<200', ['score' => 150]), 'and 区间条件');
$check(!$parser->evaluate('{score}>10 or {score}<0', ['score' => 5]), 'or 两支都不成立');
$check($parser->evaluate("{nickname} = 'Tom\\'s'", ['nickname' => "Tom's"]), '转义单引号还原后匹配');
$check($parser->parseValue("'Tom\\'s'") === "Tom's", 'parseValue 应反转义');
$check($parser->parseValue('null') === null, 'parseValue 应识别 null');
$check($parser->matches(['a' => '1'], ['a' => 1]), '请求参数按字符串比较');
$check(!$parser->matches(['a' => '1'], ['a' => '2', 'b' => '3']), '缺少规则参数不通过');

// ---------------------------------------------------------------------------
// Auth 核心流程
// ---------------------------------------------------------------------------
$source        = new VerifyRuleSource();
$source->roles = [7 => [2, 3]];
$source->records[2] = [['id' => 2, 'title' => '编辑']];
$source->records[3] = [['id' => 3, 'title' => '运营']];
$source->rules = [
    ['name' => 'user/add', 'condition' => ''],
    ['name' => 'user/edit', 'condition' => ''],
    ['name' => 'post/index?type=admin&page=1', 'condition' => ''],
    ['name' => 'grade1', 'condition' => '{score}>=100'],
    ['name' => 'grade2', 'condition' => '{score}>200'],
];
$source->users[7] = ['score' => 150];

$cache   = new VerifyAuthCache();
$request = new VerifyRequest(null, ['type' => 'admin', 'page' => '1']);
$auth    = new Auth(new AuthConfig(), $source, $cache, $parser, $request);

$check($auth->check('user/add', 7), 'or 命中单个规则');
$check($auth->check('user/add,missing', 7), 'or 任一命中即通过');
$check(!$auth->check('user/add,missing', 7, AuthType::Realtime, CheckMode::Url, RuleRelation::All), 'and 需要全部命中');
$check($auth->check('post/index?page=1&type=admin', 7), '候选参数顺序不影响匹配');
$check(!$auth->check('post/index?type=guest', 7), '参数值不符不通过');
$check($auth->check('grade1', 7), '条件规则命中');
$check(!$auth->check('grade2', 7), '条件规则不命中');

$nodeOnly = new Auth(new AuthConfig(), $source, $cache, $parser, new VerifyRequest(null, ['type' => 'guest']));
$check($nodeOnly->check('post/index', 7, AuthType::Realtime, CheckMode::Node), 'node 模式不校验请求参数');
$check(!$nodeOnly->check('post/index', 7, AuthType::Realtime, CheckMode::Url), 'url 模式校验请求参数');

$admin = new Auth(new AuthConfig(['auth_super_admins' => [7]]), $source, $cache, $parser, $request);
$check($admin->check('anything', 7), '超级管理员绕过规则检查');
$check(!$admin->check('anything', 8), '非超级管理员仍受规则限制');

$off = new Auth(new AuthConfig(['auth_on' => 0]), $source, $cache, $parser, $request);
$check($off->check('anything', 9), 'auth_on=0 时一律通过');

$check($auth->hasRole(7, 2), '数字角色 ID 命中');
$check($auth->hasRole(7, '2'), '数字字符串角色 ID 命中');
$check($auth->hasRole(7, '编辑'), '角色名命中');
$check(!$auth->hasRole(7, '不存在'), '未知角色不通过');
$check($auth->hasAnyRole(7, new RoleSet(['不存在', 3])), 'RoleSet 任意命中');
$check($auth->hasAllRoles(7, ['2', '编辑']), '全部角色命中');
$check(!$auth->hasAllRoles(7, []), '空角色列表不通过');
$check(count($auth->roleIds(7)) === 2, 'roleIds 返回整型角色 ID');
$check(count($auth->roleRecords(7)) === 2, 'roleRecords 返回角色记录');

$previousHandler = set_error_handler(static fn (int $errno, string $message): bool => true, E_USER_DEPRECATED);
$legacyRoles     = $auth->roles(7, 'id');
restore_error_handler();
$check($legacyRoles === [2, 3], '废弃 roles() 仍可按字段提取');
$check($previousHandler === null || is_callable($previousHandler) || $previousHandler === false, '废弃方法不应中断执行');

// ---------------------------------------------------------------------------
// 缓存与请求级上下文隔离
// ---------------------------------------------------------------------------
$cachedConfig = new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'admin']);
$cachedSource = new VerifyRuleSource();
$cachedSource->roles = [7 => [2]];
$cachedSource->rules = [['name' => 'user/add', 'condition' => '']];
$cachedCache = new VerifyAuthCache();
$cachedAuth  = new Auth($cachedConfig, $cachedSource, $cachedCache, $parser, $request);

$check($cachedAuth->rules(7, AuthType::Cached, new AuthContext()) === ['user/add'], '首次查询返回规则');
$check($cachedAuth->rules(7, AuthType::Cached, new AuthContext()) === ['user/add'], '不同上下文仍可读取持久化缓存');
$check($cachedSource->ruleCalls === 1, '缓存命中时不应重复查询数据库');
$check(array_key_exists('admin_auth_list_7:2', $cachedCache->store), '缓存键应应用前缀与类型分组');
$check(array_key_exists('admin_auth_keys_7', $cachedCache->store), '应记录用户缓存键索引');

$cachedAuth->clearCache(7, AuthType::Cached);
$check(!array_key_exists('admin_auth_list_7:2', $cachedCache->store), '清缓存应删除规则缓存');
$check(!array_key_exists('admin_auth_keys_7', $cachedCache->store), '清空索引后应删除索引键');
$check($cachedAuth->deleteUserData(7) === 1, '删除用户数据应返回影响行数');

$local = new AuthContext();
$local->ruleList('7:1', static fn (): array => ['a']);
$local->forget(7, null);
$check($local->ruleList('7:1', static fn (): array => ['b']) === ['b'], '上下文清理后应重新计算');

// ---------------------------------------------------------------------------
// 中间件
// ---------------------------------------------------------------------------
$mwConfig = new MiddlewareConfig(['apps' => ['Admin', 'backend']]);
$check($mwConfig->decisionFor('admin') === AppDecision::Authorize, '应用名大小写不敏感');
$check($mwConfig->decisionFor('api') === AppDecision::Skip, '不在列表中的应用放行');
$check($mwConfig->decisionFor('') === AppDecision::Deny, '无法解析应用名时默认拒绝');
$check((new MiddlewareConfig(['apps' => ['admin'], 'fail_closed' => false]))->decisionFor('') === AppDecision::Skip, 'fail_closed=false 时放行');
$check((new MiddlewareConfig(['allow' => ['admin/*']]))->isAllowed('admin/user/index'), '白名单前缀通配');
$check(!(new MiddlewareConfig(['allow' => ['user/login']]))->isAllowed('user/index'), '白名单不误匹配');

$mwSource        = new VerifyRuleSource();
$mwSource->rules = [['name' => 'admin/user/index', 'condition' => '']];
$mwSource->roles = [7 => [2], 42 => [2]];
$mwCache         = new VerifyAuthCache();
$mwCache->store['uid'] = 42;
$mwAuth  = new Auth(new AuthConfig(), $mwSource, $mwCache, $parser, $request);
$allowed = new \think\Response('ok', 200);
$next    = static fn (\think\Request $r): \think\Response => $allowed;

$mw = new AuthCheck(
    $mwAuth,
    new MiddlewareConfig(['user_id' => 'uid', 'rule' => static fn (): string => 'admin/user/index']),
    $mwCache,
    new App('admin'),
    new VerifyResponseFactory()
);
$check($mw->handle(new VerifyRequest('admin'), $next) === $allowed, '鉴权通过后继续执行下一个中间件');
$check($mw->handle(new VerifyRequest('other'), $next) === $allowed, '非目标应用直接放行');

$denyMw = new AuthCheck(
    $mwAuth,
    new MiddlewareConfig(['user_id' => 'uid', 'rule' => static fn (): string => 'secret/path']),
    $mwCache,
    new App('admin'),
    new VerifyResponseFactory()
);
$denied = $denyMw->handle(new VerifyRequest('admin'), $next);
$check($denied->status === 403, '未授权应返回 403');

$allowAll = new AuthCheck(
    $mwAuth,
    new MiddlewareConfig(['allow' => ['*']]),
    $mwCache,
    new App('admin'),
    new VerifyResponseFactory()
);
$check($allowAll->handle(new VerifyRequest('admin', [], 'user', 'secret'), $next) === $allowed, '白名单 * 应放行全部规则');

$closureUid = new AuthCheck(
    $mwAuth,
    new MiddlewareConfig(['user_id' => static fn (\think\Request $r): int => 7, 'rule' => static fn (): string => 'admin/user/index']),
    $mwCache,
    new App('admin'),
    new VerifyResponseFactory()
);
$check($closureUid->handle(new VerifyRequest('admin'), $next) === $allowed, '用户 ID 与规则名闭包应生效');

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
