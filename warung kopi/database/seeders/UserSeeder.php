<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $username = config('cashier.username');
        $password = config('cashier.password');
        $name = config('cashier.name', 'Kasir');
        $akunAwal = is_string($username) && trim($username) !== '';

        // Akun dari .env bersifat opsional. Jika diisi, nilainya harus sah.
        if ($akunAwal && (! is_string($password) || mb_strlen($password) < 8
            || ! is_string($name) || trim($name) === ''
            || mb_strlen(trim($username)) > 50)) {
            throw new InvalidArgumentException(
                'Isi MR_COFFEE_CASHIER_USERNAME dan MR_COFFEE_CASHIER_PASSWORD (minimal 8 karakter) di .env; lihat panduan MSP-13.'
            );
        }

        if ($akunAwal) {
            // Do not overwrite an existing team member's account or password.
            $user = User::query()->firstOrCreate(
                ['username' => trim($username)],
                ['name' => trim($name), 'role' => 'kasir', 'is_active' => true, 'password' => $password],
            );

            if ($this->command) {
                $this->command->info($user->wasRecentlyCreated
                    ? 'Akun kasir awal dibuat.'
                    : 'Username sudah ada; akun dan kata sandinya tidak diubah.');
            }
        }

        // Akun demo admin dan kasir untuk presentasi. Tidak menimpa akun lama.
        foreach (config('cashier.demo', []) as $role => $akun) {
            $demoUsername = trim((string) ($akun['username'] ?? ''));
            $demoPassword = (string) ($akun['password'] ?? '');
            $demoName = trim((string) ($akun['name'] ?? ''));

            if ($demoUsername === '' || mb_strlen($demoPassword) < 8 || $demoName === '') {
                continue;
            }

            $demo = User::query()->firstOrCreate(
                ['username' => $demoUsername],
                ['name' => $demoName, 'role' => $role, 'is_active' => true, 'password' => $demoPassword],
            );

            if ($this->command) {
                $this->command->info($demo->wasRecentlyCreated
                    ? "Akun demo {$role} ({$demoUsername}) dibuat."
                    : "Akun demo {$demoUsername} sudah ada; tidak diubah.");
            }
        }
    }
}
