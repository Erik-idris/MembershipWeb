<?php

namespace Database\Seeders;

use App\Support\PortalSchemaManager;
use Illuminate\Database\Seeder;

class ServerSetupSeeder extends Seeder
{
    public function run(): void
    {
        $changes = PortalSchemaManager::syncSchema();
        foreach ($changes as $msg) {
            $this->command?->info($msg);
        }
        $this->command?->info('ServerSetupSeeder completed successfully.');
    }
}
