<?php

declare(strict_types=1);

use Initearth\ThinkAuth\enum\AuthErrorCode;
use Initearth\ThinkResponse\enums\ResponseStatus;

it('derives HTTP status and response status from six-digit codes', function (): void {
    expect(AuthErrorCode::Unauthorized->code())->toBe(401000)
        ->and(AuthErrorCode::Unauthorized->httpStatus())->toBe(401)
        ->and(AuthErrorCode::Unauthorized->status())->toBe(ResponseStatus::ERROR)
        ->and(AuthErrorCode::Forbidden->httpStatus())->toBe(403)
        ->and(AuthErrorCode::ConfigInvalid->httpStatus())->toBe(500)
        ->and(AuthErrorCode::ConfigInvalid->status())->toBe(ResponseStatus::FAIL)
        ->and(AuthErrorCode::Forbidden->isSuccess())->toBeFalse();
});

it('provides built-in messages keyed by case name', function (): void {
    expect(AuthErrorCode::defaultMessages())->toBe([
        'Unauthorized'   => '未登录或登录已过期',
        'Forbidden'      => '没有访问权限',
        'RuleDenied'     => '规则未授权',
        'RoleDenied'     => '角色未授权',
        'ConfigInvalid'  => '认证配置无效',
        'StorageFailure' => '权限数据读取失败',
    ]);
});
