<?php

namespace Tests\Feature\Database;

use App\Models\Member;
use Database\Seeders\BoardSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\MembergroupSeeder;
use Database\Seeders\PortalBlockSeeder;
use Database\Seeders\PortalCategorySeeder;
use Database\Seeders\PortalCommentSeeder;
use Database\Seeders\PortalPageSeeder;
use Database\Seeders\PortalTagSeeder;
use Database\Seeders\TopicSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The forum keeps SMF and Light Portal tables under a prefix (see DB_PREFIX and the snapshot config),
 * while the SQLite connection of this project uses none.
 */
class PrefixedTablesTest extends TestCase
{
    private const PREFIX = 'smf_';

    /** Tables filled by DatabaseSeeder. */
    private const SEEDED_TABLES = [
        'membergroups',
        'members',
        'categories',
        'boards',
        'board_permissions_view',
        'topics',
        'messages',
        'lp_blocks',
        'lp_categories',
        'lp_tags',
        'lp_pages',
        'lp_page_tag',
        'lp_params',
        'lp_comments',
        'lp_translations',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // The connection gets a database of its own, so the prefixed tables never meet the in-memory database shared by the other tests.
        config([
            'database.connections.prefixed' => array_merge(config('database.connections.sqlite'), ['prefix' => self::PREFIX]),
            'database.default' => 'prefixed',
        ]);

        $this->artisan('migrate:fresh', ['--database' => 'prefixed'])->run();
    }

    public function test_migrations_create_every_table_with_the_prefix(): void
    {
        $tables = Schema::getTableListing(schemaQualified: false);

        foreach (self::SEEDED_TABLES as $table) {
            $this->assertContains(self::PREFIX . $table, $tables);
        }

        $this->assertSame(
            [],
            array_filter($tables, fn (string $table) => ! str_starts_with($table, self::PREFIX)),
            'No table may be created without the prefix'
        );
    }

    public function test_rollback_drops_every_prefixed_table(): void
    {
        $this->artisan('migrate:rollback', ['--database' => 'prefixed'])->run();

        $this->assertSame([self::PREFIX . 'migrations'], Schema::getTableListing(schemaQualified: false));
    }

    public function test_seeders_fill_the_prefixed_tables(): void
    {
        Member::factory()->create();

        foreach ([
            MembergroupSeeder::class,
            CategorySeeder::class,
            BoardSeeder::class,
            TopicSeeder::class,
            PortalBlockSeeder::class,
            PortalCategorySeeder::class,
            PortalTagSeeder::class,
            PortalPageSeeder::class,
            PortalCommentSeeder::class,
        ] as $seeder) {
            $this->seed($seeder);
        }

        foreach (self::SEEDED_TABLES as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), "[{$table}] must be filled");
        }
    }
}
