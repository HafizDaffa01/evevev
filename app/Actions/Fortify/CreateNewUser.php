<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\StationStatus;
use App\Enums\UserRole;
use App\Models\Station;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $isOwner = ($input['role'] ?? null) === UserRole::Owner->value;

        Validator::make($input, [
            ...$this->profileRules(),
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['nullable', 'string', Rule::in([UserRole::User->value, UserRole::Owner->value])],
            'station_name' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
            'station_brand' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
            'station_address' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
            'station_city' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
            'station_province' => ['nullable', 'string', 'max:255'],
            'station_postal_code' => ['nullable', 'string', 'max:10'],
            'station_operating_hours' => ['nullable', 'string', 'max:255'],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input, $isOwner): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'phone' => $input['phone'] ?? null,
            ]);

            // Sign-up may only ever choose driver or partner; admin stays privileged.
            if (isset($input['role']) && $input['role'] === UserRole::Owner->value) {
                $user->assignRole(UserRole::Owner);
            }

            if ($isOwner) {
                Station::create([
                    'owner_id' => $user->id,
                    'name' => $input['station_name'],
                    'brand' => $input['station_brand'],
                    'address' => $input['station_address'],
                    'city' => $input['station_city'],
                    'province' => $input['station_province'] ?? null,
                    'postal_code' => $input['station_postal_code'] ?? null,
                    'operating_hours' => ($input['station_operating_hours'] ?? null) ?: '24 Jam',
                    'status' => StationStatus::Active,
                ]);
            }

            // Verification is disabled for the simulation: sign users in immediately.
            $user->forceFill(['email_verified_at' => now()])->save();

            Wallet::forUser($user);

            return $user;
        });
    }
}
