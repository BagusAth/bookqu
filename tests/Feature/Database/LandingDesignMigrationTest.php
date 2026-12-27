<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Domain\Landing\LandingDesign;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** BQ-196: a page made with the former columns keeps its content as a design, also when those columns are dropped later. */
class LandingDesignMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_the_former_landing_page_becomes_a_design(): void
    {
        $migrations = ['--path' => [
            'database/migrations/2026_12_24_230000_add_designs_to_tenant_landing_pages.php',
            'database/migrations/2026_12_27_140000_drop_former_tables_and_columns.php',
        ]];
        Artisan::call('migrate:rollback', $migrations);
        $tenant = Tenant::factory()->create();
        DB::table('tenant_landing_pages')->insert([
            'idtenant' => $tenant->id, 'template' => 'clinic', 'headline' => 'Rapi tiap hari', 'sections' => json_encode(['layanan']),
            'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        Artisan::call('migrate', $migrations);

        $row = DB::table('tenant_landing_pages')->where('idtenant', $tenant->id)->first();
        $design = LandingDesign::normalize(json_decode($row->published, true));
        $this->assertSame($row->draft, $row->published);
        $this->assertSame(['teduh', 'Rapi tiap hari'], [$design['template'], $design['sections'][0]['content']['title']]);
        $this->assertSame(['hero', 'services', 'closing'], array_column(array_values(array_filter($design['sections'], fn (array $section): bool => $section['visible'])), 'id'));
    }
}
