<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AuditService;
use App\Services\WorkspaceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Bootstraps the initial platform owner account via CLI without any hardcoded default credentials (T03).
 */
class CreateOwnerCommand extends Command
{
    protected $signature = 'nk:create-owner
        {--name= : Full name of the owner account}
        {--email= : Email address of the owner account}';

    protected $description = 'Bootstrap the NK Studio owner account without default credentials';

    public function handle(WorkspaceService $workspaces, AuditService $audit): int
    {
        if (User::query()->where('role', UserRole::Owner->value)->exists()) {
            $this->error('An owner account already exists. Refusing to create a second owner.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Owner full name'));
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Owner email address'))));
        $password = (string) $this->secret('Owner password (min 12 chars, letters & numbers)');
        $passwordConfirmation = (string) $this->secret('Confirm owner password');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'confirmed', Password::min(12)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $owner = DB::transaction(function () use ($name, $email, $password, $workspaces, $audit): User {
            $owner = User::query()->create([
                'name' => trim($name),
                'email' => $email,
                'password' => $password,
                'role' => UserRole::Owner,
                'status' => UserStatus::Active,
            ]);

            $owner->forceFill(['email_verified_at' => now()])->save();

            $workspace = $workspaces->ensurePersonalWorkspace($owner);

            $audit->record(
                action: 'owner.bootstrapped',
                workspace: $workspace,
                actor: $owner,
                target: $owner,
                metadata: ['email' => $owner->email],
            );

            return $owner;
        });

        $this->info("Owner account created for {$owner->email} with personal workspace provisioned.");

        return self::SUCCESS;
    }
}
