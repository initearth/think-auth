<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Auth;
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use Initearth\ThinkAuth\contract\ResponseCode as AuthResponseCode;
use Initearth\ThinkAuth\adapter\think\Cache;
use Initearth\ThinkAuth\adapter\think\Response;
use Initearth\ThinkAuth\auth\AuthContext;
use Initearth\ThinkAuth\auth\ConditionParser;
use Initearth\ThinkAuth\auth\RuleRepository;
use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\config\MiddlewareConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\contract\RuleSource;
use Initearth\ThinkAuth\enum\AppDecision;
use Initearth\ThinkAuth\enum\AuthType;
use Initearth\ThinkAuth\enum\CheckMode;
use Initearth\ThinkAuth\enum\RuleRelation;
use Initearth\ThinkAuth\facade\Auth as AuthFacade;
use Initearth\ThinkAuth\Service;
use Initearth\ThinkAuth\value\RoleSet;
use Initearth\ThinkAuth\value\RuleName;

it('keeps PSR-4 and ThinkPHP integration metadata aligned', function (): void {
    $root     = dirname(__DIR__, 2);
    $composer = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer['autoload']['psr-4']['Initearth\\ThinkAuth\\'] ?? null)->toBe('src/')
        ->and($composer['autoload-dev']['psr-4']['Initearth\\ThinkAuth\\Tests\\'] ?? null)->toBe('tests/')
        ->and($composer['extra']['think']['services'] ?? [])->toContain(Service::class)
        ->and($composer['extra']['think']['config']['auth'] ?? null)->toBe('src/config.php')
        ->and($composer['support']['docs'] ?? null)->toBe('https://initearth.github.io/think-auth/')
        ->and($composer['require']['initearth/think-response'] ?? null)->toBe('^9.0')
        ->and($composer['require']['initearth/think-enums'] ?? null)->toBe('^2.0')
        ->and($composer['require']['ext-json'] ?? null)->toBe('*')
        ->and($composer['require']['ext-mbstring'] ?? null)->toBe('*')
        ->and($composer['config']['sort-packages'] ?? false)->toBeTrue()
        ->and(isset($composer['autoload']['files']))->toBeFalse()
        ->and(isset($composer['prefer-stable']))->toBeFalse();
});

it('uses the think-orm style source layout', function (): void {
    $root  = dirname(__DIR__, 2);
    $files = [
        'src/Auth.php',
        'src/Service.php',
        'src/config.php',
        'src/adapter/think/AuthCheck.php',
        'src/adapter/think/Cache.php',
        'src/adapter/think/Response.php',
        'src/auth/AuthContext.php',
        'src/auth/ConditionParser.php',
        'src/auth/RuleRepository.php',
        'src/command/Config.php',
        'src/command/Install.php',
        'src/config/AuthConfig.php',
        'src/config/MiddlewareConfig.php',
        'src/contract/AuthCache.php',
        'src/contract/ResponseCode.php',
        'src/contract/ResponseFactory.php',
        'src/contract/RuleSource.php',
        'src/database/auth.sql',
        'src/enum/AppDecision.php',
        'src/enum/AuthErrorCode.php',
        'src/enum/AuthType.php',
        'src/enum/CheckMode.php',
        'src/enum/RuleRelation.php',
        'src/facade/Auth.php',
        'src/model/Role.php',
        'src/model/RoleRule.php',
        'src/model/RoleUser.php',
        'src/model/Rule.php',
        'src/model/User.php',
        'src/value/RoleSet.php',
        'src/value/RuleName.php',
        'tests/bootstrap.php',
        'tests/Pest.php',
        'phpunit.xml',
        'README.md',
        'CHANGELOG.md',
        'LICENSE',
    ];

    foreach ($files as $file) {
        $this->assertTrue(is_file($root . '/' . $file), $file . ' should exist');
    }
});

