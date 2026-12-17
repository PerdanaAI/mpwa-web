<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Installer
{
    public const MIN_PHP = '8.2.0';

    public function requirements(): array
    {
        $extensions = ['openssl', 'pdo', 'pdo_mysql', 'mbstring', 'tokenizer', 'xml', 'ctype', 'json', 'curl', 'fileinfo', 'zip', 'bcmath'];
        $paths = ['.env' => base_path('.env'), 'storage' => storage_path(), 'bootstrap/cache' => base_path('bootstrap/cache')];

        $result = [
            'php' => ['required' => self::MIN_PHP, 'current' => PHP_VERSION, 'ok' => version_compare(PHP_VERSION, self::MIN_PHP, '>=')],
            'extensions' => [],
            'paths' => [],
        ];

        foreach ($extensions as $extension) {
            $result['extensions'][$extension] = extension_loaded($extension);
        }

        foreach ($paths as $label => $path) {
            $result['paths'][$label] = file_exists($path) ? is_writable($path) : is_writable(dirname($path));
        }

        $result['ok'] = $result['php']['ok']
            && !in_array(false, $result['extensions'], true)
            && !in_array(false, $result['paths'], true);

        return $result;
    }

    public function connect(array $database, bool $createIfMissing = false): \PDO
    {
        $host = (string) ($database['host'] ?? '127.0.0.1');
        $port = (int) ($database['port'] ?? 3306) ?: 3306;
        $name = (string) ($database['database'] ?? '');
        $options = [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 6];

        try {
            return new \PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", (string) $database['username'], (string) ($database['password'] ?? ''), $options);
        } catch (\PDOException $exception) {
            if (!$createIfMissing || (int) $exception->getCode() !== 1049) {
                throw $exception;
            }
            $server = new \PDO("mysql:host={$host};port={$port};charset=utf8mb4", (string) $database['username'], (string) ($database['password'] ?? ''), $options);
            $server->exec('CREATE DATABASE `' . str_replace('`', '', $name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            return new \PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", (string) $database['username'], (string) ($database['password'] ?? ''), $options);
        }
    }

    public function useDatabase(array $database): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $database['host'],
            'database.connections.mysql.port' => (int) ($database['port'] ?? 3306) ?: 3306,
            'database.connections.mysql.database' => $database['database'],
            'database.connections.mysql.username' => $database['username'],
            'database.connections.mysql.password' => $database['password'] ?? '',
        ]);
        DB::purge('mysql');
        DB::reconnect('mysql');
    }

    public function hasUsers(): bool
    {
        return Schema::hasTable('users') && DB::table('users')->exists();
    }

    public function migrate(): void
    {
        Artisan::call('migrate', ['--force' => true]);
    }

    public function createAdmin(array $admin): User
    {
        return User::create([
            'username' => $admin['username'],
            'email' => $admin['email'],
            'password' => bcrypt($admin['password']),
            'api_key' => Str::random(30),
            'chunk_blast' => 0,
            'level' => 'admin',
            'status' => 'active',
            'limit_device' => 10,
            'active_subscription' => 'lifetime',
            'timezone' => config('app.timezone', 'UTC'),
        ]);
    }

    public function seedPlans(): void
    {
        if (Schema::hasTable('plans') && !DB::table('plans')->exists()) {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\PlansSeeder', '--force' => true]);
        }
    }

    public function writeEnvironment(array $database, array $server, string $appUrl): void
    {
        setEnv('DB_HOST', (string) $database['host']);
        setEnv('DB_PORT', (string) ((int) ($database['port'] ?? 3306) ?: 3306));
        setEnv('DB_DATABASE', (string) $database['database']);
        setEnv('DB_USERNAME', (string) $database['username']);
        setEnv('DB_PASSWORD', (string) ($database['password'] ?? ''));
        setEnv('TYPE_SERVER', $server['type']);
        setEnv('PORT_NODE', (string) $server['port']);
        setEnv('WA_URL_SERVER', $server['url']);

        $current = (string) env('APP_URL', '');
        if ($current === '' || str_contains($current, 'localhost') && !str_contains($appUrl, 'localhost')) {
            setEnv('APP_URL', $appUrl);
        }

        if (!config('app.key')) {
            Artisan::call('key:generate', ['--force' => true]);
        }

        setEnv('APP_INSTALLED', 'true');
    }

    public function serverUrl(string $type, int $port, ?string $custom, string $origin): string
    {
        return match ($type) {
            'other' => rtrim((string) $custom, '/') . ':' . $port,
            'hosting' => $origin,
            default => 'http://localhost:' . $port,
        };
    }
}
