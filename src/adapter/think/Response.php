<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\adapter\think;

use Closure;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\enum\AuthErrorCode;
use Initearth\ThinkResponse\Response as ThinkResponseService;
use think\Request;
use think\Response as ThinkResponse;

final readonly class Response implements ResponseFactory
{
    public function __construct(private ThinkResponseService $response)
    {
    }

    /**
     * @param Closure(Request): object $factory
     */
    public function create(Closure $factory, Request $request): ThinkResponse
    {
        $response = $factory($request);

        // 用户闭包返回值在边界处收敛，避免非 Response 值流向框架。
        return $response instanceof ThinkResponse
            ? $response
            : $this->forbidden('');
    }

    public function forbidden(string $message): ThinkResponse
    {
        $message = $message !== ''
            ? $message
            : AuthErrorCode::messages()[AuthErrorCode::Forbidden->value];

        return $this->response->error(null, $message, AuthErrorCode::Forbidden);
    }
}
