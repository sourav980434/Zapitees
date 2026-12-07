<?php

namespace Tests\Feature;

use App\Services\CatalogImporter;
use Database\Seeders\ModuleConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed(ModuleConfigSeeder::class);
        app(CatalogImporter::class)->import();

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
