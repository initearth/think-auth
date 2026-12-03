<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\contract;

use Closure;
use think\Request;
use think\Response;

/**
 * 响应创建契约，避免中间件直接调用全局助手或静态工厂。
 */
interface ResponseFactory
{
    /**
     * @param Closure(Request): object $factory
     */
    public function create(Closure $factory, Request $request): Response;

    public function forbidden(string $message): Response;
}
