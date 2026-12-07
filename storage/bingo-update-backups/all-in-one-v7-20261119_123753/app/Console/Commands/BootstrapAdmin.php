<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BootstrapAdmin extends Command
{
    protected $signature = 'bingo:bootstrap-admin {--check : Return success if an administrator already exists}';
    protected $description = 'Safely create the first administrator from environment variables';

    public function handle(): int
    {
        if ($this->option('check')) {
            return User::where('role', 'admin')->exists() ? self::SUCCESS : self::FAILURE;
        }

        if (User::where('role', 'admin')->exists()) {
            $this->info('Administrator already exists; no changes made.');
            return self::SUCCESS;
        }

        $email = env('BINGO_ADMIN_EMAIL');
        $password = env('BINGO_ADMIN_PASSWORD');

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !is_string($password) || strlen($password) < 12) {
            $this->error('Set BINGO_ADMIN_EMAIL and a 12+ character BINGO_ADMIN_PASSWORD in the current process.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password): void {
            $user = User::create([
                'name' => 'Administrator',
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
                'must_change_password' => true,
            ]);
            DB::table('wallets')->insert([
                'user_id' => $user->id,
                'balance_cents' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);

        $this->info('Administrator created. Change the password on first login.');
        return self::SUCCESS;
    }
}
