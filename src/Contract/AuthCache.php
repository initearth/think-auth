<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Contract;

/**
 * 鉴权缓存契约。
 *
 * 实现者可自由选择 Redis、Swoole Table 或文件驱动；
 * 所有读写都经过本接口，避免服务层依赖任何静态门面。
 */
interface AuthCache
{
    /**
     * 读取规则列表。返回 null 表示未命中；结构损坏时同样视为未命中。
     *
     * @return list<string>|null
     */
    public function ruleList(string $key): ?array;

    public function hasRuleList(string $key): bool;

    /**
     * @param list<string> $rules
     */
    public function putRuleList(string $key, array $rules, int $ttl): void;

    /**
     * @return list<string>
     */
    public function keyIndex(string $key): array;

    /**
     * @param list<string> $keys
     */
    public function putKeyIndex(string $key, array $keys): void;

    public function forget(string $key): void;

    /**
     * 读取任意标量值，供中间件从可信缓存键获取登录用户 ID。
     */
    public function value(string $key): bool|float|int|string|null;
}
