<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\adapter\think;

use Closure;
use Initearth\ThinkAuth\config\MiddlewareConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\enum\AppDecision;
use Initearth\ThinkAuth\Auth;
use Initearth\ThinkAuth\auth\AuthContext;
use think\App;
use think\Request;
use think\Response;

/**
 * 认证中间件。
 *
 * 全部依赖走构造函数；每个 handle() 创建独立 AuthContext，
 * 请求结束后随局部变量回收，不污染常驻单例。
 */
final class AuthCheck
{
    public function __construct(
        private readonly Auth $auth,
        private readonly MiddlewareConfig $config,
        private readonly AuthCache $cache,
        private readonly App $app,
        private readonly ResponseFactory $responses,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $context = new AuthContext();

        return match ($this->config->decisionFor($this->resolveAppName($request))) {
            AppDecision::Deny      => $this->deny($request),
            AppDecision::Skip      => $next($request),
            AppDecision::Authorize => $this->authorize($request, $next, $context),
        };
    }

    private function authorize(Request $request, Closure $next, AuthContext $context): Response
    {
        $rule = $this->resolveRule($request);

        if ($this->config->isAllowed($rule)) {
            return $next($request);
        }

        $uid = $this->resolveUserId($request);

        if ($uid > 0 && $this->auth->check($rule, $uid, context: $context)) {
            return $next($request);
        }

        return $this->deny($request);
    }

    /**
     * 优先取多应用包写入的 Request::app，其次取 Http::getName()。
     */
    private function resolveAppName(Request $request): string
    {
        $name = $request->app ?? null;

        if (is_string($name) && $name !== '') {
            return strtolower($name);
        }

        try {
            $httpName = $this->app->http->getName();

            if ($httpName !== '') {
                return strtolower($httpName);
            }
        } catch (\Throwable) {
            // 非多应用场景忽略
        }

        return '';
    }

    private function resolveRule(Request $request): string
    {
        $resolver = $this->config->ruleResolver;

        return strtolower(trim($resolver instanceof Closure
            ? (string) $resolver($request)
            : $request->controller() . '/' . $request->action()));
    }

    /**
     * 用户 ID 来自闭包或可信缓存键，绝不读取请求参数。
     */
    private function resolveUserId(Request $request): int
    {
        $source = $this->config->userIdSource;

        if ($source === null) {
            return 0;
        }

        $value = $source instanceof Closure
            ? $source($request)
            : ($source === '' ? null : $this->cache->value($source));

        return match (true) {
            is_bool($value), is_float($value), is_int($value), is_string($value) => (int) $value,
            default                                                             => 0,
        };
    }

    private function deny(Request $request): Response
    {
        $resolver = $this->config->denyResolver;

        return $resolver instanceof Closure
            ? $this->responses->create($resolver, $request)
            : $this->responses->forbidden('');
    }
}