it('keeps source files strictly typed and free of global helpers', function (): void {
    $root = dirname(__DIR__, 2) . '/src';
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $source   = (string) file_get_contents($file->getPathname());
        $normalized = str_replace("\r\n", "\n", $source);
        $label    = str_replace($root . '/', '', $file->getPathname());

        $this->assertTrue(
            str_starts_with($normalized, "<?php\n\ndeclare(strict_types=1);"),
            $label . ' should declare strict types'
        );
        $this->assertStringNotContainsString('mixed', $source, $label . ' should not use mixed');
        $this->assertDoesNotMatchRegularExpression('/\b(?:app|config|cache|request|response)\(/', $source, $label . ' should not call global helpers');
        $this->assertStringNotContainsString('use think\\facade\\', $source, $label . ' should not reference facades');
    }
});

it('keeps contracts, facade, enums, and value objects usable', function (): void {
    expect(interface_exists(AuthCache::class))->toBeTrue()
        ->and(interface_exists(RuleSource::class))->toBeTrue()
        ->and(interface_exists(ResponseFactory::class))->toBeTrue()
        ->and(is_subclass_of(AuthFacade::class, \think\Facade::class))->toBeTrue()
        ->and(class_exists(Cache::class))->toBeTrue()
        ->and(class_exists(Response::class))->toBeTrue()
        ->and(class_exists(AuthCheck::class))->toBeTrue()
        ->and(class_exists(AuthContext::class))->toBeTrue()
        ->and(class_exists(ConditionParser::class))->toBeTrue()
        ->and(class_exists(RuleRepository::class))->toBeTrue()
        ->and(AuthType::fromConfig('2'))->toBe(AuthType::Cached)
        ->and(CheckMode::fromConfig(' URL '))->toBe(CheckMode::Url)
        ->and(RuleRelation::fromConfig('and'))->toBe(RuleRelation::All)
        ->and(AppDecision::Deny->value)->toBe('deny')
        ->and((new AuthConfig(['auth_cache_prefix' => ' admin_ ']))->cachePrefix)->toBe('admin')
        ->and((new MiddlewareConfig(['apps' => ['Admin']]))->decisionFor('admin'))->toBe(AppDecision::Authorize)
        ->and((new RuleName('POST/Index?B=2'))->node)->toBe('post/index')
        ->and((new RoleSet([1, 'admin', null]))->all())->toBe([1, 'admin'])
        ->and(interface_exists(AuthResponseCode::class))->toBeTrue()
        ->and(enum_exists(\Initearth\ThinkAuth\enum\AuthErrorCode::class))->toBeTrue()
        ->and(is_subclass_of(\Initearth\ThinkAuth\enum\AuthErrorCode::class, AuthResponseCode::class))->toBeTrue()
        ->and(is_subclass_of(\Initearth\ThinkAuth\enum\AuthErrorCode::class, \Initearth\ThinkResponse\contract\DescribedEnum::class))->toBeTrue()
        ->and(is_subclass_of(AuthType::class, \Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and(is_subclass_of(CheckMode::class, \Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and(is_subclass_of(RuleRelation::class, \Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and(is_subclass_of(AppDecision::class, \Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and(class_exists(Auth::class))->toBeTrue();
});

it('keeps the SQL schema complete', function (): void {
    $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/src/database/auth.sql');

    foreach (['auth_user', 'auth_rule', 'auth_role', 'auth_role_user', 'auth_role_rule'] as $table) {
        $this->assertStringContainsString('__PREFIX__' . $table, $sql);
    }

    expect($sql)->toContain('`mobile` varchar(20)')
        ->toContain('`email` varchar(128)');
});

it('keeps every configured test directory present', function (): void {
    $root   = dirname(__DIR__, 2);
    $config = (string) file_get_contents($root . '/phpunit.xml');

    preg_match_all('#<directory suffix="Test\.php">([^<]+)</directory>#', $config, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach ($matches[1] as $path) {
        $directory = $root . '/' . $path;

        $this->assertDirectoryExists($directory);
        $this->assertNotEmpty(glob($directory . '/*Test.php') ?: []);
    }
});
