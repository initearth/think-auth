<?php

declare(strict_types=1);

namespace Initearth\auth\middleware;

use Closure;
use think\facade\Cache;
use think\Request;
use think\Response;
use Initearth\auth\service\Auth;

/**
 * 认证中间件。
 *
 * 默认规则名为 {控制器}/{方法}，用户 ID 来自配置的可信来源。
 * 白名单支持完整匹配与前缀通配；apps 配置可限定只鉴权指定应用。
 */
class AuthCheck
{
    protected Auth $auth;

    /** @var array<string, mixed> */
    protected array $config;

    /**
     * @param array<string, mixed> $config auth.middleware 配置
     */
    public function __construct(Auth $auth, array $config = [])
    {
        $this->auth   = $auth;
        $this->config = $config;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $decision = $this->decideApp($this->resolveAppName($request));

        if ($decision === 'deny') {
            return $this->deny($request);
        }

        if ($decision === 'skip') {
            return $next($request);
        }

        $rule = $this->resolveRule($request);

        if ($this->isAllowed($rule)) {
            return $next($request);
        }

        $uid = $this->resolveUserId($request);

        if ($uid > 0 && $this->auth->check($rule, $uid)) {
            return $next($request);
        }

        return $this->deny($request);
    }

    /**
     * 判断应用是否需要鉴权。
     *
     * apps 为空或含 * 时全部鉴权；配置列表后只鉴权列表中的应用，其余放行。
     *
     * @param array<int, mixed> $apps
     */
    protected function isAppAllowed(string $appName, array $apps): bool
    {
        if ($apps === [] || in_array('*', $apps, true)) {
            return true;
        }

        if ($appName === '') {
            return false;
        }

        $normalized = array_map('strtolower', array_filter($apps, 'is_string'));

        return in_array($appName, $normalized, true);
    }

    /**
     * 应用鉴权决策：auth 需要鉴权，skip 直接放行，deny 拒绝访问。
     *
     * 配置了 apps 但无法解析应用名时，按 fail_closed 决定：默认拒绝，
     * 避免多应用配置失效导致受保护路由全部放行。
     */
    protected function decideApp(string $appName): string
    {
        $apps = (array) ($this->config['apps'] ?? []);

        if ($apps === [] || in_array('*', $apps, true)) {
            return 'auth';
        }

        if ($appName === '') {
            return ($this->config['fail_closed'] ?? true) ? 'deny' : 'skip';
        }

        return $this->isAppAllowed($appName, $apps) ? 'auth' : 'skip';
    }

    /**
     * 获取当前应用名，适配多应用模式。
     *
     * 依次尝试 Request::app 属性（think-multi-app 写入）与 Http::getName()，
     * 抽离以便测试时替换。
     */
    protected function resolveAppName(Request $request): string
    {
        $name = $request->app ?? null;

        if (is_string($name) && $name !== '') {
            return strtolower($name);
        }

        try {
            $http = app('http');

            if (is_object($http) && method_exists($http, 'getName')) {
                $name = $http->getName();

                if (is_string($name) && $name !== '') {
                    return strtolower($name);
                }
            }
        } catch (\Throwable $e) {
            // 非多应用场景忽略
        }

        return '';
    }

    /**
     * 生成待校验的规则名。
     */
    protected function resolveRule(Request $request): string
    {
        $resolver = $this->config['rule'] ?? null;

        if ($resolver instanceof Closure) {
            return strtolower(trim((string) $resolver($request)));
        }

        return strtolower(trim($request->controller() . '/' . $request->action()));
    }

    /**
     * 白名单判断，支持 * 与前缀通配。
     */
    protected function isAllowed(string $rule): bool
    {
        foreach ((array) ($this->config['allow'] ?? []) as $allow) {
            $allow = strtolower(trim((string) $allow));

            if ($allow === '') {
                continue;
            }

            if ($allow === '*') {
                return true;
            }

            if ($allow === $rule) {
                return true;
            }

            if (str_ends_with($allow, '*') && str_starts_with($rule, rtrim($allow, '*'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * 获取用户 ID。
     *
     * user_id 为闭包时调用闭包；为字符串时作为 Cache 键名。
     * 不从请求参数读取，避免客户端伪造用户 ID。
     */
    protected function resolveUserId(Request $request): int
    {
        $source = $this->config['user_id'] ?? 'uid';

        if ($source instanceof Closure) {
            return (int) $source($request);
        }

        return $this->resolveUserIdFromCache($source);
    }

    /**
     * 按配置的键名从 Cache 读取用户 ID
     */
    protected function resolveUserIdFromCache(mixed $source): int
    {
        if (is_string($source) && $source !== '') {
            return (int) $this->cacheGet($source, 0);
        }

        return 0;
    }

    /**
     * 读取缓存值，抽离以便测试时替换
     */
    protected function cacheGet(string $key, mixed $default = null): mixed
    {
        return Cache::get($key, $default);
    }

    /**
     * 未授权响应。
     */
    protected function deny(Request $request): Response
    {
        $deny = $this->config['deny'] ?? null;

        if ($deny instanceof Closure) {
            return $deny($request);
        }

        return response('403 未授权访问', 403);
    }
}
