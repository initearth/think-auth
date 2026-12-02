<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Enum;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;
use Initearth\ThinkResponse\Contracts\DescribedEnum;

/**
 * 认证业务码。
 */
enum AuthErrorCode: int implements EnhancedEnum, DescribedEnum
{
    use EnumEnhance;

    case IdentityMissing = 401101;
    case Forbidden       = 403001;

    public function responseDescription(
        EnumDescriptionResolver $descriptions,
        string $locale = 'enums'
    ): string {
        return $this->describe($descriptions, $locale);
    }

    /**
     * @return array<int|string, string>
     */
    protected static function defaultMessages(string $localizationGroup): array
    {
        return [
            self::IdentityMissing->value => '未获取到有效登录身份',
            self::Forbidden->value       => '没有访问权限',
        ];
    }
}
