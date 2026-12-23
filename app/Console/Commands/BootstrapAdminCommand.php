<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Bootstraps the first authorized administrator of the HR Management System.
 *
 * Intended for initial installation only. After the first account exists,
 * user accounts are created and managed through the administrative UI by
 * users with the manage_users and assign_roles permissions.
 *
 * Never supply real production passwords through command history or logs.
 * Consider piping the password via --password= or interactive prompts.
 */
class BootstrapAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hr:bootstrap
        {--name= : The administrator full name}
        {--email= : The administrator email address}
        {--password= : The administrator password (min. 8 characters)}
        {--role=bod : The initial role to assign}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bootstrap the first authorized administrator (BOD by default)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        if (User::count() > 0) {
            $this->error('An administrator already exists. User accounts are managed through the administrative UI.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?? $this->ask('Administrator full name');
        $email = $this->option('email') ?? $this->ask('Administrator email address');
        $role = $this->option('role') ?? 'bod';
        $password = $this->option('password') ?? $this->secret('Administrator password (min. 8 characters)');

        if (! Role::where('name', $role)->where('guard_name', 'web')->exists()) {
            $this->error(sprintf('Role "%s" does not exist. Run php artisan db:seed first.', $role));

            return self::FAILURE;
        }

        if (Str::length($password) < 8) {
            $this->error('The password must be at least 8 characters long.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $user->assignRole($role);

        $this->info(sprintf(
            'Administrator account created: %s (%s) with role "%s".',
            $user->name,
            $user->email,
            $role
        ));
        $this->warn('Store the password securely. It is not shown again and is never logged in plaintext.');

        return self::SUCCESS;
    }
}
