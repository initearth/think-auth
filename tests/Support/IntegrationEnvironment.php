<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Tests\Support;

use Initearth\ThinkAuth\Service;
use Initearth\ThinkEnums\service\EnumService;
use Initearth\ThinkResponse\Service as ThinkResponseService;
use PDO;
use Throwable;
use think\App;

final class IntegrationEnvironment
{
    public static ?self $current = null;

    public function __construct(
        public App $app,
        public PDO $pdo,
        public string $runtime,
    ) {
    }

    public static function create(): self
    {
        $runtime  = sys_get_temp_dir() . '/think-auth-integration-' . bin2hex(random_bytes(6));
        $database = $runtime . '/rbac.sqlite';

        mkdir($runtime . '/cache', 0777, true);
        mkdir($runtime . '/log', 0777, true);

        $app = new App(dirname(__DIR__, 2));

        $app->config->set([
            'default'     => 'sqlite',
            'connections' => [
                'sqlite' => [
                    'type'          => 'sqlite',
                    'database'      => $database,
                    'prefix'        => 'test_',
                    'debug'         => true,
                    'fields_strict' => false,
                ],
            ],
        ], 'database');

        $app->config->set([
            'default' => 'file',
            'stores'  => [
                'file' => [
                    'type'   => 'file',
                    'path'   => $runtime . '/cache' . DIRECTORY_SEPARATOR,
                    'prefix' => 'auth_test_',
                ],
            ],
        ], 'cache');

        $app->config->set([
            'default'  => 'file',
            'channels' => [
                'file' => [
                    'type' => 'file',
                    'path' => $runtime . '/log',
                ],
            ],
        ], 'log');

        $app->config->set([
            'auth_type'         => 1,
            'auth_super_admins' => [99],
            'middleware'        => [
                'apps'    => [],
                'rule'    => static fn (): string => 'user/index',
                'user_id' => static fn (): int => 1,
            ],
        ], 'auth');

        $pdo = new PDO('sqlite:' . $database);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE test_auth_rule (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, title TEXT, condition TEXT, status INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_role (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, status INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_role_user (user_id INTEGER, role_id INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_role_rule (role_id INTEGER, rule_id INTEGER)');
        $pdo->exec('CREATE TABLE test_auth_user (id INTEGER PRIMARY KEY AUTOINCREMENT, score INTEGER)');
        $pdo->exec("INSERT INTO test_auth_rule VALUES (1, 'user/index', '用户列表', '', 1)");
        $pdo->exec("INSERT INTO test_auth_rule VALUES (2, 'grade1', '积分达标', '{score}>=100', 1)");
        $pdo->exec("INSERT INTO test_auth_rule VALUES (3, 'disabled', '已禁用', '', 0)");
        $pdo->exec("INSERT INTO test_auth_role VALUES (1, '编辑', 1)");
        $pdo->exec("INSERT INTO test_auth_role VALUES (2, '停用角色', 0)");
        $pdo->exec('INSERT INTO test_auth_role_user VALUES (1, 1), (1, 2)');
        $pdo->exec('INSERT INTO test_auth_role_rule VALUES (1, 1), (1, 2), (2, 1)');
        $pdo->exec('INSERT INTO test_auth_user VALUES (1, 150)');

        (new EnumService($app))->register();
        (new ThinkResponseService($app))->register();
        (new Service($app))->register();
        $app->boot();

        return new self($app, $pdo, $runtime);
    }

    public function close(): void
    {
        try {
            $this->app->db->connect()->close();
        } catch (Throwable) {
            // Connection manager may not expose close() in every framework build.
        }

        unset($this->app, $this->pdo);
        gc_collect_cycles();

        \authTestRemoveDirectory($this->runtime);
    }
}
