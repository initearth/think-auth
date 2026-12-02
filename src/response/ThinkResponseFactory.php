<?php

declare(strict_types=1);

namespace Initearth\auth\response;

use Closure;
use Initearth\auth\contract\ResponseFactory;
use think\Request;
use think\Response;

final class ThinkResponseFactory implements ResponseFactory
{
    /**
     * @param Closure(Request): object $factory
     */
    public function create(Closure $factory, Request $request): Response
    {
        $response = $factory($request);

        // 用户闭包返回值在边界处收敛，避免非 Response 值流向框架。
        return $response instanceof Response
            ? $response
            : Response::create('403 未授权访问', 'html', 403);
    }

    public function forbidden(string $message): Response
    {
        return Response::create($message, 'html', 403);
    }
}
