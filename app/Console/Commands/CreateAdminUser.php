<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin
                            {email? : Email address for the administrator}
                            {--name= : Full name for the administrator}
                            {--password= : Password (omit to be prompted securely)}';

    protected $description = 'Create or update a Super Administrator account';

    public function handle(): int
    {
        $role = Role::where('slug', Role::SUPER_ADMIN)->first();

        if (! $role) {
            $this->error('Roles have not been seeded. Run: php artisan db:seed --class=RolePermissionSeeder');

            return self::FAILURE;
        }

        $email = $this->argument('email') ?: $this->ask('Administrator email address');
        $name = $this->option('name') ?: $this->ask('Administrator full name', 'Store Administrator');
        $password = $this->option('password') ?: $this->secret('Administrator password');

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:10'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role_id' => $role->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated').' Super Administrator: '.$user->email);

        return self::SUCCESS;
    }
}
