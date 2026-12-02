<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Enum;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

/**
 * 认证类型：决定规则列表是实时查询还是写入共享缓存。
 */
enum AuthType: int implements EnhancedEnum
{
    use EnumEnhance;

    case Realtime = 1;
    case Cached   = 2;

    /**
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|null $value
     */
    public static function fromConfig(bool|float|int|string|array|null $value): self
    {
        return match (true) {
            is_int($value)    => self::tryFromValue($value) ?? self::Realtime,
            is_string($value) => self::tryFromName(ucfirst(strtolower(trim($value)))) ?? self::Realtime,
            default           => self::Realtime,
        };
    }

    public function usesCache(): bool
    {
        return $this === self::Cached;
    }

    /**
     * @return array<int|string, string>
     */
    protected static function defaultMessages(string $localizationGroup): array
    {
        return [
            self::Realtime->value => '实时认证',
            self::Cached->value   => '缓存认证',
        ];
    }
}
