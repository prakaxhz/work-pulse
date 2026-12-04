<?php

namespace App\Services;

use App\Jobs\SendEmailJob;
use App\Mail\UserWelcomeMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        DB::transaction(function () use ($user, $data) {

            if (array_key_exists('name', $data)) {
                $user->update([
                    'name' => $data['name'],
                ]);
            }

            $details = array_intersect_key(
                $data,
                array_flip([
                    'dob',
                    'mobile_number',
                    'address',
                ])
            );

            if (! empty($details)) {
                $user->userDetails()->updateOrCreate(
                    [],
                    $details
                );
            }
        });

        return $user->refresh()->load([
            'role:id,name,slug',
            'userDetails',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function getUsers(array $filters, User $authenticatedUser): LengthAwarePaginator
    {
        return User::query()
            ->with([
                'role:id,name,slug',
                'userDetails:id,user_id,code,dob,mobile_number,address',
            ])
            ->whereKeyNot($authenticatedUser->id)
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? null, function ($query, $role) {
                $query->whereHas('role', function ($query) use ($role) {
                    $query->where('slug', $role);
                });
            })
            ->when(
                array_key_exists('is_active', $filters)
                    && $filters['is_active'] !== null,
                function ($query) use ($filters) {
                    $query->where('is_active', $filters['is_active']);
                }
            )
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data): User
    {
        $user = DB::transaction(function () use ($data) {

            $role = Role::where('slug', $data['role'])->firstOrFail();

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
                'role_id' => $role->id,
            ]);

            $code = 'USR-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT);

            $user->userDetails()->create([
                'code' => $code,
                'dob' => $data['dob'] ?? null,
                'mobile_number' => $data['mobile_number'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            return $user->load(['role:id,name,slug', 'userDetails']);
        });

        SendEmailJob::dispatch($user->email, new UserWelcomeMail($user, $data['password']))->afterCommit();

        return $user;
    }

    public function getUserById(int $userId): User
    {
        return User::query()
            ->with([
                'role:id,name,slug',
                'userDetails:id,user_id,code,dob,mobile_number,address',
            ])
            ->findOrFail($userId);
    }

    public function updateUserStatus(User $user, bool $isActive): User
    {
        $user->update([
            'is_active' => $isActive,
        ]);

        return $user->refresh()->load([
            'role:id,name,slug',
            'userDetails',
        ]);
    }
}
