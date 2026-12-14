<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        // Create 100 clients using ClientFactory
        // Client::factory()->count(100)->create();
        // Create 25 clients using ClientFactory
        Client::factory()->count(25)->create();
    }
}
