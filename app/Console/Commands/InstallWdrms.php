<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PDO;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Cài đặt nhanh WDRMS trên Laragon:
 *   php artisan wdrms:install
 *   php artisan wdrms:install --db=wdrms --user=root --password= --url=http://wdrms.test
 */
class InstallWdrms extends Command
{
    protected $signature = 'wdrms:install
        {--db=wdrms : Tên database MySQL}
        {--host=127.0.0.1} {--port=3306}
        {--user=root} {--password= : Mật khẩu MySQL (Laragon mặc định để trống)}
        {--url=http://wdrms.test : APP_URL}
        {--no-seed : Không tạo dữ liệu mẫu}';

    protected $description = 'Cấu hình .env, tạo database MySQL, chạy migration + seeder cho WDRMS';

    public function handle(): int
    {
        $this->info('== Cài đặt WDRMS – Wedding Dress Rental Management System ==');
        $base = base_path();
        $env = $base . DIRECTORY_SEPARATOR . '.env';
        if (! file_exists($env)) {
            copy($base . DIRECTORY_SEPARATOR . '.env.example', $env);
        }

        $o = $this->options();
        $values = [
            'APP_NAME' => '"WDRMS"',
            'APP_ENV' => 'local',
            'APP_DEBUG' => 'true',
            'APP_URL' => $o['url'],
            'APP_LOCALE' => 'vi',
            'APP_FALLBACK_LOCALE' => 'en',
            'APP_TIMEZONE' => 'Asia/Ho_Chi_Minh',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $o['host'],
            'DB_PORT' => $o['port'],
            'DB_DATABASE' => $o['db'],
            'DB_USERNAME' => $o['user'],
            'DB_PASSWORD' => (string) $o['password'],
            'SESSION_DRIVER' => 'database',
            'CACHE_STORE' => 'file',
            'MAIL_MAILER' => 'log',
            'FILESYSTEM_DISK' => 'local',
        ];
        $content = file_get_contents($env);
        foreach ($values as $key => $value) {
            $line = $key . '=' . $value;
            $pattern = '/^#?\s*' . preg_quote($key, '/') . '=.*$/m';
            $content = preg_match($pattern, $content) ? preg_replace($pattern, $line, $content, 1) : rtrim($content) . PHP_EOL . $line . PHP_EOL;
        }
        if (! preg_match('/^APP_KEY=base64:.+$/m', $content)) {
            $key = 'base64:' . base64_encode(random_bytes(32));
            $content = preg_match('/^APP_KEY=.*$/m', $content) ? preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $content) : "APP_KEY=$key\n" . $content;
        }
        file_put_contents($env, $content);
        $this->line('✔ Đã cập nhật file .env');

        try {
            $pdo = new PDO("mysql:host={$o['host']};port={$o['port']}", $o['user'], (string) $o['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $db = str_replace('`', '', $o['db']);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->line("✔ Database `{$db}` sẵn sàng");
        } catch (\Throwable $e) {
            $this->error('Không kết nối được MySQL: ' . $e->getMessage());
            $this->warn('Hãy bật MySQL trong Laragon (Start All) rồi chạy lại lệnh.');

            return self::FAILURE;
        }

        // Chạy các bước tiếp theo trong tiến trình mới để nạp cấu hình .env vừa ghi.
        $php = (new PhpExecutableFinder())->find() ?: 'php';
        $steps = [
            ['config:clear'],
            ['migrate:fresh', '--force'] + ($o['no-seed'] ? [] : [2 => '--seed']),
            ['storage:link', '--force'],
            ['optimize:clear'],
        ];
        foreach ($steps as $args) {
            $this->line('→ php artisan ' . implode(' ', $args));
            $process = new Process(array_merge([$php, 'artisan'], array_values($args)), $base, null, null, 600);
            $process->run(fn ($type, $buffer) => $this->output->write($buffer));
            if (! $process->isSuccessful() && $args[0] !== 'storage:link') {
                $this->error('Bước "' . $args[0] . '" thất bại.');

                return self::FAILURE;
            }
        }

        $this->newLine();
        $this->info('🎉 Cài đặt hoàn tất! Mở ' . $o['url'] . ' (hoặc http://localhost/' . Str::afterLast($base, DIRECTORY_SEPARATOR) . '/public)');
        $this->table(['Vai trò', 'Email', 'Mật khẩu'], [
            ['Administrator', 'admin@wdrms.vn', 'Password@123'],
            ['Manager', 'manager@wdrms.vn', 'Password@123'],
            ['Staff', 'staff@wdrms.vn', 'Password@123'],
            ['Rental Staff', 'rental@wdrms.vn', 'Password@123'],
            ['Cashier', 'cashier@wdrms.vn', 'Password@123'],
            ['Inventory Staff', 'inventory@wdrms.vn', 'Password@123'],
            ['Customer', 'customer@wdrms.vn', 'Password@123'],
        ]);

        return self::SUCCESS;
    }
}
