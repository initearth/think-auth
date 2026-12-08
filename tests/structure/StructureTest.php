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

    $this->assertIsArray($composer);

    expect(authArrayGet($composer, 'autoload', 'psr-4', 'Initearth\\ThinkAuth\\'))->toBe('src/')
        ->and(authArrayGet($composer, 'autoload-dev', 'psr-4', 'Initearth\\ThinkAuth\\Tests\\'))->toBe('tests/')
        ->and(authArrayGet($composer, 'extra', 'think', 'services'))->toContain(Service::class)
        ->and(authArrayGet($composer, 'extra', 'think', 'config', 'auth'))->toBe('src/config.php')
        ->and(authArrayGet($composer, 'support', 'docs'))->toBe('https://initearth.github.io/think-auth/')
        ->and(authArrayGet($composer, 'require', 'initearth/think-response'))->toBe('^9.0')
        ->and(authArrayGet($composer, 'require', 'initearth/think-enums'))->toBe('^2.0')
        ->and(authArrayGet($composer, 'require', 'ext-json'))->toBe('*')
        ->and(authArrayGet($composer, 'require', 'ext-mbstring'))->toBe('*')
        ->and(authArrayGet($composer, 'config', 'sort-packages'))->toBeTrue()
        ->and(authArrayGet($composer, 'autoload', 'files'))->toBeNull()
        ->and(authArrayGet($composer, 'prefer-stable'))->toBeNull();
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
    $root     = dirname(__DIR__, 2) . '/src';
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

    foreach ($iterator as $file) {
        $this->assertInstanceOf(SplFileInfo::class, $file);

        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $source     = (string) file_get_contents($file->getPathname());
        $normalized = str_replace("\r\n", "\n", $source);
        $label      = str_replace($root . '/', '', $file->getPathname());

        $mixedTokens = [];

        foreach (token_get_all($source) as $token) {
            if (is_array($token) && $token[0] === T_STRING && $token[1] === 'mixed') {
                $mixedTokens[] = $token[2];
            }
        }

        $this->assertTrue(
            str_starts_with($normalized, "<?php\n\ndeclare(strict_types=1);"),
            $label . ' should declare strict types'
        );
        $this->assertSame([], $mixedTokens, $label . ' should not use mixed as a type');
        $this->assertDoesNotMatchRegularExpression('/\b(?:app|config|cache|request|response)\(/', $source, $label . ' should not call global helpers');
        $this->assertStringNotContainsString('use think\\facade\\', $source, $label . ' should not reference facades');
    }
});

it('keeps every contract available', function (): void {
    expect(interface_exists(AuthCache::class))->toBeTrue()
        ->and(interface_exists(RuleSource::class))->toBeTrue()
        ->and(interface_exists(ResponseFactory::class))->toBeTrue()
        ->and(interface_exists(AuthResponseCode::class))->toBeTrue();
});

it('keeps the facade and ThinkPHP adapters usable', function (): void {
    expect((new ReflectionClass(AuthFacade::class))->isSubclassOf(\think\Facade::class))->toBeTrue()
        ->and(class_exists(Cache::class))->toBeTrue()
        ->and(class_exists(Response::class))->toBeTrue()
        ->and(class_exists(AuthCheck::class))->toBeTrue()
        ->and(class_exists(AuthContext::class))->toBeTrue()
        ->and(class_exists(ConditionParser::class))->toBeTrue()
        ->and(class_exists(RuleRepository::class))->toBeTrue()
        ->and(class_exists(Auth::class))->toBeTrue();
});

it('keeps enums aligned with host contracts', function (): void {
    expect(AuthType::fromConfig('2'))->toBe(AuthType::Cached)
        ->and(CheckMode::fromConfig(' URL '))->toBe(CheckMode::Url)
        ->and(RuleRelation::fromConfig('and'))->toBe(RuleRelation::All)
        ->and(AppDecision::Deny->value)->toBe('deny')
        ->and(enum_exists(\Initearth\ThinkAuth\enum\AuthErrorCode::class))->toBeTrue()
        ->and((new ReflectionClass(\Initearth\ThinkAuth\enum\AuthErrorCode::class))->implementsInterface(AuthResponseCode::class))->toBeTrue()
        ->and((new ReflectionClass(\Initearth\ThinkAuth\enum\AuthErrorCode::class))->implementsInterface(\Initearth\ThinkResponse\contract\DescribedEnum::class))->toBeTrue()
        ->and((new ReflectionClass(AuthType::class))->implementsInterface(\Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and((new ReflectionClass(CheckMode::class))->implementsInterface(\Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and((new ReflectionClass(RuleRelation::class))->implementsInterface(\Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue()
        ->and((new ReflectionClass(AppDecision::class))->implementsInterface(\Initearth\ThinkEnums\contract\EnhancedEnum::class))->toBeTrue();
});

it('normalizes configuration objects and value objects', function (): void {
    expect((new AuthConfig(['auth_cache_prefix' => ' admin_ ']))->cachePrefix)->toBe('admin')
        ->and((new MiddlewareConfig(['apps' => ['Admin']]))->decisionFor('admin'))->toBe(AppDecision::Authorize)
        ->and((new RuleName('POST/Index?B=2'))->node)->toBe('post/index')
        ->and((new RoleSet([1, 'admin', null]))->all())->toBe([1, 'admin']);
});

it('does not bind request scoped context into the container', function (): void {
    $service = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Service.php');

    expect($service)->not->toContain('AuthContext::class');
});

it('keeps the SQL schema complete', function (): void {
    $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/src/database/auth.sql');

    foreach (['__USER_TABLE__', '__RULE_TABLE__', '__ROLE_TABLE__', '__ROLE_USER_TABLE__', '__ROLE_RULE_TABLE__'] as $table) {
        $this->assertStringContainsString($table, $sql);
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
