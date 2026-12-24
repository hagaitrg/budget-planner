<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Budget\SeedDefaultTemplatesForUser;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SeedDefaultTemplatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'budget:seed-defaults {email : Email user yang akan diisi template default}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the 8 default allocation templates for an existing user';

    /**
     * Execute the console command.
     */
    public function handle(SeedDefaultTemplatesForUser $action): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->components->error('User tidak ditemukan.');

            return self::FAILURE;
        }

        $created = $action->handle($user);

        if ($created > 0) {
            $this->components->info("Berhasil menambahkan {$created} pos template default.");
        } else {
            $this->components->info('User sudah memiliki pos template. Tidak ada perubahan.');
        }

        return self::SUCCESS;
    }
}
