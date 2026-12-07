<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\auth;

/**
 * 条件表达式与参数匹配解析器。
 *
 * 纯函数式：不持有请求、缓存或数据库状态，可在协程间安全共享。
 */
final class ConditionParser
{
    /**
     * 把键名、字符串值与一层子数组的键名归一化为小写。
     *
     * @param array<int|string, AuthParamInput> $data
     *
     * @return array<string, AuthParam>
     */
    public function normalizeParams(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $key = strtolower((string) $key);

            $result[$key] = match (true) {
                is_array($value)  => self::normalizeNested($value),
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
    private static function normalizeNested(array $data): array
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

    /**
     * 请求参数是否覆盖规则要求的全部参数。
     *
     * @param array<string, AuthParamInput> $request
     * @param array<string, AuthParamInput> $param
     */
    public function matches(array $request, array $param): bool
    {
        foreach ($param as $key => $value) {
            if (!array_key_exists($key, $request)) {
                return false;
            }

            if (!$this->matchesValue($request[$key], $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param AuthParamInput $request
     * @param AuthParamInput $param
     */
    private function matchesValue(bool|float|int|string|array|null $request, bool|float|int|string|array|null $param): bool
    {
        if (is_array($request) || is_array($param)) {
            if (!is_array($request) || !is_array($param)) {
                return false;
            }

            foreach ($param as $key => $value) {
                $key = (string) $key;

                if (!array_key_exists($key, $request)) {
                    return false;
                }

                if (!$this->matchesValue($request[$key], $value)) {
                    return false;
                }
            }

            return true;
        }

        return (string) $request === (string) $param;
    }

    /**
     * 解析 {字段} 条件，支持 and / or 组合与括号分组。
     *
     * @param array<string, bool|float|int|string|null> $user
     */
    public function evaluate(string $condition, array $user): bool
    {
        $condition = trim($condition);

        if ($condition === '') {
            return false;
        }

        if ($this->isWrappedInParentheses($condition)) {
            return $this->evaluate(substr($condition, 1, -1), $user);
        }

        foreach ($this->splitCondition($condition, 'or') as $group) {
            $andParts = $this->splitCondition(trim($group), 'and');
            $matched  = $andParts !== [];

            foreach ($andParts as $part) {
                $part = trim($part);

                $ok = $this->isWrappedInParentheses($part)
                    ? $this->evaluate(substr($part, 1, -1), $user)
                    : $this->evaluateExpression($part, $user);

                if (!$ok) {
                    $matched = false;
                    break;
                }
            }

            if ($matched) {
                return true;
            }
        }

        return false;
    }

    public function compare(
        bool|float|int|string|null $left,
        string $operator,
        bool|float|int|string|null $right
    ): bool {
        if ($operator === '=' || $operator === '==') {
            return $this->equals($left, $right);
        }

        if ($operator === '!=' || $operator === '<>') {
            return !$this->equals($left, $right);
        }

        // null 与布尔值不参与大小比较
        if ($left === null || $right === null || is_bool($left) || is_bool($right)) {
            return false;
        }

        if (is_numeric($left) && is_numeric($right)) {
            $left  = (float) $left;
            $right = (float) $right;
        } else {
            $left  = (string) $left;
            $right = (string) $right;
        }

        return match ($operator) {
            '>'  => $left > $right,
            '>=' => $left >= $right,
            '<'  => $left < $right,
            '<=' => $left <= $right,
            default => false,
        };
    }

    /**
     * 类型安全的相等判断：null 只等于 null，布尔只等于布尔，
     * 数值与数值字符串按数值比较，其余按字符串严格比较。
     */
    public function equals(bool|float|int|string|null $left, bool|float|int|string|null $right): bool
    {
        if ($left === null || $right === null) {
            return $left === null && $right === null;
        }

        if (is_bool($left) || is_bool($right)) {
            return is_bool($left) && is_bool($right) && $left === $right;
        }

        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left === (float) $right;
        }

        return (string) $left === (string) $right;
    }

    public function parseValue(string $value): bool|float|int|string|null
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        $first = $value[0];

        if (($first === "'" || $first === '"') && str_ends_with($value, $first)) {
            $inner = substr($value, 1, -1);

            return preg_replace('/\\\\([\'"])/', '$1', $inner) ?? $inner;
        }

        return match (strtolower($value)) {
            'true'  => true,
            'false' => false,
            'null'  => null,
            default => is_numeric($value)
                ? (str_contains($value, '.') ? (float) $value : (int) $value)
                : $value,
        };
    }

    /**
     * @param array<string, bool|float|int|string|null> $user
     */
    private function evaluateExpression(string $expression, array $user): bool
    {
        if (preg_match('/^\{(\w+)\}$/', $expression, $matches) === 1) {
            $value = $user[$matches[1]] ?? null;

            return $value !== null && $value !== '';
        }

        if (preg_match('/^\{(\w+)\}\s*(>=|<=|<>|!=|==|=|>|<)\s*(.+)$/', $expression, $matches) !== 1) {
            return false;
        }

        [, $field, $operator, $right] = $matches;

        if (!array_key_exists($field, $user)) {
            return false;
        }

        return $this->compare($user[$field], $operator, $this->parseValue($right));
    }

    private function isWrappedInParentheses(string $expr): bool
    {
        $length = strlen($expr);

        if ($length < 2 || $expr[0] !== '(' || $expr[$length - 1] !== ')') {
            return false;
        }

        $depth = 0;

        for ($i = 0; $i < $length; $i++) {
            if ($expr[$i] === '(') {
                $depth++;
            } elseif ($expr[$i] === ')' && --$depth === 0 && $i !== $length - 1) {
                return false;
            }
        }

        return $depth === 0;
    }

    /**
     * 按逻辑运算符拆分，忽略引号与括号内的 and / or。
     *
     * @return list<string>
     */
    private function splitCondition(string $condition, string $logic): array
    {
        $parts  = [];
        $buffer = '';
        $length = strlen($condition);
        $quote  = '';
        $depth  = 0;
        $size   = strlen($logic);

        for ($i = 0; $i < $length; $i++) {
            $char = $condition[$i];

            if ($quote !== '') {
                $buffer .= $char;

                if ($char === $quote && !$this->isEscaped($condition, $i)) {
                    $quote = '';
                }

                continue;
            }

            if ($char === "'" || $char === '"') {
                $quote  = $char;
                $buffer .= $char;

                continue;
            }

            if ($char === '(') {
                $depth++;
                $buffer .= $char;

                continue;
            }

            if ($char === ')') {
                $depth--;
                $buffer .= $char;

                continue;
            }

            if (
                $depth === 0
                && strcasecmp(substr($condition, $i, $size), $logic) === 0
                && $this->isBoundary($condition, $i - 1)
                && $this->isBoundary($condition, $i + $size)
            ) {
                $part = trim($buffer);

                if ($part !== '') {
                    $parts[] = $part;
                }

                $buffer = '';
                $i     += $size - 1;

                continue;
            }

            $buffer .= $char;
        }

        $part = trim($buffer);

        if ($part !== '') {
            $parts[] = $part;
        }

        return $parts;
    }

    private function isEscaped(string $value, int $index): bool
    {
        $slashes = 0;

        for ($i = $index - 1; $i >= 0 && $value[$i] === '\\'; $i--) {
            $slashes++;
        }

        return $slashes % 2 === 1;
    }

    private function isBoundary(string $condition, int $index): bool
    {
        return $index < 0 || $index >= strlen($condition) || ctype_space($condition[$index]);
    }
}
