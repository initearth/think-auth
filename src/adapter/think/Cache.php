<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\adapter\think;

use Initearth\ThinkAuth\contract\AuthCache;
use think\Cache as ThinkCache;

/**
 * AuthCache 的 ThinkPHP 实现。
 *
 * 框架 Cache 的 get() 返回非类型化值，这里在边界处收敛为精确类型，
 * 让业务层彻底摆脱静态门面与 untyped 数据。
 */
final class Cache implements AuthCache
{
    public function __construct(private readonly ThinkCache $cache)
    {
    }

    public function ruleList(string $key): ?array
    {
        $value = $this->cache->get($key, null);

        if (!is_array($value)) {
            return null;
        }

        $rules = [];

        foreach ($value as $rule) {
            if (is_string($rule)) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    public function hasRuleList(string $key): bool
    {
        return $this->cache->has($key);
    }

    public function putRuleList(string $key, array $rules, int $ttl): void
    {
        $this->cache->set($key, $rules, $ttl > 0 ? $ttl : null);
    }

    public function keyIndex(string $key): array
    {
        $value = $this->cache->get($key, []);

        if (!is_array($value)) {
            return [];
        }

        $keys = [];

        foreach ($value as $item) {
            if (is_string($item)) {
                $keys[] = $item;
            }
        }

        return $keys;
    }

    public function putKeyIndex(string $key, array $keys): void
    {
        $this->cache->set($key, $keys, null);
    }

    public function forget(string $key): void
    {
        $this->cache->delete($key);
    }

    public function value(string $key): bool|float|int|string|null
    {
        $value = $this->cache->get($key, null);

        return match (true) {
            is_bool($value), is_float($value), is_int($value), is_string($value) => $value,
            default                                                             => null,
        };
    }
}
