<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Adapter\Jwt\JwtIdentityResolver;
use Initearth\ThinkJwt\Enums\TokenMode;
use Initearth\ThinkJwt\Enums\TokenType;
use Initearth\ThinkJwt\ValueObject\Claims;
use think\Request;

function makeClaims(TokenType $type, array $data, string $subject = '42'): Claims
{
    return new Claims(
        $subject,
        $type,
        TokenMode::AccessOnly,
        'jti',
        'sid',
        1,
        1,
        2,
        2,
        'issuer',
        'audience',
        $data,
    );
}

it('resolves uid from access token claims', function (): void {
    $request = new Request();
    $request->__set('jwtClaims', makeClaims(TokenType::Access, ['user_id' => 7]));

    expect((new JwtIdentityResolver())->resolve($request))->toBe(7);
});

it('rejects refresh token claims', function (): void {
    $request = new Request();
    $request->__set('jwtClaims', makeClaims(TokenType::Refresh, ['user_id' => 7]));

    expect((new JwtIdentityResolver())->resolve($request))->toBe(0);
});

it('supports subject fallback when enabled', function (): void {
    $request = new Request();
    $request->__set('jwtClaims', makeClaims(TokenType::Access, []));

    expect((new JwtIdentityResolver())->resolve($request))->toBe(0)
        ->and((new JwtIdentityResolver(subjectFallback: true))->resolve($request))->toBe(42);
});

it('falls back to request auth data when claims are absent', function (): void {
    $request = new Request();
    $request->__set('auth', ['user_id' => 9]);

    expect((new JwtIdentityResolver())->resolve($request))->toBe(9);
});
