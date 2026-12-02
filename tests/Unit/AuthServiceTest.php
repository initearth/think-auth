<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Config\AuthConfig;
use Initearth\ThinkAuth\Contract\AuthCache;
use Initearth\ThinkAuth\Contract\RuleSource;
use Initearth\ThinkAuth\Domain\Auth;
use Initearth\ThinkAuth\Domain\ConditionParser;
use Initearth\ThinkAuth\Enum\AuthType;
use Initearth\ThinkAuth\Enum\CheckMode;
use Initearth\ThinkAuth\Enum\RuleRelation;
use think\Request;

it('checks rules with normalized request parameters', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->method('roleIds')->willReturn([1]);
    $source->method('activeRules')->willReturn([
        ['name' => 'post/index?id=7', 'condition' => ''],
    ]);

    $cache = $this->createMock(AuthCache::class);
    $cache->method('ruleList')->willReturn(null);

    $request = (new Request())->withGet(['ID' => '7']);

    $auth = new Auth(new AuthConfig(), $source, $cache, new ConditionParser(), $request);

    expect($auth->check('POST/Index?ID=7', 42))->toBeTrue()
        ->and($auth->check('post/index?id=8', 42))->toBeFalse()
        ->and($auth->check(
            ['post/index?id=7', 'other'],
            42,
            AuthType::Realtime,
            CheckMode::Url,
            RuleRelation::All
        ))->toBeFalse();
});

it('bypasses data access for disabled auth and super admins', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->expects($this->never())->method('roleIds');

    $cache   = $this->createMock(AuthCache::class);
    $request = new Request();
    $parser  = new ConditionParser();

    $disabled = new Auth(new AuthConfig(['auth_on' => 0]), $source, $cache, $parser, $request);
    $admin    = new Auth(new AuthConfig(['auth_super_admins' => [5]]), $source, $cache, $parser, $request);

    expect($disabled->check('anything', 1))->toBeTrue()
        ->and($admin->check('anything', 5))->toBeTrue();
});

it('reads cached rule lists without touching the data source', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->expects($this->never())->method('roleIds');

    $cache = $this->createMock(AuthCache::class);
    $cache->expects($this->once())
        ->method('ruleList')
        ->with('tenant_auth_list_9:2')
        ->willReturn(['cached/rule']);

    $request = new Request();
    $auth    = new Auth(
        new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'tenant_']),
        $source,
        $cache,
        new ConditionParser(),
        $request
    );

    expect($auth->rules(9, AuthType::Cached))->toBe(['cached/rule']);
});
