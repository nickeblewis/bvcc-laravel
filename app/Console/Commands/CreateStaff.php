<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Creates a staff login. With no options it asks for each detail. With
 * --name and --email (and optionally --role) it asks nothing, for hosts whose
 * command runner can't answer prompts (Laravel Cloud): it sets a random
 * password and prints a password-reset link instead, so no password ends up
 * in the host's command log.
 */
#[Signature('bvcc:staff {--name= : Full name} {--email= : Email address} {--role=admin : Staff role}')]
#[Description('Create a staff login for the admin panel (use this for the first administrator)')]
class CreateStaff extends Command
{
    public function handle(): int
    {
        $unattended = filled($this->option('name')) && filled($this->option('email'));

        $data = $unattended ? [
            'name' => (string) $this->option('name'),
            'email' => (string) $this->option('email'),
            'role' => (string) $this->option('role'),
            'password' => Str::password(32),
        ] : [
            'name' => text('Name', required: true),
            'email' => text('Email', required: true),
            'role' => select('Role', collect(UserRole::staff())->mapWithKeys(fn (UserRole $r) => [$r->value => $r->getLabel()])->all(), UserRole::Admin->value),
            'password' => password('Password', required: true),
        ];

        $validator = Validator::make($data, [
            'email' => ['email', 'unique:users,email'],
            'role' => [Rule::in(array_map(fn (UserRole $r) => $r->value, UserRole::staff()))],
            'password' => [Password::defaults()],
        ]);

        if ($validator->fails()) {
            $this->error(implode(' ', $validator->errors()->all()));

            return self::FAILURE;
        }

        $user = User::create($data);
        $user->markEmailAsVerified();

        $this->info('Created. They can sign in at '.url('/admin'));

        if ($unattended) {
            $token = PasswordBroker::broker()->createToken($user);
            $minutes = config('auth.passwords.users.expire');

            $this->line("Set a password within {$minutes} minutes at:");
            $this->line(route('password.reset', ['token' => $token, 'email' => $user->email]));
        }

        return self::SUCCESS;
    }
}
