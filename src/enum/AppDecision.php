<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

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
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'Authorize' => '执行鉴权',
            'Skip'      => '跳过鉴权',
            'Deny'      => '拒绝访问',
        ] : [];
    }
}
