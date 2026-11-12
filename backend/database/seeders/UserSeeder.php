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
                'name' => 'Company Admin',
                'phone' => '01700000001',
                'password' => env('SEED_ADMIN_PASSWORD', 'Admin@12345'),
                'role' => User::ROLE_ADMIN,
                'status' => 'active',
            ]
        );

        // 2. Team members (name, email, phone, skill)
        $teamMembers = [
            ['name' => 'Sample Team Member', 'email' => 'team@webdesign.test', 'phone' => '01700000002', 'skill' => 'Frontend Developer'],
            ['name' => 'Arif Hossain', 'email' => 'arif@webdesign.test', 'phone' => '01700000011', 'skill' => 'Backend Developer'],
            ['name' => 'Sadia Islam', 'email' => 'sadia@webdesign.test', 'phone' => '01700000012', 'skill' => 'UI/UX Designer'],
            ['name' => 'Mehedi Hasan', 'email' => 'mehedi@webdesign.test', 'phone' => '01700000013', 'skill' => 'Full Stack Developer'],
            ['name' => 'Tasnia Rahman', 'email' => 'tasnia@webdesign.test', 'phone' => '01700000014', 'skill' => 'Content Writer'],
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
            ['name' => 'Sample Customer', 'email' => 'customer@webdesign.test', 'phone' => '01700000003'],
            ['name' => 'Rahim Uddin', 'email' => 'rahim@demo.test', 'phone' => '01800000001'],
            ['name' => 'Nusrat Jahan', 'email' => 'nusrat@demo.test', 'phone' => '01800000002'],
            ['name' => 'Karim Ahmed', 'email' => 'karim@demo.test', 'phone' => '01800000003'],
            ['name' => 'Farhana Akter', 'email' => 'farhana@demo.test', 'phone' => '01800000004'],
            ['name' => 'Tanvir Alam', 'email' => 'tanvir@demo.test', 'phone' => '01800000005'],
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
