<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\command;

use Initearth\ThinkAuth\config\AuthConfig;
use think\console\Command;
use think\db\PDOConnection;
use think\console\Input;
use think\console\Output;

/**
 * 初始化认证数据表。
 */
class Install extends Command
{
    protected function configure(): void
    {
        $this->setName('auth:install')
            ->setDescription('Create the auth tables');
    }

    private function connection(): PDOConnection
    {
        /** @var PDOConnection $connection */
        $connection = $this->app->db->connect();

        return $connection;
    }

    protected function execute(Input $input, Output $output): int
    {
        $file = dirname(__DIR__) . '/database/auth.sql';

        if (!is_file($file)) {
            $output->writeln('<error>SQL file not found: ' . $file . '</error>');

            return 1;
        }

        $connection = $this->app->config->get('database.default', 'mysql');
        $connection = is_string($connection) && $connection !== '' ? $connection : 'mysql';

        $prefix = $this->app->config->get('database.connections.' . $connection . '.prefix', '');
        $prefix = is_string($prefix) ? $prefix : '';

        $auth = $this->app->make(AuthConfig::class);
        if (!$auth instanceof AuthConfig) {
            $auth = new AuthConfig();
        }

        /** @var array<string, string> $replacements */
        $replacements = [
            '__PREFIX__'            => $prefix,
            '__USER_TABLE__'        => $prefix . $auth->userTable,
            '__ROLE_TABLE__'        => $prefix . $auth->roleTable,
            '__RULE_TABLE__'        => $prefix . $auth->ruleTable,
            '__ROLE_USER_TABLE__'   => $prefix . $auth->roleUserTable,
            '__ROLE_RULE_TABLE__'   => $prefix . $auth->roleRuleTable,
            '__FK_ROLE_USER_ROLE__' => $this->constraintName($prefix . $auth->roleUserTable, 'role'),
            '__FK_ROLE_RULE_ROLE__' => $this->constraintName($prefix . $auth->roleRuleTable, 'role'),
            '__FK_ROLE_RULE_RULE__' => $this->constraintName($prefix . $auth->roleRuleTable, 'rule'),
        ];

        $sql = (string) file_get_contents($file);

        $lines = preg_split('/\r\n|\n|\r/', $sql) ?: [];
        $lines = array_filter($lines, static fn (string $line): bool => !str_starts_with(trim($line), '--'));

        $statements = array_filter(array_map('trim', explode(';', implode("\n", $lines))));

        foreach ($statements as $statement) {
            $this->connection()->execute(strtr($statement, $replacements));
        }

        $this->ensureForeignKeys($replacements, $output);

        $output->writeln('<info>Auth tables installed, prefix: ' . ($prefix === '' ? '(none)' : $prefix) . '</info>');

        return 0;
    }

    /**
     * 幂等补充外键。仅 MySQL 的 information_schema 可用时执行。
     *
     * @param array<string, string> $replacements
     */
    protected function ensureForeignKeys(array $replacements, Output $output): void
    {
        /** @var list<array{table: string, constraint: string, sql: string}> $keys */
        $keys = [
            [
                'table'      => $replacements['__ROLE_USER_TABLE__'],
                'constraint' => $replacements['__FK_ROLE_USER_ROLE__'],
                'sql'        => 'ALTER TABLE `__ROLE_USER_TABLE__` ADD CONSTRAINT `__FK_ROLE_USER_ROLE__` FOREIGN KEY (`role_id`) REFERENCES `__ROLE_TABLE__` (`id`) ON DELETE CASCADE',
            ],
            [
                'table'      => $replacements['__ROLE_RULE_TABLE__'],
                'constraint' => $replacements['__FK_ROLE_RULE_ROLE__'],
                'sql'        => 'ALTER TABLE `__ROLE_RULE_TABLE__` ADD CONSTRAINT `__FK_ROLE_RULE_ROLE__` FOREIGN KEY (`role_id`) REFERENCES `__ROLE_TABLE__` (`id`) ON DELETE CASCADE',
            ],
            [
                'table'      => $replacements['__ROLE_RULE_TABLE__'],
                'constraint' => $replacements['__FK_ROLE_RULE_RULE__'],
                'sql'        => 'ALTER TABLE `__ROLE_RULE_TABLE__` ADD CONSTRAINT `__FK_ROLE_RULE_RULE__` FOREIGN KEY (`rule_id`) REFERENCES `__RULE_TABLE__` (`id`) ON DELETE CASCADE',
            ],
        ];

        foreach ($keys as $key) {
            try {
                $exists = $this->connection()->query(
                    'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? LIMIT 1',
                    [$key['table'], $key['constraint']]
                );

                if ($exists !== []) {
                    continue;
                }

                $this->connection()->execute(strtr($key['sql'], $replacements));
                $output->writeln('<info>Foreign key added: ' . $key['constraint'] . '</info>');
            } catch (\Throwable $e) {
                $output->writeln('<comment>Skip foreign key ' . $key['constraint'] . ': ' . $e->getMessage() . '</comment>');
            }
        }
    }

    private function constraintName(string $table, string $column): string
    {
        $name = 'fk_' . $table . '_' . $column;

        return strlen($name) > 64 ? substr($name, 0, 64) : $name;
    }
}
