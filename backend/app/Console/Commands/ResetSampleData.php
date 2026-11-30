<?php

namespace App\Console\Commands;

use App\Support\SampleData;
use Illuminate\Console\Command;
use RuntimeException;

class ResetSampleData extends Command
{
    protected $signature = 'sample:reset {--yes : 削除の確認を省略する}';

    protected $description = '管理者adminを残し、開発DBのサンプル・社員データを物理削除する';

    public function handle(SampleData $samples): int
    {
        try {
            $samples->ensureDevelopmentEnvironment();
            if (! $this->option('yes') && ! $this->confirm('管理者adminを残し、社員・店舗・領収書など（手入力分を含む）を完全に削除しますか？')) {
                $this->info('変更せず終了しました。');

                return self::SUCCESS;
            }

            $samples->reset();
            $this->info('管理者adminを残して、ほかの業務データとサンプル画像を削除しました。テーブル・Migration履歴は残しています。');

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
