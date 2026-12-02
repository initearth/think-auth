<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Domain\AuthContext;

it('memoizes values per key inside one request context', function (): void {
    $context = new AuthContext();

    expect($context->ruleList('k', static fn (): array => ['a']))->toBe(['a'])
        ->and($context->ruleList('k', static fn (): array => ['b']))->toBe(['a'])
        ->and($context->index('i', static fn (): array => ['node' => []]))->toBe(['node' => []])
        ->and($context->roleIds(7, static fn (): array => [1]))->toBe([1])
        ->and($context->roleRecords(7, static fn (): array => [['id' => 1]]))->toBe([['id' => 1]])
        ->and($context->user(7, static fn (): array => ['status' => 1]))->toBe(['status' => 1]);
});

it('forgets cached values for a user and auth type', function (): void {
    $context = new AuthContext();

    $context->ruleList('7:1', static fn (): array => ['old']);
    $context->index('7:1:index', static fn (): array => []);
    $context->roleIds(7, static fn (): array => [3]);
    $context->roleRecords(7, static fn (): array => [['id' => 3]]);
    $context->user(7, static fn (): array => ['status' => 1]);

    $context->forget(7, 1);

    expect($context->ruleList('7:1', static fn (): array => ['new']))->toBe(['new'])
        ->and($context->roleIds(7, static fn (): array => [4]))->toBe([4])
        ->and($context->roleRecords(7, static fn (): array => []))->toBe([])
        ->and($context->user(7, static fn (): array => []))->toBe([]);
});
