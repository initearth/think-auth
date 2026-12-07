<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\adapter\thinkresponse;

use Closure;
use Initearth\ThinkAuth\contract\ResponseFactory as AuthResponseFactory;
use Initearth\ThinkResponse\enums\ResponseCode;
use Initearth\ThinkResponse\Response as ThinkResponseService;
use think\Request;
use think\Response;

/**
 * 可选的 think-response 桥接：把认证拒绝响应渲染为统一 403 业务响应。
 *
 * 该类只在宿主安装 think-response 后按需绑定，不进入默认容器配置。
 */
final readonly class ResponseFactory implements AuthResponseFactory
{
    public function __construct(private ThinkResponseService $response)
    {
    }

    public function create(Closure $factory, Request $request): Response
    {
        $created = $factory($request);

        return $created instanceof Response
            ? $created
            : $this->forbidden('403 未授权访问');
    }

    public function forbidden(string $message): Response
    {
        return $this->response->error(null, $message, ResponseCode::FORBIDDEN);
    }
}
