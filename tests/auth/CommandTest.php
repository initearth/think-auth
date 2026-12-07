<?php

declare(strict_types=1);

use Initearth\ThinkAuth\command\Config;
use Initearth\ThinkAuth\command\Install;
use think\App;
use think\console\Command;
use think\console\Input;
use think\console\Output;

it('registers the auth config and install commands', function (): void {
    expect((new Config())->getName())->toBe('auth:config')
        ->and((new Install())->getName())->toBe('auth:install');
});

it('publishes the config once without overwriting an existing file', function (): void {
    $root = sys_get_temp_dir() . '/think-auth-config-' . bin2hex(random_bytes(6));
    mkdir($root . '/config', 0777, true);

    try {
        $app = new App($root);
        $command = new Config();

        $property = new ReflectionProperty(Command::class, 'app');
        $property->setAccessible(true);
        $property->setValue($command, $app);

        $input = $this->createMock(Input::class);
        $input->method('getOption')->with('force')->willReturn(false);

        $output = $this->createMock(Output::class);
        $execute = new ReflectionMethod(Config::class, 'execute');
        $execute->setAccessible(true);

        $target = $root . '/config/auth.php';

        $this->assertSame(0, $execute->invoke($command, $input, $output));
        $this->assertFileExists($target);

        file_put_contents($target, '<?php return [];');

        $this->assertSame(0, $execute->invoke($command, $input, $output));
        $this->assertSame('<?php return [];', file_get_contents($target));
    } finally {
        @unlink($root . '/config/auth.php');
        @rmdir($root . '/config');
        @rmdir($root);
    }
});
