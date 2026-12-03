<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\command;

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
        $sql        = (string) file_get_contents($file);

        $lines = preg_split('/\r\n|\n|\r/', $sql) ?: [];
        $lines = array_filter($lines, static fn (string $line): bool => !str_starts_with(trim($line), '--'));

        $statements = array_filter(array_map('trim', explode(';', implode("\n", $lines))));

        foreach ($statements as $statement) {
            $this->connection()->execute(str_replace('__PREFIX__', $prefix, $statement));
        }

        $this->ensureForeignKeys($prefix, $output);

        $output->writeln('<info>Auth tables installed, prefix: ' . ($prefix === '' ? '(none)' : $prefix) . '</info>');

        return 0;
    }

    /**
     * 幂等补充外键。仅 MySQL 的 information_schema 可用时执行。
     */
    protected function ensureForeignKeys(string $prefix, Output $output): void
    {
        /** @var list<array{table: string, constraint: string, sql: string}> $keys */
        $keys = [
            [
                'table'      => $prefix . 'auth_role_user',
                'constraint' => $prefix . 'fk_auth_role_user_role',
                'sql'        => 'ALTER TABLE `__PREFIX__auth_role_user` ADD CONSTRAINT `__PREFIX__fk_auth_role_user_role` FOREIGN KEY (`role_id`) REFERENCES `__PREFIX__auth_role` (`id`) ON DELETE CASCADE',
            ],
            [
                'table'      => $prefix . 'auth_role_rule',
                'constraint' => $prefix . 'fk_auth_role_rule_role',
                'sql'        => 'ALTER TABLE `__PREFIX__auth_role_rule` ADD CONSTRAINT `__PREFIX__fk_auth_role_rule_role` FOREIGN KEY (`role_id`) REFERENCES `__PREFIX__auth_role` (`id`) ON DELETE CASCADE',
            ],
            [
                'table'      => $prefix . 'auth_role_rule',
                'constraint' => $prefix . 'fk_auth_role_rule_rule',
                'sql'        => 'ALTER TABLE `__PREFIX__auth_role_rule` ADD CONSTRAINT `__PREFIX__fk_auth_role_rule_rule` FOREIGN KEY (`rule_id`) REFERENCES `__PREFIX__auth_rule` (`id`) ON DELETE CASCADE',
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

                $this->connection()->execute(str_replace('__PREFIX__', $prefix, $key['sql']));
                $output->writeln('<info>Foreign key added: ' . $key['constraint'] . '</info>');
            } catch (\Throwable $e) {
                $output->writeln('<comment>Skip foreign key ' . $key['constraint'] . ': ' . $e->getMessage() . '</comment>');
            }
        }
    }
}
