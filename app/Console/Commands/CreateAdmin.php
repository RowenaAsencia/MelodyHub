<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'melodyhub:admin';

    protected $description = 'Create an admin account';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Full name'),
            'username' => $this->ask('Username'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (at least 8 characters, hidden while typing)'),
        ];

        $validator = Validator::make($data, [
            'name' => 'required|max:255',
            'username' => 'required|alpha_dash|max:50|unique:users',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|min:8',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create($data + ['role' => 'admin', 'is_active' => true]);
        $this->info('Admin account created.');

        return self::SUCCESS;
    }
}
