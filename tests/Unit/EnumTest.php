<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Enum\AuthErrorCode;
use Initearth\ThinkAuth\Enum\AuthType;
use Initearth\ThinkAuth\Enum\CheckMode;
use Initearth\ThinkAuth\Enum\RuleRelation;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;

it('exposes enhanced enum semantics for auth enums', function (): void {
    expect(AuthType::values())->toBe([1, 2])
        ->and(AuthType::names())->toBe(['Realtime', 'Cached'])
        ->and(AuthType::tryFromValue(2))->toBe(AuthType::Cached)
        ->and(AuthType::hasValue('2'))->toBeFalse()
        ->and(AuthType::fromConfig('cached'))->toBe(AuthType::Cached)
        ->and(AuthType::fromConfig('2'))->toBe(AuthType::Realtime)
        ->and(CheckMode::fromConfig(' NODE '))->toBe(CheckMode::Node)
        ->and(RuleRelation::fromConfig('AND'))->toBe(RuleRelation::All);
});

it('describes auth error codes through think-enum', function (): void {
    $provider = new class () implements TranslationProvider {
        public function translate(string $key): ?string
        {
            return str_contains($key, '403001') ? '无访问权限' : null;
        }

        public function cacheKey(): string
        {
            return 'test-auth';
        }

        public function identity(): string
        {
            return self::class;
        }
    };

    $resolver = new EnumDescriptionResolver($provider, new DescriptionCache());

    expect(AuthErrorCode::Forbidden->responseDescription($resolver))->toBe('无访问权限')
        ->and(AuthErrorCode::IdentityMissing->describe($resolver))->toBe('未获取到有效登录身份');
});
