<?php

declare(strict_types=1);

use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\enum\AuthType;

it('normalizes typed auth configuration', function (): void {
    $config = new AuthConfig([
        'auth_on'           => 0,
        'auth_type'         => 2,
        'auth_user'         => 42,
        'auth_user_pk'      => 'uuid',
        'auth_role'         => ' admin_role ',
        'auth_rule'         => '',
        'auth_role_user'    => ['invalid'],
        'auth_role_rule'    => 'admin_role_rule',
        'auth_super_admins' => ['7', 9, 'x', '-3', 0],
        'auth_cache_prefix' => ' tenant__',
        'auth_cache_ttl'    => -5,
    ]);

    expect($config->enabled)->toBeFalse()
        ->and($config->type)->toBe(AuthType::Cached)
        ->and($config->userTable)->toBe('42')
        ->and($config->userPrimaryKey)->toBe('uuid')
        ->and($config->roleTable)->toBe('admin_role')
        ->and($config->ruleTable)->toBe('auth_rule')
        ->and($config->roleUserTable)->toBe('auth_role_user')
        ->and($config->roleRuleTable)->toBe('admin_role_rule')
        ->and($config->superAdmins)->toBe([7, 9])
        ->and($config->cachePrefix)->toBe('tenant')
        ->and($config->cacheKeyBase)->toBe('tenant')
        ->and($config->cacheTtl)->toBe(0)
        ->and($config->isSuperAdmin(9))->toBeTrue()
        ->and($config->isSuperAdmin(8))->toBeFalse()
        ->and($config->isSuperAdmin(0))->toBeFalse();
});

it('normalizes boolean strings for auth_on', function (): void {
    foreach (['TRUE', 'On', 'YES', '1'] as $value) {
        expect((new AuthConfig(['auth_on' => $value]))->enabled)->toBeTrue();
    }

    foreach (['FALSE', 'Off', 'NO', '0', ''] as $value) {
        expect((new AuthConfig(['auth_on' => $value]))->enabled)->toBeFalse();
    }

    expect((new AuthConfig(['auth_on' => 'unknown']))->enabled)->toBeTrue();
});

it('uses safe auth configuration defaults', function (): void {
    $config = new AuthConfig();

    expect($config->enabled)->toBeTrue()
        ->and($config->type)->toBe(AuthType::Realtime)
        ->and($config->userTable)->toBe('auth_user')
        ->and($config->userPrimaryKey)->toBe('id')
        ->and($config->roleTable)->toBe('auth_role')
        ->and($config->ruleTable)->toBe('auth_rule')
        ->and($config->roleUserTable)->toBe('auth_role_user')
        ->and($config->roleRuleTable)->toBe('auth_role_rule')
        ->and($config->superAdmins)->toBe([])
        ->and($config->cachePrefix)->toBe('')
        ->and($config->cacheTtl)->toBe(0);
});
