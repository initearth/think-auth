<?php

declare(strict_types=1);

/**
 * think-auth 默认配置。
 *
 * 由 extra.think.config 声明，宿主执行 `php think vendor:publish` 后
 * 复制为 config/auth.php；服务注册时也会与宿主配置做递归合并。
 *
 * @return array<string, bool|int|string|array<int|string, bool|int|string|null>>
 */
return [
    // 权限认证总开关：1 开启，0 关闭。关闭后 check() 一律返回 true
    'auth_on' => 1,

    // 认证方式：1 实时查询数据库；2 首次查询后写入 Cache，
    // 权限变更后需调用 $auth->clearCache($uid) 或门面 Auth::clearCache($uid)
    'auth_type' => 1,

    // 用户表名（不含数据库前缀），默认由 auth:install 创建；可改为宿主已有用户表
    'auth_user' => 'auth_user',

    // 用户表主键字段名，用于按 uid 读取用户数据
    'auth_user_pk' => 'id',

    // RBAC 表名（不含数据库前缀）：同一系统可配置多套权限体系，
    // 例如管理员使用 admin_*，会员使用 member_*
    'auth_role'      => 'auth_role',
    'auth_rule'      => 'auth_rule',
    'auth_role_user' => 'auth_role_user',
    'auth_role_rule' => 'auth_role_rule',

    // 超级管理员 UID 列表：这些用户直接通过 check()，无需分配规则
    'auth_super_admins' => [],

    // 鉴权缓存键前缀：多应用/多租户设为不同值，避免 uid 相同时缓存串号
    'auth_cache_prefix' => '',

    // 鉴权缓存有效期（秒）：0 表示由缓存驱动决定；建议设正数作为失效兜底
    'auth_cache_ttl' => 0,

    // 认证中间件配置
    'middleware' => [
        // 只鉴权指定应用（多应用模式）：留空或 ['*'] 表示全部应用
        'apps' => [],

        // 配置了 apps 但无法解析应用名时：true 拒绝访问，false 放行
        'fail_closed' => true,

        // 无需认证的规则白名单，支持完整匹配与前缀通配，如 user/login、user/*
        'allow' => [],

        // 用户 ID 来源：必须显式配置为闭包（从可信登录态返回 fn(Request $request): int）
        // 或带命名空间的缓存键名；不从请求参数读取，避免伪造；留空视为无登录用户
        'user_id' => null,

        // 规则名生成闭包 fn(Request $request): string，留空使用 {控制器}/{方法}
        'rule' => null,

        // 未授权响应闭包 fn(Request $request): Response，留空返回 403000 统一业务响应
        'deny' => null,
    ],
];
