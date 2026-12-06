<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Settle\Testing\FakePaystack;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Thandi Mokoena', 'email' => 'thandi@example.com', 'password' => bcrypt(str()->random(32))]);

        $subscriber = User::create(['name' => 'Sipho Dlamini', 'email' => 'sipho@example.com', 'password' => bcrypt(str()->random(32))]);

        if (config('settle.fake')) {
            // Walk Sipho through a real checkout against the fake gateway so
            // his records look exactly like a customer who paid.
            $checkout = $subscriber->newSubscription('default', 'PLN_plotline_team')->checkout();
            app(FakePaystack::class)->completeCheckout($checkout->reference, succeed: true);
        }
    }
}
