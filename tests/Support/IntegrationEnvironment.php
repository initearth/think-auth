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

    /**
     * @param array<string, string> $tables user/role/rule/role_user/role_rule 表名（不含前缀）
     */
    public static function create(array $tables = []): self
    {
        $runtime  = sys_get_temp_dir() . '/think-auth-integration-' . bin2hex(random_bytes(6));
        $database = $runtime . '/rbac.sqlite';

        $prefix        = 'test_';
        $userTable     = $tables['user'] ?? 'auth_user';
        $roleTable     = $tables['role'] ?? 'auth_role';
        $ruleTable     = $tables['rule'] ?? 'auth_rule';
        $roleUserTable = $tables['role_user'] ?? 'auth_role_user';
        $roleRuleTable = $tables['role_rule'] ?? 'auth_role_rule';

        mkdir($runtime . '/cache', 0777, true);
        mkdir($runtime . '/log', 0777, true);

        $app = new App(dirname(__DIR__, 2));

        $app->config->set([
            'default'     => 'sqlite',
            'connections' => [
                'sqlite' => [
                    'type'          => 'sqlite',
                    'database'      => $database,
                    'prefix'        => $prefix,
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
            'auth_user'         => $userTable,
            'auth_role'         => $roleTable,
            'auth_rule'         => $ruleTable,
            'auth_role_user'    => $roleUserTable,
            'auth_role_rule'    => $roleRuleTable,
            'middleware'        => [
                'apps'    => [],
                'rule'    => static fn (): string => 'user/index',
                'user_id' => static fn (): int => 1,
            ],
        ], 'auth');

        $pdo = new PDO('sqlite:' . $database);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $ruleTableSql     = $prefix . $ruleTable;
        $roleTableSql     = $prefix . $roleTable;
        $roleUserTableSql = $prefix . $roleUserTable;
        $roleRuleTableSql = $prefix . $roleRuleTable;
        $userTableSql     = $prefix . $userTable;

        $pdo->exec('CREATE TABLE ' . $ruleTableSql . ' (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, title TEXT, condition TEXT, status INTEGER)');
        $pdo->exec('CREATE TABLE ' . $roleTableSql . ' (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, status INTEGER)');
        $pdo->exec('CREATE TABLE ' . $roleUserTableSql . ' (user_id INTEGER, role_id INTEGER)');
        $pdo->exec('CREATE TABLE ' . $roleRuleTableSql . ' (role_id INTEGER, rule_id INTEGER)');
        $pdo->exec('CREATE TABLE ' . $userTableSql . ' (id INTEGER PRIMARY KEY AUTOINCREMENT, score INTEGER)');
        $pdo->exec("INSERT INTO {$ruleTableSql} VALUES (1, 'user/index', '用户列表', '', 1)");
        $pdo->exec("INSERT INTO {$ruleTableSql} VALUES (2, 'grade1', '积分达标', '{score}>=100', 1)");
        $pdo->exec("INSERT INTO {$ruleTableSql} VALUES (3, 'disabled', '已禁用', '', 0)");
        $pdo->exec("INSERT INTO {$roleTableSql} VALUES (1, '编辑', 1)");
        $pdo->exec("INSERT INTO {$roleTableSql} VALUES (2, '停用角色', 0)");
        $pdo->exec('INSERT INTO ' . $roleUserTableSql . ' VALUES (1, 1), (1, 2)');
        $pdo->exec('INSERT INTO ' . $roleRuleTableSql . ' VALUES (1, 1), (1, 2), (2, 1)');
        $pdo->exec('INSERT INTO ' . $userTableSql . ' VALUES (1, 150)');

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
