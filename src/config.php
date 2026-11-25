<?php

declare(strict_types=1);

return [
    // 权限认证总开关：1 开启，0 关闭。关闭后 check() 一律返回 true
    'auth_on'   => 1,

    // 认证方式：1 实时认证，每次认证都查询数据库，权限变更即时生效；
    // 2 登录认证，认证结果在首次查询后写入 Cache，需调用 Auth::clearCache() 才会刷新
    'auth_type' => 1,

    // 用户表名（不含数据库前缀），用于读取用户字段并解析规则 condition 中的 {字段名}
    // 例如用户表为 think_member 时，此处填写 member
    'auth_user' => 'member',

    // 用户表主键字段名，用于按 uid 读取用户数据
    'auth_user_pk' => 'id',

    // 超级管理员用户 ID 列表：这些用户直接通过 check() 权限检查，无需分配规则
    'auth_super_admins' => [],

    // 鉴权缓存键前缀：多应用或多租户场景设为不同值，避免 uid 相同时缓存串号
    'auth_cache_prefix' => '',

    // 鉴权缓存有效期（秒）：0 表示不过期；建议大于 0 作为缓存失效的兜底
    'auth_cache_ttl' => 0,

    // 认证中间件配置
    'middleware' => [
        // 只鉴权指定应用（多应用模式）：留空或 ['*'] 表示所有应用都鉴权
        // 例如 ['admin', 'backend'] 只对这些应用生效，其他应用直接放行
        'apps' => [],

        // 配置了 apps 但无法解析应用名时的行为：true 拒绝访问（默认），false 放行
        'fail_closed' => true,

        // 无需认证的规则白名单，支持完整匹配与前缀通配，例如 user/login、user/*
        'allow' => [],

        // 用户 ID 来源：推荐用闭包从项目可信来源返回，如 fn(Request $request): int
        // 字符串则作为 Cache 键名读取；不从请求参数读取，避免客户端伪造
        'user_id' => 'uid',

        // 规则名生成闭包 fn(Request $request): string，留空使用 {控制器}/{方法}
        'rule' => null,

        // 未授权响应闭包 fn(Request $request): Response，留空返回 403 文本
        'deny' => null,
    ],
];