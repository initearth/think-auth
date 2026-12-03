<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

/**
 * 认证类型：决定规则列表是实时查询还是写入共享缓存。
 */
enum AuthType: int
{
    case Realtime = 1;
    case Cached   = 2;

    /**
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|null $value
     */
    public static function fromConfig(bool|float|int|string|array|null $value): self
    {
        return match ($value) {
            self::Cached->value, (string) self::Cached->value => self::Cached,
            default                                           => self::Realtime,
        };
    }

    public function usesCache(): bool
    {
        return $this === self::Cached;
    }
}
