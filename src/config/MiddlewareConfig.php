<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\config;

use Closure;
use Initearth\ThinkAuth\enum\AppDecision;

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
    public private(set) Closure|string|null $userIdSource;
    public private(set) ?Closure $ruleResolver;
    public private(set) ?Closure $denyResolver;

    /**
     * @param array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null> $config
     */
    public function __construct(array $config = [])
    {
        $apps         = $config['apps'] ?? [];
        $allow        = $config['allow'] ?? [];
        $source       = $config['user_id'] ?? null;
        $ruleResolver = $config['rule'] ?? null;
        $denyResolver = $config['deny'] ?? null;

        $this->apps         = self::stringList($apps);
        $this->allow        = self::stringList($allow);
        $this->failClosed   = self::boolValue($config['fail_closed'] ?? true, true);
        $this->userIdSource = match (true) {
            $source instanceof Closure, $source === null => $source,
            default => self::stringValue($source),
        };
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
     * 只识别明确的布尔表示；其他类型或未知字符串回退默认值。
     *
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|Closure|null $value
     */
    private static function boolValue(bool|float|int|string|array|Closure|null $value, bool $default): bool
    {
        return match (true) {
            $value === true, $value === 1, $value === '1' => true,
            $value === false, $value === 0 => false,
            is_string($value) => match (strtolower($value)) {
                'true', 'on', 'yes' => true,
                '0', 'false', 'off', 'no', '' => false,
                default => $default,
            },
            default => $default,
        };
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
