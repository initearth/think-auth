<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Enum;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

/**
 * 中间件对当前应用做出的鉴权决策。
 */
enum AppDecision: string implements EnhancedEnum
{
    use EnumEnhance;

    case Authorize = 'auth';
    case Skip      = 'skip';
    case Deny      = 'deny';

    /**
     * @return array<int|string, string>
     */
    protected static function defaultMessages(string $localizationGroup): array
    {
        return [
            self::Authorize->value => '执行鉴权',
            self::Skip->value      => '跳过鉴权',
            self::Deny->value      => '拒绝访问',
        ];
    }
}
