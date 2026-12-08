<?php

declare(strict_types=1);

use Initearth\ThinkAuth\adapter\think\Response as AuthResponseFactory;
use Initearth\ThinkEnums\service\EnumService;
use PHPUnit\Framework\Assert;
use Initearth\ThinkResponse\Response as ThinkResponseService;
use Initearth\ThinkResponse\Service as ThinkResponseServiceProvider;
use think\App;
use think\Request;

function authResponseFactory(): AuthResponseFactory
{
    $app = new App(dirname(__DIR__, 2));

    (new EnumService($app))->register();
    (new ThinkResponseServiceProvider($app))->register();
    $app->boot();

    $service = $app->make(ThinkResponseService::class);
    Assert::assertInstanceOf(ThinkResponseService::class, $service);

    return new AuthResponseFactory($service);
}

it('renders forbidden responses with the auth error code', function (): void {
    $response = authResponseFactory()->forbidden('');

    expect($response->getCode())->toBe(403)
        ->and((string) $response->getContent())->toContain('403000')
        ->and((string) $response->getContent())->toContain('没有访问权限');
});

it('keeps an explicit forbidden message', function (): void {
    $response = authResponseFactory()->forbidden('自定义拒绝');

    expect($response->getCode())->toBe(403)
        ->and((string) $response->getContent())->toContain('自定义拒绝');
});

it('falls back to a forbidden response when a deny resolver returns a non-response', function (): void {
    $response = authResponseFactory()->create(
        static fn (): object => new stdClass(),
        new Request()
    );

    expect($response->getCode())->toBe(403)
        ->and((string) $response->getContent())->toContain('403000');
});
