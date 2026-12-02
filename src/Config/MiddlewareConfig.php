<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Config;

use Closure;
use Initearth\ThinkAuth\Enum\AppDecision;

/**
 * 中间件配置。闭包类型与标量类型在构造时一次性收敛，
 * 运行时不再出现未类型化分支。
 */
final class MiddlewareConfig
{
    /** @var list<string> */
    public private(set) array $apps;

    /** @var list<string> */
    public private(set) array $allow;

    public private(set) bool $failClosed;
    public private(set) Closure|string $userIdSource;
    public private(set) ?Closure $ruleResolver;
    public private(set) ?Closure $denyResolver;

    /**
     * @param array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null> $config
     */
    public function __construct(array $config = [])
    {
        $apps         = $config['apps'] ?? [];
        $allow        = $config['allow'] ?? [];
        $source       = $config['user_id'] ?? 'uid';
        $ruleResolver = $config['rule'] ?? null;
        $denyResolver = $config['deny'] ?? null;

        $this->apps         = self::stringList($apps);
        $this->allow        = self::stringList($allow);
        $this->failClosed   = (bool) ($config['fail_closed'] ?? true);
        $this->userIdSource = $source instanceof Closure ? $source : self::stringValue($source);
        $this->ruleResolver = $ruleResolver instanceof Closure ? $ruleResolver : null;
        $this->denyResolver = $denyResolver instanceof Closure ? $denyResolver : null;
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
        return is_scalar($value) ? (string) $value : '';
    }
}
