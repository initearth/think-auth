<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

/**
 * 认证类型：决定规则列表是实时查询还是写入共享缓存。
 */
enum AuthType: int implements EnhancedEnum
{
    use EnumEnhance;

    case Realtime = 1;
    case Cached   = 2;

    /**
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'Realtime' => '实时查询',
            'Cached'   => '缓存查询',
        ] : [];
    }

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
