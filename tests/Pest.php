<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Tests\Support\IntegrationEnvironment;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;

uses(TestCase::class)->in('auth');
uses(TestCase::class)->in('integration');
uses(TestCase::class)->in('structure');

function authIntegrationEnvironment(): IntegrationEnvironment
{
    $environment = IntegrationEnvironment::$current;

    if ($environment === null) {
        throw new LogicException('Integration environment is not initialized.');
    }

    return $environment;
}

/**
 * Recursively remove a temporary test directory without suppressing failures.
 */
function authTestRemoveDirectory(string $path): void
{
    if (is_link($path) || is_file($path)) {
        unlink($path);

        return;
    }

    if (!is_dir($path)) {
        return;
    }

    $items = scandir($path);

    if ($items === false) {
        throw new RuntimeException('Unable to read directory: ' . $path);
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        authTestRemoveDirectory($path . DIRECTORY_SEPARATOR . $item);
    }

    rmdir($path);
}

/**
 * @param array<mixed> $data
 */
function authArrayGet(array $data, string ...$keys): mixed
{
    $value = $data;

    foreach ($keys as $key) {
        if (!is_array($value) || !array_key_exists($key, $value)) {
            return null;
        }

        $value = $value[$key];
    }

    return $value;
}

/**
 * Assert that the callback emits exactly one deprecation with the given message.
 *
 * PHPUnit 11 removed expectDeprecation(), so the event is captured explicitly.
 *
 * @template T
 *
 * @param Closure(): T $callback
 *
 * @return T
 */
function expectDeprecation(string $message, Closure $callback): mixed
{
    $deprecations = [];

    set_error_handler(static function (int $level, string $error) use (&$deprecations): bool {
        if ($level === E_DEPRECATED || $level === E_USER_DEPRECATED) {
            $deprecations[] = $error;

            return true;
        }

        throw new ErrorException($error, 0, $level);
    });

    try {
        $result = $callback();
    } finally {
        restore_error_handler();
    }

    Assert::assertSame([$message], $deprecations);

    return $result;
}
