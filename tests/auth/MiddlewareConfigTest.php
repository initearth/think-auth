<?php

declare(strict_types=1);

use Initearth\ThinkAuth\config\MiddlewareConfig;
use Initearth\ThinkAuth\enum\AppDecision;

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

it('normalizes boolean strings for fail_closed', function (): void {
    foreach (['TRUE', 'On', 'YES', '1'] as $value) {
        expect((new MiddlewareConfig(['fail_closed' => $value]))->failClosed)->toBeTrue();
    }

    foreach (['FALSE', 'Off', 'NO', '0', ''] as $value) {
        expect((new MiddlewareConfig(['fail_closed' => $value]))->failClosed)->toBeFalse();
    }

    expect((new MiddlewareConfig(['fail_closed' => 'unknown']))->failClosed)->toBeTrue();
});

it('defaults the user id source to null', function (): void {
    expect((new MiddlewareConfig())->userIdSource)->toBeNull()
        ->and((new MiddlewareConfig(['user_id' => null]))->userIdSource)->toBeNull();
});

it('authorizes every application when middleware apps are empty', function (): void {
    $config = new MiddlewareConfig(['allow' => ['*']]);

    expect($config->decisionFor('api'))->toBe(AppDecision::Authorize)
        ->and($config->isAllowed('anything'))->toBeTrue();
});
