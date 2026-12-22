<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts (development only - change the passwords before any real use).
 *
 *   Admin:         admin@webdesign.test     password from SEED_ADMIN_PASSWORD (default Admin@12345)
 *   Team members:  team@webdesign.test and 4 more, all with password Team@12345
 *   Customers:     customer@webdesign.test and 5 more, all with password Customer@12345
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. The admin
        User::updateOrCreate(
            ['email' => 'admin@webdesign.test'],
            [
                'name' => 'Tahmid Rahman',
                'phone' => '01711482615',
                'password' => env('SEED_ADMIN_PASSWORD', 'Admin@12345'),
                'role' => User::ROLE_ADMIN,
                'status' => 'active',
            ]
        );

        // 2. Team members (name, email, phone, skill)
        $teamMembers = [
            ['name' => 'Rafiul Islam', 'email' => 'team@webdesign.test', 'phone' => '01819347206', 'skill' => 'Frontend Developer'],
            ['name' => 'Arif Hossain', 'email' => 'arif@webdesign.test', 'phone' => '01722563981', 'skill' => 'Backend Developer'],
            ['name' => 'Sadia Islam', 'email' => 'sadia@webdesign.test', 'phone' => '01915270438', 'skill' => 'UI/UX Designer'],
            ['name' => 'Mehedi Hasan', 'email' => 'mehedi@webdesign.test', 'phone' => '01676819254', 'skill' => 'Full Stack Developer'],
            ['name' => 'Tasnia Rahman', 'email' => 'tasnia@webdesign.test', 'phone' => '01558602117', 'skill' => 'Content Writer'],
        ];

        foreach ($teamMembers as $member) {
            User::updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'phone' => $member['phone'],
                    'password' => 'Team@12345',
                    'role' => User::ROLE_TEAM_MEMBER,
                    'status' => 'active',
                    'skill' => $member['skill'],
                ]
            );
        }

        // 3. Customers (name, email, phone)
        $customers = [
            ['name' => 'Imran Chowdhury', 'email' => 'customer@webdesign.test', 'phone' => '01712906354'],
            ['name' => 'Rahim Uddin', 'email' => 'rahim@demo.test', 'phone' => '01813652470'],
            ['name' => 'Nusrat Jahan', 'email' => 'nusrat@demo.test', 'phone' => '01914738260'],
            ['name' => 'Karim Ahmed', 'email' => 'karim@demo.test', 'phone' => '01675240913'],
            ['name' => 'Farhana Akter', 'email' => 'farhana@demo.test', 'phone' => '01558317492'],
            ['name' => 'Tanvir Alam', 'email' => 'tanvir@demo.test', 'phone' => '01309645128'],
        ];

        foreach ($customers as $customer) {
            User::updateOrCreate(
                ['email' => $customer['email']],
                [
                    'name' => $customer['name'],
                    'phone' => $customer['phone'],
                    'password' => 'Customer@12345',
                    'role' => User::ROLE_CUSTOMER,
                    'status' => 'active',
                ]
            );
        }
    }
}
