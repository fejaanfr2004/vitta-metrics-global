<?php

namespace App\Console\Commands;

use App\Models\PlatformAdministrator;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:bootstrap-platform-administrator')]
#[Description('Securely create the first platform administrator')]
class BootstrapPlatformAdministrator extends Command
{
    public function handle(): int
    {
        // Allow initial setup only when no accounts exist.
        if (User::query()->exists() || PlatformAdministrator::query()->exists()) {
            $this->error('Bootstrap is closed. A user or administrator record already exists.');

            return self::FAILURE;
        }

        // Collect administrator details.
        $name = trim((string) $this->ask('Administrator name'));

        if ($name === '') {
            $this->error('Name cannot be empty.');
            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Administrator email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please enter a valid email address.');
            return self::FAILURE;
        }

        $password = $this->secret('Enter administrator password');

        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Password must contain at least 12 characters.');
            return self::FAILURE;
        }

        $confirmation = $this->secret('Confirm administrator password');

        if (! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('Passwords do not match.');
            return self::FAILURE;
        }

        // Prevent simultaneous bootstrap executions.
        $lockName = 'vitta_platform_admin_bootstrap';

        $lock = DB::selectOne(
            'SELECT GET_LOCK(?, 10) AS acquired',
            [$lockName]
        );

        if ((int) ($lock->acquired ?? 0) !== 1) {
            $this->error('Could not acquire the administrator setup lock.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password) {

                // Check again after acquiring the lock.
                if (User::query()->exists() ||
                    PlatformAdministrator::query()->exists()) {
                    throw new \RuntimeException(
                        'Bootstrap is already completed.'
                    );
                }

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                ]);

                PlatformAdministrator::create([
                    'user_id' => $user->id,
                    'granted_by' => null,
                    'revoked_by' => null,
                    'status' => 'active',
                    'granted_at' => now(),
                    'grant_reason' => 'Initial platform administrator bootstrap',
                ]);

                $this->newLine();
                $this->info('Platform administrator created successfully.');
                $this->line('Name: '.$user->name);
                $this->line('Email: '.$user->email);
                $this->line('Administrator access: Active');
            });

            return self::SUCCESS;

        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;

        } finally {
            DB::selectOne(
                'SELECT RELEASE_LOCK(?) AS released',
                [$lockName]
            );
        }
    }
}
