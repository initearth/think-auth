<?php

declare(strict_types=1);

use Initearth\ThinkAuth\value\RuleName;

it('parses rule names into a normalized node and params', function (): void {
    $rule = new RuleName(' POST/Index?B=2&A=1&Nested[Key]=VALUE ');

    expect($rule->node)->toBe('post/index')
        ->and($rule->params)->toBe([
            'b'      => '2',
            'a'      => '1',
            'nested' => ['key' => 'value'],
        ])
        ->and($rule->value)->toContain('b=2')
        ->and($rule->value)->toContain('nested%5Bkey%5D=value')
        ->and($rule->jsonSerialize())->toBe($rule->value)
        ->and(json_encode($rule))->toBe(json_encode($rule->value));
});

it('keeps rule names without params simple', function (): void {
    $rule = new RuleName(' USER/READ ');

    expect($rule->node)->toBe('user/read')
        ->and($rule->params)->toBe([])
        ->and($rule->value)->toBe('user/read')
        ->and((string) $rule)->toBe('user/read');
});
