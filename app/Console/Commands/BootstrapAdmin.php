<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class BootstrapAdmin extends Command
{
    protected $signature = 'cargotrace:bootstrap-admin {--from-env : Read one-time credentials from deployment secrets}';

    protected $description = 'Create the first administrator without demo credentials';

    public function handle(): int
    {
        if (User::query()->where('role', 'admin')->exists()) {
            $this->warn('An administrator already exists; no account was changed.');

            return self::SUCCESS;
        }

        if ($this->option('from-env')) {
            $data = [
                'name' => getenv('BOOTSTRAP_ADMIN_NAME') ?: '',
                'email' => getenv('BOOTSTRAP_ADMIN_EMAIL') ?: '',
                'password' => getenv('BOOTSTRAP_ADMIN_PASSWORD') ?: '',
            ];
        } else {
            if (! $this->input->isInteractive()) {
                $this->error('Use an interactive terminal or --from-env with deployment secrets.');

                return self::FAILURE;
            }

            $data = [
                'name' => $this->ask('Administrator name'),
                'email' => $this->ask('Administrator email'),
                'password' => $this->secret('Password (hidden)'),
            ];

            if ($data['password'] !== $this->secret('Confirm password (hidden)')) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($data): bool {
            if (User::query()->where('role', 'admin')->exists()) {
                return false;
            }

            User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'admin',
            ]);

            return true;
        });

        $this->info($created ? 'Initial administrator created.' : 'An administrator already exists; no account was changed.');

        return self::SUCCESS;
    }
}
