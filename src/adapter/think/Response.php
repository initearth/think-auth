<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\adapter\think;

use Closure;
use Initearth\ThinkAuth\contract\ResponseFactory;
use think\Request;
use think\Response as ThinkResponse;

final class Response implements ResponseFactory
{
    /**
     * @param Closure(Request): object $factory
     */
    public function create(Closure $factory, Request $request): ThinkResponse
    {
        $response = $factory($request);

        // 用户闭包返回值在边界处收敛，避免非 Response 值流向框架。
        return $response instanceof ThinkResponse
            ? $response
            : ThinkResponse::create('403 未授权访问', 'html', 403);
    }

    public function forbidden(string $message): ThinkResponse
    {
        return ThinkResponse::create($message, 'html', 403);
    }
}
