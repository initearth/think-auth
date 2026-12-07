<?php

declare(strict_types=1);

use Initearth\ThinkAuth\auth\ConditionParser;

it('normalizes nested parameter keys and string values', function (): void {
    $result = (new ConditionParser())->normalizeParams([
        'Field' => ['Inner' => 'VALUE', 'Num' => 3],
        'FLAG'  => true,
    ]);

    expect($result)->toBe([
        'field' => ['inner' => 'value', 'num' => 3],
        'flag'  => true,
    ]);
});

it('matches request parameters against rule parameters', function (): void {
    $parser = new ConditionParser();

    expect($parser->matches(['field' => 'value', 'extra' => 1], ['field' => 'value']))->toBeTrue()
        ->and($parser->matches(['field' => 'other'], ['field' => 'value']))->toBeFalse()
        ->and($parser->matches([], ['field' => 'value']))->toBeFalse();
});

it('matches nested rule parameters recursively', function (): void {
    $parser = new ConditionParser();

    expect($parser->matches(['level' => ['admin' => '1']], ['level' => ['admin' => '1']]))->toBeTrue()
        ->and($parser->matches(['level' => ['admin' => '0']], ['level' => ['admin' => '1']]))->toBeFalse()
        ->and($parser->matches(['level' => ['guest' => '1']], ['level' => ['admin' => '1']]))->toBeFalse()
        ->and($parser->matches(['level' => '1'], ['level' => ['admin' => '1']]))->toBeFalse()
        ->and($parser->matches(['level' => ['admin' => 1]], ['level' => ['admin' => '1']]))->toBeTrue();
});

it('evaluates boolean conditions with grouping and quoted values', function (): void {
    $parser = new ConditionParser();
    $user   = ['age' => 30, 'status' => 1, 'name' => 'alice'];

    expect($parser->evaluate('{age} >= 18 and ({status} = 1 or {name} = \'bob\')', $user))->toBeTrue()
        ->and($parser->evaluate('{age} > 40 or {name} = "alice"', $user))->toBeTrue()
        ->and($parser->evaluate('{age} > 40 and {name} = "alice"', $user))->toBeFalse()
        ->and($parser->evaluate('', $user))->toBeFalse();
});

it('parses literals and compares values type safely', function (): void {
    $parser = new ConditionParser();

    expect($parser->parseValue('true'))->toBeTrue()
        ->and($parser->parseValue('false'))->toBeFalse()
        ->and($parser->parseValue('null'))->toBeNull()
        ->and($parser->parseValue('12.5'))->toBe(12.5)
        ->and($parser->parseValue('\'a\\\'b\''))->toBe("a'b")
        ->and($parser->equals('10', 10))->toBeTrue()
        ->and($parser->equals(true, 1))->toBeFalse()
        ->and($parser->compare(null, '=', null))->toBeTrue()
        ->and($parser->compare('10', '>', 2))->toBeTrue();
});
