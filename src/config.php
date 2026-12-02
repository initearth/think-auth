<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Adapter\Jwt\JwtIdentityResolver;

/**
 * think-auth 默认配置。
 *
 * 由 extra.think.config 声明，宿主执行 `php think vendor:publish` 后
 * 复制为 config/auth.php；服务注册时与宿主配置递归合并。
 *
 * @return array<string, bool|int|string|array<int|string, bool|int|string|null>>
 */
return [
    'auth_on'           => 1,
    'auth_type'         => 1,
    'auth_user'         => 'member',
    'auth_user_pk'      => 'id',
    'auth_super_admins' => [],
    'auth_cache_prefix' => '',
    'auth_cache_ttl'    => 0,

    'middleware' => [
        'apps'                      => [],
        'fail_closed'               => true,
        'allow'                     => [],
        'identity'                  => JwtIdentityResolver::class,
        'identity_claim'            => 'user_id',
        'identity_subject_fallback' => false,
        'rule'                      => null,
        'deny'                      => null,
    ],
];
