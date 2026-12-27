<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class InitDb extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:init {--email=admin@apcs.dz} {--role=admin : admin, operator or transiter}';

    /**
     * The console command description.
     *
     * @var string
     */

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a user account (an admin by default)';



    /**
     * Execute the console command.
     */
    public function handle()
    {
        $role = $this->option('role');
        $email = $this->option('email');

        if (!in_array($role, ['admin', 'operator', 'transiter'])) {
            $this->error("Unknown role: {$role}");
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("{$email} already exists");
            return self::FAILURE;
        }

        $name = $this->ask('Name');
        $password = $this->secret('Password');

        if (!$name || !$password) {
            $this->error('Name and password are required');
            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
        ]);

        $this->info("{$role} account created: {$email}");

        return self::SUCCESS;
    }
}
