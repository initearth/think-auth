<?php

declare(strict_types=1);

use Initearth\auth\config\AuthConfig;
use Initearth\auth\config\MiddlewareConfig;
use Initearth\auth\enum\AppDecision;
use Initearth\auth\enum\AuthType;

it('normalizes typed auth configuration', function (): void {
    $config = new AuthConfig([
        'auth_on'           => 0,
        'auth_type'         => 2,
        'auth_user'         => 42,
        'auth_user_pk'      => 'uuid',
        'auth_super_admins' => ['7', 9, 'x'],
        'auth_cache_prefix' => ' tenant__',
        'auth_cache_ttl'    => -5,
    ]);

    expect($config->enabled)->toBeFalse()
        ->and($config->type)->toBe(AuthType::Cached)
        ->and($config->userTable)->toBe('42')
        ->and($config->userPrimaryKey)->toBe('uuid')
        ->and($config->superAdmins)->toBe([7, 9, 0])
        ->and($config->cachePrefix)->toBe('tenant')
        ->and($config->cacheKeyBase)->toBe('tenant')
        ->and($config->cacheTtl)->toBe(0)
        ->and($config->isSuperAdmin(9))->toBeTrue()
        ->and($config->isSuperAdmin(8))->toBeFalse();
});

it('uses safe auth configuration defaults', function (): void {
    $config = new AuthConfig();

    expect($config->enabled)->toBeTrue()
        ->and($config->type)->toBe(AuthType::Realtime)
        ->and($config->userTable)->toBe('member')
        ->and($config->userPrimaryKey)->toBe('id')
        ->and($config->superAdmins)->toBe([])
        ->and($config->cachePrefix)->toBe('')
        ->and($config->cacheTtl)->toBe(0);
});

it('normalizes middleware lists and decisions', function (): void {
    $config = new MiddlewareConfig([
        'apps'        => [' Admin ', 'web', 42, null],
        'allow'       => ['User/Login', 'report/*', false],
        'fail_closed' => 0,
        'user_id'     => 'session_uid',
        'rule'        => static fn (): string => 'custom/rule',
        'deny'        => null,
    ]);

    expect($config->apps)->toBe(['admin', 'web'])
        ->and($config->allow)->toBe(['user/login', 'report/*'])
        ->and($config->failClosed)->toBeFalse()
        ->and($config->userIdSource)->toBe('session_uid')
        ->and($config->ruleResolver)->toBeInstanceOf(Closure::class)
        ->and($config->denyResolver)->toBeNull()
        ->and($config->decisionFor('admin'))->toBe(AppDecision::Authorize)
        ->and($config->decisionFor('other'))->toBe(AppDecision::Skip)
        ->and($config->decisionFor(''))->toBe(AppDecision::Skip)
        ->and($config->isAllowed('user/login'))->toBeTrue()
        ->and($config->isAllowed('report/daily'))->toBeTrue()
        ->and($config->isAllowed('secret'))->toBeFalse();
});

it('authorizes every application when middleware apps are empty', function (): void {
    $config = new MiddlewareConfig(['allow' => ['*']]);

    expect($config->decisionFor('api'))->toBe(AppDecision::Authorize)
        ->and($config->isAllowed('anything'))->toBeTrue();
});
