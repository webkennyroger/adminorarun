<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Notifications\UserRegistered;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->after(function ($validator) use ($input) {
            if (User::isSuperAdminEmail($input['email'] ?? null)) {
                $validator->errors()->add('email', 'Este e-mail não pode ser usado no cadastro.');
            }
        })->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        // Notify Admin
        $admin = User::where('email', config('app.super_admin_email'))->first();
        if ($admin) {
            $admin->notify(new UserRegistered($user));
        }

        return $user;
    }
}
