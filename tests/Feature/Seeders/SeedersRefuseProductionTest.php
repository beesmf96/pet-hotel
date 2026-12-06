<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DesignReviewSeeder;
use Database\Seeders\E2eSeeder;
use Database\Seeders\HotelOwnerSeeder;
use Database\Seeders\PersonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SeedersRefuseProductionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{class-string}> */
    public static function accountSeeders(): array
    {
        return [
            'database' => [DatabaseSeeder::class],
            'admin' => [AdminUserSeeder::class],
            'hotel owner' => [HotelOwnerSeeder::class],
            'personas' => [PersonaSeeder::class],
            'e2e' => [E2eSeeder::class],
            'design review' => [DesignReviewSeeder::class],
        ];
    }

    #[DataProvider('accountSeeders')]
    public function test_seeder_refuses_to_run_in_production(string $seeder): void
    {
        $this->app['env'] = 'production';

        try {
            // Called directly, as `db:seed --force` would: the command's own
            // "Are you sure?" prompt is skipped by --force on a deploy.
            $this->app->make($seeder)->setContainer($this->app)->__invoke();
            $this->fail('Expected the seeder to refuse.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('never runs in production', $e->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }
}
