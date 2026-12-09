<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateGradebookAdmin extends Command
{
    protected $signature = 'gradebook:create-admin';

    protected $description = 'Create the first gradebook administrator';

    public function handle(): int
    {
        if (User::query()->withRole(User::ROLE_ADMIN)->exists()) {
            $this->error('An administrator already exists. Create teacher accounts from the admin workspace.');

            return self::FAILURE;
        }

        $name = $this->ask('Administrator name');
        $email = $this->ask('Email address');
        $password = $this->secret('Password (minimum 12 characters)');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $admin = new User;
        $admin->name = $name;
        $admin->email = $email;
        $admin->password = $password;
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->components->info('Administrator account created. Sign in to manage teacher accounts.');

        return self::SUCCESS;
    }
}
