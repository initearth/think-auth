<?php

declare(strict_types=1);

use Initearth\ThinkAuth\adapter\think\Response;
use think\Request;

it('falls back to a 403 response when a deny resolver returns a non-response', function (): void {
    $factory = new Response();

    $response = $factory->create(
        static fn (): object => new stdClass(),
        new Request()
    );

    expect($response->getCode())->toBe(403)
        ->and($response->getContent())->toBe('403 未授权访问');
});

it('creates a forbidden response with the configured message', function (): void {
    $response = (new Response())->forbidden('自定义拒绝');

    expect($response->getCode())->toBe(403)
        ->and($response->getContent())->toBe('自定义拒绝');
});
