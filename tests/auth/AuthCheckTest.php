<?php

declare(strict_types=1);

use Initearth\ThinkAuth\adapter\think\AuthCheck;
use Initearth\ThinkAuth\auth\ConditionParser;
use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\config\MiddlewareConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\contract\RuleSource;
use Initearth\ThinkAuth\Auth;
use think\App;
use think\Request;
use think\Response;

it('resolves a missing user id source to zero instead of trusting request input', function (): void {
    $source = $this->createMock(RuleSource::class);
    $source->expects($this->never())->method('roleIds');

    $auth = new Auth(
        new AuthConfig(),
        $source,
        $this->createMock(AuthCache::class),
        new ConditionParser(),
        new Request()
    );

    $responses = $this->createMock(ResponseFactory::class);
    $responses->method('forbidden')->willReturn(Response::create('denied', 'html', 403));

    $middleware = new AuthCheck(
        $auth,
        new MiddlewareConfig(['rule' => static fn (): string => 'user/index']),
        $this->createMock(AuthCache::class),
        $this->createMock(App::class),
        $responses
    );

    $request = (new Request())->withGet(['user_id' => '1', 'uid' => '1']);
    $next    = static fn (Request $current): Response => Response::create('ok', 'html', 200);

    expect($middleware->handle($request, $next)->getCode())->toBe(403);
});
