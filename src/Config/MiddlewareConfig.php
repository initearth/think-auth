<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Config;

use Closure;
use Initearth\ThinkAuth\Adapter\Jwt\JwtIdentityResolver;
use Initearth\ThinkAuth\Contract\IdentityResolver;
use Initearth\ThinkAuth\Enum\AppDecision;

/**
 * 中间件配置：构造时完成类型收敛。
 */
final class MiddlewareConfig
{
    /** @var list<string> */
    public private(set) array $apps;

    /** @var list<string> */
    public private(set) array $allow;

    public private(set) bool $failClosed;

    /** @var class-string<IdentityResolver> */
    public private(set) string $identity;

    public private(set) string $identityClaim;
    public private(set) bool $identitySubjectFallback;
    public private(set) ?Closure $ruleResolver;
    public private(set) ?Closure $denyResolver;

    /**
     * @param array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null> $config
     */
    public function __construct(array $config = [])
    {
        $apps      = $config['apps'] ?? [];
        $allow     = $config['allow'] ?? [];
        $identity  = self::stringValue($config['identity'] ?? JwtIdentityResolver::class);
        $claim     = self::stringValue($config['identity_claim'] ?? 'user_id');

        $this->apps       = self::stringList($apps);
        $this->allow      = self::stringList($allow);
        $this->failClosed = (bool) ($config['fail_closed'] ?? true);

        if ($identity === '' || !class_exists($identity) || !is_subclass_of($identity, IdentityResolver::class)) {
            $identity = JwtIdentityResolver::class;
        }

        /** @var class-string<IdentityResolver> $identity */
        $this->identity                = $identity;
        $this->identityClaim           = $claim === '' ? 'user_id' : $claim;
        $this->identitySubjectFallback = (bool) ($config['identity_subject_fallback'] ?? false);
        $this->ruleResolver            = ($config['rule'] ?? null) instanceof Closure ? $config['rule'] : null;
        $this->denyResolver            = ($config['deny'] ?? null) instanceof Closure ? $config['deny'] : null;
    }

    public function decisionFor(string $appName): AppDecision
    {
        if ($this->apps === [] || in_array('*', $this->apps, true)) {
            return AppDecision::Authorize;
        }

        if ($appName === '') {
            return $this->failClosed ? AppDecision::Deny : AppDecision::Skip;
        }

        return in_array($appName, $this->apps, true)
            ? AppDecision::Authorize
            : AppDecision::Skip;
    }

    public function isAllowed(string $rule): bool
    {
        foreach ($this->allow as $allowed) {
            if ($allowed === '*' || $allowed === $rule) {
                return true;
            }

            if (str_ends_with($allowed, '*') && str_starts_with($rule, rtrim($allowed, '*'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null $value
     *
     * @return list<string>
     */
    private static function stringList(bool|float|int|string|array|Closure|null $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $values = array_filter($value, static fn ($item): bool => is_string($item));

        return array_values(array_map(static fn (string $item): string => strtolower(trim($item)), $values));
    }

    /**
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null $value
     */
    private static function stringValue(bool|float|int|string|array|Closure|null $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
