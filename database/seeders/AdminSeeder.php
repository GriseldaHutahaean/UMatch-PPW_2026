<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Seeds missing authorized UMatch Admin accounts without changing existing users.
 *
 * Run with: php artisan db:seed --class=AdminSeeder
 */
class AdminSeeder extends Seeder
{
<<<<<<< Updated upstream
    /**
     * The four authorized admin accounts.
     *
     * @var array<int, array{name: string, username: string, password: string}>
     */
    private const ADMIN_ACCOUNTS = [
        ['name' => 'Griselda', 'username' => 'griselda', 'password' => 'admin123'],
        ['name' => 'Swasti',   'username' => 'swasti',   'password' => 'admin123'],
        ['name' => 'Laura',    'username' => 'laura',     'password' => 'admin123'],
        ['name' => 'Nicolas',  'username' => 'nicolas',   'password' => 'admin123'],
    ];

    
=======
>>>>>>> Stashed changes
    public function run(): void
    {
        $accounts = config('umatch.admin_accounts', []);
        $password = config('umatch.admin_seed_password');

        if (! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException('Set ADMIN_SEED_PASSWORD in .env to a value of at least 12 characters before seeding Admin accounts.');
        }

        DB::transaction(function () use ($accounts, $password): void {
            $adminRole = Role::query()->firstOrCreate(['nama_role' => 'admin']);

            foreach ($accounts as $username => $account) {
                $user = User::query()->where('username_admin', $username)->first();

                if ($user !== null) {
                    if (! $user->hasRole('admin')) {
                        throw new RuntimeException("The existing account for {$username} is not an Admin. No account data was changed.");
                    }

                    continue;
                }

                if (User::query()->where('email', $account['email'])->exists()) {
                    throw new RuntimeException("The email {$account['email']} is already assigned to another user. No account data was changed.");
                }

                $user = User::query()->create([
                    'nama' => $account['name'],
                    'email' => $account['email'],
                    'username_admin' => $username,
                    'password' => $password,
                    'status_akun' => 'aktif',
                ]);

                $user->roles()->attach($adminRole->getKey(), ['tanggal_aktif' => now()]);
            }
        });
    }
}
