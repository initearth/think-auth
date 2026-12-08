<?php

declare(strict_types=1);

use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\RuleSource;
use Initearth\ThinkAuth\enum\AuthType;
use Initearth\ThinkAuth\enum\CheckMode;
use Initearth\ThinkAuth\enum\RuleRelation;
use Initearth\ThinkAuth\Auth;
use Initearth\ThinkAuth\auth\ConditionParser;
use Initearth\ThinkAuth\value\RoleSet;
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
        ->method('hasRuleList')
        ->with('tenant_auth_list_9:2')
        ->willReturn(true);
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

it('uses the configured auth type as the default cache group', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->method('roleIds')->willReturn([1]);
    $source->method('activeRules')->willReturn([
        ['name' => 'user/index', 'condition' => ''],
    ]);

    $cache = $this->createMock(AuthCache::class);
    $cache->method('ruleList')->willReturn(null);
    $cache->method('keyIndex')->willReturn([]);
    $cache->expects($this->once())
        ->method('putRuleList')
        ->with('tenant_auth_list_9:2', ['user/index'], 0);

    $auth = new Auth(
        new AuthConfig(['auth_type' => 2, 'auth_cache_prefix' => 'tenant_']),
        $source,
        $cache,
        new ConditionParser(),
        new Request()
    );

    expect($auth->check('user/index', 9))->toBeTrue();
});

it('does not authorize mismatched nested rule parameters', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->method('roleIds')->willReturn([1]);
    $source->method('activeRules')->willReturn([
        ['name' => 'post/index?level[admin]=1', 'condition' => ''],
    ]);

    $cache = $this->createMock(AuthCache::class);
    $cache->method('ruleList')->willReturn(null);

    $request = (new Request())->withGet(['level' => ['admin' => '0']]);

    $auth = new Auth(new AuthConfig(), $source, $cache, new ConditionParser(), $request);

    expect($auth->check('post/index?level[admin]=1', 42))->toBeFalse();
});

it('checks role sets by id and title', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->method('roleIds')->willReturn([2, 3]);
    $source->method('roleRecords')->willReturn([
        ['id' => 2, 'title' => '编辑'],
        ['id' => 3, 'title' => '运营'],
    ]);

    $cache = $this->createMock(AuthCache::class);
    $auth  = new Auth(new AuthConfig(), $source, $cache, new ConditionParser(), new Request());

    expect($auth->hasRole(1, 2))->toBeTrue()
        ->and($auth->hasRole(1, '编辑'))->toBeTrue()
        ->and($auth->hasAnyRole(1, [7, 3]))->toBeTrue()
        ->and($auth->hasAnyRole(1, new RoleSet([7, 8])))->toBeFalse()
        ->and($auth->hasAllRoles(1, new RoleSet([2, '运营'])))->toBeTrue()
        ->and($auth->hasAllRoles(1, []))->toBeFalse();
});

it('keeps integer role ids and numeric titles in separate channels', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->method('roleIds')->willReturn([7]);
    $source->method('roleRecords')->willReturn([
        ['id' => 7, 'title' => '8'],
    ]);

    $auth = new Auth(
        new AuthConfig(),
        $source,
        $this->createMock(AuthCache::class),
        new ConditionParser(),
        new Request()
    );

    expect($auth->hasRole(1, 7))->toBeTrue()
        ->and($auth->hasRole(1, '7'))->toBeFalse()
        ->and($auth->hasRole(1, '8'))->toBeTrue()
        ->and($auth->hasRole(1, 8))->toBeFalse()
        ->and($auth->hasAnyRole(1, ['7', 9]))->toBeFalse()
        ->and($auth->hasAnyRole(1, new RoleSet([9, '8'])))->toBeTrue()
        ->and($auth->hasAllRoles(1, new RoleSet([7, '8'])))->toBeTrue()
        ->and($auth->hasAllRoles(1, [7, '7']))->toBeFalse();
});

it('reports the deprecated roles helper with an exact deprecation', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->method('roleIds')->willReturn([2, 3]);
    $source->method('roleRecords')->willReturn([
        ['id' => 2, 'title' => '编辑'],
        ['id' => 3, 'title' => '运营'],
    ]);

    $auth = new Auth(
        new AuthConfig(),
        $source,
        $this->createMock(AuthCache::class),
        new ConditionParser(),
        new Request()
    );

    $roles = expectDeprecation(
        'Method Initearth\\ThinkAuth\\Auth::roles() is deprecated since 8.4, 改用 roleIds() 或 roleRecords()',
        static fn (): array => $auth->roles(1, 'title')
    );

    expect($roles)->toBe(['编辑', '运营']);
});

it('skips data access for non-positive user ids', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->expects($this->never())->method('roleIds');
    $source->expects($this->never())->method('roleRecords');
    $source->expects($this->never())->method('activeRules');
    $source->expects($this->never())->method('userData');
    $source->expects($this->never())->method('deleteUserRoles');

    $cache = $this->createMock(AuthCache::class);
    $cache->expects($this->never())->method('ruleList');
    $cache->expects($this->never())->method('hasRuleList');
    $cache->expects($this->never())->method('putRuleList');
    $cache->expects($this->never())->method('keyIndex');
    $cache->expects($this->never())->method('forget');

    $auth = new Auth(new AuthConfig(), $source, $cache, new ConditionParser(), new Request());

    foreach ([0, -1] as $uid) {
        expect($auth->check('user/index', $uid))->toBeFalse()
            ->and($auth->rules($uid))->toBe([])
            ->and($auth->roleRecords($uid))->toBe([])
            ->and($auth->roleIds($uid))->toBe([])
            ->and($auth->deleteUserData($uid))->toBe(0);

        $auth->clearCache($uid);
    }
});

it('clears every cached group for a user', function (): void {
    $cache = $this->createMock(AuthCache::class);
    $cache->method('keyIndex')
        ->with('tenant_auth_keys_9')
        ->willReturn(['tenant_auth_list_9:1', 'tenant_auth_list_9:2']);

    $forgotten = [];
    $cache->method('forget')->willReturnCallback(
        static function (string $key) use (&$forgotten): void {
            $forgotten[] = $key;
        }
    );

    $auth = new Auth(
        new AuthConfig(['auth_cache_prefix' => 'tenant_']),
        $this->createMock(RuleSource::class),
        $cache,
        new ConditionParser(),
        new Request()
    );

    $auth->clearCache(9);

    expect($forgotten)->toBe([
        'tenant_auth_list_9:1',
        'tenant_auth_list_9:2',
        'tenant_auth_keys_9',
    ]);
});
