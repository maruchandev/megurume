<?php

namespace App\Console\Commands;

use App\Support\SampleData;
use Illuminate\Console\Command;
use RuntimeException;

class SetupSampleData extends Command
{
    protected $signature = 'sample:setup
        {--pattern=demo : basic / demo / many / deleted}
        {--users= : ユーザー総数（3〜500、basicでは指定不可）}
        {--restaurants= : 店舗総数（1〜1000、basicでは指定不可）}
        {--seed=2026 : 名前・住所・価格の生成に使う整数}
        {--reset : 管理者adminを残し、ほかの業務データを削除して作り直す}
        {--yes : 削除の確認を省略する}';

    protected $description = '開発用サンプルデータをパターン別にセットアップする';

    public function handle(SampleData $samples): int
    {
        try {
            $samples->ensureDevelopmentEnvironment();
            $pattern = $this->option('pattern');
            if (! in_array($pattern, ['basic', 'demo', 'many', 'deleted'], true)) {
                throw new RuntimeException('--pattern は basic / demo / many / deleted から選んでください。');
            }
            if ($pattern === 'basic' && ($this->option('users') !== null || $this->option('restaurants') !== null)) {
                throw new RuntimeException('basicはユーザー3名・店舗1件固定です。件数指定にはdemoなどを使ってください。');
            }

            $users = $this->number('users', $pattern === 'many' ? 50 : 16, 3, 500);
            $restaurants = $this->number('restaurants', $pattern === 'many' ? 100 : 8, 1, 1000);
            $seed = $this->number('seed', 2026, 0, 2147483647);
            $reset = (bool) $this->option('reset');
            if ($reset && ! $this->option('yes') && ! $this->confirm('管理者adminを残し、社員・店舗・領収書など（手入力分を含む）を削除して作り直しますか？')) {
                $this->info('変更せず終了しました。');

                return self::SUCCESS;
            }

            // 初めて環境を開いた人も、このコマンドでテーブル準備から進められる。
            if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
                return self::FAILURE;
            }
            if ($pattern !== 'basic' && ! is_link(public_path('storage')) && ! file_exists(public_path('storage'))) {
                if ($this->call('storage:link') !== self::SUCCESS) {
                    return self::FAILURE;
                }
            }

            $samples->setup($pattern, $users, $restaurants, $seed, $reset);
            $this->info('サンプルの準備ができました：'.$pattern);
            $this->table(['テーブル', '件数（論理削除分を含む）'], $samples->counts());
            $this->line('基本アカウント：admin / megurume-admin-!、syain1 / 1234、shokai / 4321');
            $this->line('追加アカウント：sample0001以降 / 1234。手順は docs/sample-data.md を参照してください。');

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function number(string $name, int $default, int $minimum, int $maximum): int
    {
        $value = $this->option($name) ?? $default;
        if (filter_var($value, FILTER_VALIDATE_INT) === false || $value < $minimum || $value > $maximum) {
            throw new RuntimeException('--'.$name.' は'.$minimum.'〜'.$maximum.'の整数で指定してください。');
        }

        return (int) $value;
    }
}
