<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

use Initearth\ThinkAuth\contract\ResponseCode;
use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\support\EnumEnhance;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\value\Code as ResponseCodeSupport;

enum AuthErrorCode: int implements ResponseCode, EnhancedEnum, DescribedEnum
{
    use EnumEnhance;

    case Unauthorized   = 401000;
    case Forbidden      = 403000;
    case RuleDenied     = 403001;
    case RoleDenied     = 403002;
    case ConfigInvalid  = 500100;
    case StorageFailure = 500101;

    public function code(): int
    {
        return $this->value;
    }

    public function httpStatus(): int
    {
        return ResponseCodeSupport::httpStatus($this);
    }

    public function status(): ResponseStatus
    {
        return ResponseCodeSupport::status($this);
    }

    public function isSuccess(): bool
    {
        return $this->status() === ResponseStatus::SUCCESS;
    }

    public function responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        return $labels->tryLabel($this, $locale);
    }

    /**
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        if ($group !== EnhancedEnum::DEFAULT_GROUP) {
            return [];
        }

        $messages = [];

        foreach (self::messages() as $code => $message) {
            $messages[self::from($code)->name] = $message;
        }

        return $messages;
    }

    /**
     * 内置兜底文案，应用可通过 enums 语言包覆盖。
     *
     * @return array<int, string>
     */
    public static function messages(): array
    {
        return [
            self::Unauthorized->value   => '未登录或登录已过期',
            self::Forbidden->value      => '没有访问权限',
            self::RuleDenied->value     => '规则未授权',
            self::RoleDenied->value     => '角色未授权',
            self::ConfigInvalid->value  => '认证配置无效',
            self::StorageFailure->value => '权限数据读取失败',
        ];
    }
}
