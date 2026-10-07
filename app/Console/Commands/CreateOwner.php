<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class CreateOwner extends Command
{
    protected $signature = 'college:create-owner {--email=} {--name=} {--generate-password : Generate local preview credentials in a private file}';

    protected $description = 'Create the first college owner account securely';

    public function handle(): int
    {
        if (User::where('role', 'owner')->exists()) {
            $this->error('An owner already exists. Use the staff screen to manage accounts.');

            return self::FAILURE;
        }
        $generate = $this->option('generate-password');
        if ($generate && (app()->isProduction() || ! config('college.demo'))) {
            $this->error('Generated preview credentials are allowed only in a local demo.');

            return self::FAILURE;
        }
        $password = $generate ? 'Sc1!'.Str::password(28) : $this->secret('Choose a password (at least 12 characters)');
        $data = [
            'name' => $this->option('name') ?: $this->ask('Your name'),
            'email' => Str::lower((string) ($this->option('email') ?: $this->ask('Your email'))),
            'password' => $password,
            'password_confirmation' => $generate ? $password : $this->secret('Confirm password'),
        ];
        $validator = Validator::make($data, [
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:254|unique:users',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        DB::transaction(function () use ($validator, $generate, $password, $data): void {
            $user = new User(collect($validator->validated())->only(['name', 'email', 'password'])->all());
            $user->role = 'owner';
            $user->is_active = true;
            $user->save();
            if ($generate) {
                if (! Storage::disk('local')->put('initial-owner-credentials.txt', 'Email: '.$data['email']."\nPassword: ".$password."\n\nChange this password under My account after signing in.\n")) {
                    throw new RuntimeException('Could not save the private preview credential file.');
                }
                chmod(Storage::disk('local')->path('initial-owner-credentials.txt'), 0600);
            }
        });
        $this->info('Owner created. Sign in at /admin/login.');
        if ($generate) {
            $this->info('Preview credentials saved privately to storage/app/private/initial-owner-credentials.txt.');
        }

        return self::SUCCESS;
    }
}
