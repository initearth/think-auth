<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Value;

use JsonSerializable;
use Stringable;

/**
 * 规则名值对象。
 *
 * node / params / value 三个属性钩子取代 getNode()、getParams()、toString() 样板；
 * 构造后不可变，可在请求之间安全共享。
 */
final class RuleName implements Stringable, JsonSerializable
{
    /**
     * @var array{0: string, 1: array<string, AuthParam>}
     */
    private array $parts;

    public string $node {
        get => $this->parts[0];
    }

    /**
     * @var array<string, AuthParam>
     */
    public array $params {
        get => $this->parts[1];
    }

    public string $value {
        get => $this->parts[0] . ($this->parts[1] === [] ? '' : '?' . http_build_query($this->parts[1]));
    }

    public function __construct(string $rule)
    {
        $rule = strtolower(trim($rule));
        $pos  = strpos($rule, '?');

        if ($pos === false) {
            $this->parts = [$rule, []];

            return;
        }

        $parsed = [];
        parse_str(substr($rule, $pos + 1), $parsed);

        /** @var array<int|string, AuthParamInput> $params */
        $params = $parsed;

        $this->parts = [substr($rule, 0, $pos), self::lowercase($params)];
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * @param array<int|string, AuthParamInput> $data
     *
     * @return array<string, AuthParam>
     */
    private static function lowercase(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $key = strtolower((string) $key);

            $result[$key] = match (true) {
                is_array($value)  => self::lowercaseNested($value),
                is_string($value) => strtolower($value),
                default           => $value,
            };
        }

        return $result;
    }

    /**
     * @param array<int|string, AuthScalar|array<int|string, AuthScalar>> $data
     *
     * @return array<string, AuthScalar>
     */
    private static function lowercaseNested(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $result[strtolower((string) $key)] = match (true) {
                is_string($value) => strtolower($value),
                is_scalar($value), $value === null => $value,
                default => null,
            };
        }

        return $result;
    }
}
