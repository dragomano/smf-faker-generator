<?php

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Table => column => [type, nullable, default].
     *
     * SQLite reports declared defaults as SQL literals, so the quotes are stripped.
     * It also has no unsigned or sized types: every integer column shows up as "integer".
     */
    private const COLUMNS = [
        'membergroups' => [
            'id_group' => ['integer', false, null],
            'group_name' => ['varchar', false, ''],
            'description' => ['text', false, null],
            'online_color' => ['varchar', false, ''],
            'min_posts' => ['integer', false, '-1'],
            'max_messages' => ['integer', false, '0'],
            'icons' => ['varchar', false, ''],
            'group_type' => ['integer', false, '0'],
            'hidden' => ['integer', false, '0'],
            'id_parent' => ['integer', false, '-2'],
        ],
        'members' => [
            'id_member' => ['integer', false, null],
            'member_name' => ['varchar', false, ''],
            'date_registered' => ['integer', false, '0'],
            'posts' => ['integer', false, '0'],
            'id_group' => ['integer', false, '0'],
            'real_name' => ['varchar', false, ''],
            'passwd' => ['varchar', false, ''],
            'email_address' => ['varchar', false, ''],
            'birthdate' => ['date', false, '1004-01-01'],
            'is_activated' => ['integer', false, '1'],
        ],
        'categories' => [
            'id_cat' => ['integer', false, null],
            'cat_order' => ['integer', false, '0'],
            'name' => ['varchar', false, ''],
            'description' => ['text', false, null],
            'can_collapse' => ['integer', false, '1'],
        ],
        'boards' => [
            'id_board' => ['integer', false, null],
            'id_cat' => ['integer', false, '0'],
            'child_level' => ['integer', false, '0'],
            'id_parent' => ['integer', false, '0'],
            'board_order' => ['integer', false, '0'],
            'member_groups' => ['varchar', false, '-1,0'],
            'name' => ['varchar', false, ''],
            'description' => ['text', false, null],
            'num_topics' => ['integer', false, '0'],
            'num_posts' => ['integer', false, '0'],
        ],
        'board_permissions_view' => [
            'id_group' => ['integer', false, '0'],
            'id_board' => ['integer', false, null],
            'deny' => ['integer', false, null],
        ],
        'topics' => [
            'id_topic' => ['integer', false, null],
            'is_sticky' => ['integer', false, '0'],
            'id_board' => ['integer', false, '0'],
            'id_first_msg' => ['integer', false, '0'],
            'id_last_msg' => ['integer', false, '0'],
            'id_member_started' => ['integer', false, '0'],
            'num_replies' => ['integer', false, '0'],
            'num_views' => ['integer', false, '0'],
            'locked' => ['integer', false, '0'],
            'approved' => ['integer', false, '1'],
        ],
        'messages' => [
            'id_msg' => ['integer', false, null],
            'id_topic' => ['integer', false, '0'],
            'id_board' => ['integer', false, '0'],
            'poster_time' => ['integer', false, '0'],
            'id_member' => ['integer', false, '0'],
            'subject' => ['varchar', false, ''],
            'poster_name' => ['varchar', false, ''],
            'poster_email' => ['varchar', false, ''],
            'modified_time' => ['integer', false, '0'],
            'body' => ['text', false, null],
            'approved' => ['integer', false, '1'],
        ],
        'lp_blocks' => [
            'block_id' => ['integer', false, null],
            'icon' => ['varchar', true, null],
            'type' => ['varchar', false, null],
            'placement' => ['varchar', false, null],
            'priority' => ['integer', false, '0'],
            'permissions' => ['integer', false, '0'],
            'status' => ['integer', false, '1'],
            'areas' => ['varchar', false, 'all'],
            'title_class' => ['varchar', true, null],
            'content_class' => ['varchar', true, null],
        ],
        'lp_categories' => [
            'category_id' => ['integer', false, null],
            'parent_id' => ['integer', false, '0'],
            'slug' => ['varchar', false, null],
            'icon' => ['varchar', true, null],
            'priority' => ['integer', false, '0'],
            'status' => ['integer', false, '1'],
        ],
        'lp_comments' => [
            'id' => ['integer', false, null],
            'parent_id' => ['integer', false, '0'],
            'page_id' => ['integer', false, null],
            'author_id' => ['integer', false, '0'],
            'created_at' => ['integer', false, '0'],
            'updated_at' => ['integer', false, '0'],
        ],
        'lp_pages' => [
            'page_id' => ['integer', false, null],
            'category_id' => ['integer', false, '0'],
            'author_id' => ['integer', false, '0'],
            'slug' => ['varchar', false, null],
            'type' => ['varchar', false, 'bbc'],
            'entry_type' => ['varchar', false, 'default'],
            'permissions' => ['integer', false, '0'],
            'status' => ['integer', false, '1'],
            'num_views' => ['integer', false, '0'],
            'num_comments' => ['integer', false, '0'],
            'created_at' => ['integer', false, '0'],
            'updated_at' => ['integer', false, '0'],
            'deleted_at' => ['integer', false, '0'],
            'last_comment_id' => ['integer', false, '0'],
        ],
        'lp_page_tag' => [
            'page_id' => ['integer', false, null],
            'tag_id' => ['integer', false, null],
        ],
        'lp_params' => [
            'id' => ['integer', false, null],
            'item_id' => ['integer', false, null],
            'type' => ['varchar', false, 'block'],
            'name' => ['varchar', false, null],
            'value' => ['varchar', false, null],
        ],
        'lp_tags' => [
            'tag_id' => ['integer', false, null],
            'slug' => ['varchar', false, null],
            'icon' => ['varchar', true, null],
            'status' => ['integer', false, '1'],
        ],
        'lp_translations' => [
            'id' => ['integer', false, null],
            'item_id' => ['integer', false, null],
            'type' => ['varchar', false, 'block'],
            'lang' => ['varchar', false, null],
            'title' => ['varchar', true, null],
            'content' => ['text', true, null],
            'description' => ['varchar', true, null],
        ],
        'personal_access_tokens' => [
            'id' => ['integer', false, null],
            'tokenable_type' => ['varchar', false, null],
            'tokenable_id' => ['integer', false, null],
            'name' => ['varchar', false, null],
            'token' => ['varchar', false, null],
            'abilities' => ['text', true, null],
            'last_used_at' => ['datetime', true, null],
            'expires_at' => ['datetime', true, null],
            'created_at' => ['datetime', true, null],
            'updated_at' => ['datetime', true, null],
        ],
        'notifications' => [
            'id' => ['varchar', false, null],
            'type' => ['varchar', false, null],
            'notifiable_type' => ['varchar', false, null],
            'notifiable_id' => ['integer', false, null],
            'data' => ['text', false, null],
            'read_at' => ['datetime', true, null],
            'created_at' => ['datetime', true, null],
            'updated_at' => ['datetime', true, null],
        ],
        'cache' => [
            'key' => ['varchar', false, null],
            'value' => ['text', false, null],
            'expiration' => ['integer', false, null],
        ],
        'cache_locks' => [
            'key' => ['varchar', false, null],
            'owner' => ['varchar', false, null],
            'expiration' => ['integer', false, null],
        ],
        'sessions' => [
            'id' => ['varchar', false, null],
            'user_id' => ['integer', true, null],
            'ip_address' => ['varchar', true, null],
            'user_agent' => ['text', true, null],
            'payload' => ['text', false, null],
            'last_activity' => ['integer', false, null],
        ],
    ];

    /** Table => [primary key columns, auto-incrementing column or null]. */
    private const PRIMARY_KEYS = [
        'membergroups' => [['id_group'], 'id_group'],
        'members' => [['id_member'], 'id_member'],
        'categories' => [['id_cat'], 'id_cat'],
        'boards' => [['id_board'], 'id_board'],
        // Like in SMF, the key of a view rule is the group, board and deny flag
        'board_permissions_view' => [['id_group', 'id_board', 'deny'], null],
        'topics' => [['id_topic'], 'id_topic'],
        'messages' => [['id_msg'], 'id_msg'],
        'lp_blocks' => [['block_id'], 'block_id'],
        'lp_categories' => [['category_id'], 'category_id'],
        'lp_comments' => [['id'], 'id'],
        'lp_pages' => [['page_id'], 'page_id'],
        'lp_page_tag' => [[], null],
        'lp_params' => [['id'], 'id'],
        'lp_tags' => [['tag_id'], 'tag_id'],
        'lp_translations' => [['id'], 'id'],
        'personal_access_tokens' => [['id'], 'id'],
        'notifications' => [['id'], null],
        'cache' => [['key'], null],
        'cache_locks' => [['key'], null],
        'sessions' => [['id'], null],
    ];

    private const MEMBER = [
        'member_name' => 'john',
        'real_name' => 'John',
        'email_address' => 'john@example.com',
    ];

    public function test_every_migration_file_is_recorded_as_run(): void
    {
        $ran = DB::table('migrations')->pluck('migration')->all();

        foreach (glob(database_path('migrations/*.php')) as $file) {
            $this->assertContains(basename($file, '.php'), $ran);
        }
    }

    #[DataProvider('tables')]
    public function test_creates_table(string $table): void
    {
        $this->assertTrue(Schema::hasTable($table));
    }

    #[DataProvider('tables')]
    public function test_columns_match_the_declared_schema(string $table): void
    {
        $snapshot = collect(Schema::getColumns($table))->mapWithKeys(fn (array $column) => [
            $column['name'] => [
                $column['type_name'],
                $column['nullable'],
                $column['default'] === null ? null : trim($column['default'], "'"),
            ],
        ])->all();

        $this->assertSame(self::COLUMNS[$table], $snapshot);
    }

    #[DataProvider('primaryKeys')]
    public function test_primary_key(string $table, array $columns, ?string $autoIncrement): void
    {
        $primaryKey = collect(Schema::getIndexes($table))->firstWhere('primary', true);

        $this->assertSame($columns, $primaryKey['columns'] ?? []);

        if ($autoIncrement !== null) {
            $column = collect(Schema::getColumns($table))->firstWhere('name', $autoIncrement);

            $this->assertTrue($column['auto_increment'], "[$table.$autoIncrement] must auto-increment");
        }
    }

    #[DataProvider('uniqueConstraints')]
    public function test_rejects_duplicates_in_unique_columns(string $table, array $row, array $duplicate, string $constraint): void
    {
        if ($table === 'board_permissions_view') {
            $this->insertCategoryAndBoard();
        }

        DB::table($table)->insert($row);

        $this->assertIntegrityConstraint(
            fn () => DB::table($table)->insert($duplicate),
            "UNIQUE constraint failed: {$constraint}"
        );
    }

    public static function uniqueConstraints(): array
    {
        return [
            'members.member_name' => ['members', self::MEMBER, array_merge(self::MEMBER, ['real_name' => 'Jonathan', 'email_address' => 'jonathan@example.com']), 'members.member_name'],
            'members.real_name' => ['members', self::MEMBER, array_merge(self::MEMBER, ['member_name' => 'jonathan', 'email_address' => 'jonathan@example.com']), 'members.real_name'],
            'members.email_address' => ['members', self::MEMBER, array_merge(self::MEMBER, ['member_name' => 'jonathan', 'real_name' => 'Jonathan']), 'members.email_address'],
            'lp_categories.slug' => ['lp_categories', ['slug' => 'news'], ['slug' => 'news'], 'lp_categories.slug'],
            'lp_pages.slug' => ['lp_pages', ['slug' => 'about'], ['slug' => 'about'], 'lp_pages.slug'],
            'lp_tags.slug' => ['lp_tags', ['slug' => 'smf'], ['slug' => 'smf'], 'lp_tags.slug'],
            'lp_params.item_id + type + name' => ['lp_params', ['item_id' => 1, 'type' => 'page', 'name' => 'allow_comments', 'value' => '1'], ['item_id' => 1, 'type' => 'page', 'name' => 'allow_comments', 'value' => '0'], 'lp_params.item_id, lp_params.type, lp_params.name'],
            'lp_translations.item_id + type + lang' => ['lp_translations', ['item_id' => 1, 'type' => 'page', 'lang' => 'english'], ['item_id' => 1, 'type' => 'page', 'lang' => 'english'], 'lp_translations.item_id, lp_translations.type, lp_translations.lang'],
            'personal_access_tokens.token' => ['personal_access_tokens', ['tokenable_type' => 'member', 'tokenable_id' => 1, 'name' => 'api', 'token' => 'secret'], ['tokenable_type' => 'member', 'tokenable_id' => 1, 'name' => 'api', 'token' => 'secret'], 'personal_access_tokens.token'],
            'board_permissions_view primary key' => ['board_permissions_view', ['id_group' => -1, 'id_board' => 1, 'deny' => 0], ['id_group' => -1, 'id_board' => 1, 'deny' => 0], 'board_permissions_view.id_group, board_permissions_view.id_board, board_permissions_view.deny'],
        ];
    }

    public function test_params_are_unique_per_item_type_and_name(): void
    {
        $param = ['item_id' => 1, 'type' => 'page', 'name' => 'allow_comments', 'value' => '1'];

        DB::table('lp_params')->insert([$param, array_merge($param, ['type' => 'block']), array_merge($param, ['item_id' => 2])]);

        $this->assertSame(3, DB::table('lp_params')->count());
    }

    public function test_board_permissions_are_unique_per_group_board_and_deny(): void
    {
        $this->insertCategoryAndBoard();

        DB::table('board_permissions_view')->insert([
            ['id_group' => -1, 'id_board' => 1, 'deny' => 0],
            ['id_group' => -1, 'id_board' => 1, 'deny' => 1],
            ['id_group' => 0, 'id_board' => 1, 'deny' => 0],
        ]);

        $this->assertSame(3, DB::table('board_permissions_view')->count());
    }

    #[DataProvider('indexes')]
    public function test_has_index(string $table, array $columns, bool $unique = false): void
    {
        $indexes = array_map(fn (array $index) => Arr::only($index, ['columns', 'unique']), Schema::getIndexes($table));

        $this->assertContains(['columns' => $columns, 'unique' => $unique], $indexes);
    }

    public static function indexes(): array
    {
        return [
            // (id, page_id) cannot be tested by inserting duplicates, because the primary key rejects them first
            'lp_comments by id and page' => ['lp_comments', ['id', 'page_id'], true],
            'lp_translations by type, item and language' => ['lp_translations', ['type', 'item_id', 'lang']],
            'lp_translations by title' => ['lp_translations', ['title']],
            'personal_access_tokens by owner' => ['personal_access_tokens', ['tokenable_type', 'tokenable_id']],
            'notifications by notifiable' => ['notifications', ['notifiable_type', 'notifiable_id']],
            'sessions by user' => ['sessions', ['user_id']],
            'sessions by last activity' => ['sessions', ['last_activity']],
        ];
    }

    public function test_deleting_a_category_removes_its_boards_and_everything_below_them(): void
    {
        $this->insertForum();

        DB::table('categories')->where('id_cat', 1)->delete();

        $this->assertSame(0, DB::table('boards')->count());
        $this->assertSame(0, DB::table('board_permissions_view')->count());
        $this->assertSame(0, DB::table('topics')->count());
        $this->assertSame(0, DB::table('messages')->count());
    }

    public function test_deleting_a_board_removes_its_topics_messages_and_permissions(): void
    {
        $this->insertForum();

        DB::table('boards')->where('id_board', 1)->delete();

        $this->assertSame(1, DB::table('categories')->count());
        $this->assertSame(0, DB::table('board_permissions_view')->count());
        $this->assertSame(0, DB::table('topics')->count());
        $this->assertSame(0, DB::table('messages')->count());
    }

    public function test_deleting_a_topic_removes_its_messages(): void
    {
        $this->insertForum();

        DB::table('topics')->where('id_topic', 1)->delete();

        $this->assertSame([2], DB::table('topics')->pluck('id_topic')->all());
        $this->assertSame([3, 4], DB::table('messages')->pluck('id_msg')->all());
    }

    public function test_deleting_a_member_removes_their_topics_and_messages(): void
    {
        $this->insertForum();

        DB::table('members')->where('id_member', 1)->delete();

        $this->assertSame([2], DB::table('topics')->pluck('id_topic')->all());
        $this->assertSame([4], DB::table('messages')->pluck('id_msg')->all());
        $this->assertSame(1, DB::table('members')->count());
    }

    #[DataProvider('danglingReferences')]
    public function test_rejects_references_to_missing_rows(string $table, array $row): void
    {
        $this->insertForum();

        $this->assertIntegrityConstraint(
            fn () => DB::table($table)->insert($row),
            'FOREIGN KEY constraint failed'
        );
    }

    public static function danglingReferences(): array
    {
        return [
            'boards.id_cat' => ['boards', ['id_cat' => 99, 'name' => 'Orphan', 'description' => '']],
            'board_permissions_view.id_board' => ['board_permissions_view', ['id_group' => -1, 'id_board' => 99, 'deny' => 0]],
            'topics.id_board' => ['topics', ['id_board' => 99, 'id_member_started' => 1]],
            'topics.id_member_started' => ['topics', ['id_board' => 1, 'id_member_started' => 99]],
            'messages.id_topic' => ['messages', ['id_topic' => 99, 'id_board' => 1, 'id_member' => 1, 'body' => 'Hi']],
            'messages.id_board' => ['messages', ['id_topic' => 1, 'id_board' => 99, 'id_member' => 1, 'body' => 'Hi']],
            'messages.id_member' => ['messages', ['id_topic' => 1, 'id_board' => 1, 'id_member' => 99, 'body' => 'Hi']],
        ];
    }

    public function test_rollback_drops_every_table_created_by_the_migrations(): void
    {
        $this->artisan('migrate:rollback')->run();

        $this->assertSame(['migrations'], Schema::getTableListing(schemaQualified: false));
    }

    public function test_migrations_can_be_run_again_after_a_rollback(): void
    {
        $recorded = DB::table('migrations')->count();

        $this->artisan('migrate:rollback')->run();
        $this->artisan('migrate')->run();

        $this->assertSame($recorded, DB::table('migrations')->count());
        $this->assertTrue(collect(array_keys(self::COLUMNS))->every(fn (string $table) => Schema::hasTable($table)));
    }

    public static function tables(): iterable
    {
        foreach (array_keys(self::COLUMNS) as $table) {
            yield $table => [$table];
        }
    }

    public static function primaryKeys(): iterable
    {
        foreach (self::PRIMARY_KEYS as $table => [$columns, $autoIncrement]) {
            yield $table => [$table, $columns, $autoIncrement];
        }
    }

    /** Two members, a category with one board, two topics and four messages (ids follow the insertion order). */
    private function insertForum(): void
    {
        DB::table('members')->insert([
            ['member_name' => 'alice', 'real_name' => 'Alice', 'email_address' => 'alice@example.com'],
            ['member_name' => 'bob', 'real_name' => 'Bob', 'email_address' => 'bob@example.com'],
        ]);

        $this->insertCategoryAndBoard();

        DB::table('topics')->insert([
            ['id_board' => 1, 'id_member_started' => 1],
            ['id_board' => 1, 'id_member_started' => 2],
        ]);

        DB::table('messages')->insert([
            ['id_topic' => 1, 'id_board' => 1, 'id_member' => 1, 'body' => 'Hi'],
            ['id_topic' => 1, 'id_board' => 1, 'id_member' => 2, 'body' => 'Hi'],
            ['id_topic' => 2, 'id_board' => 1, 'id_member' => 1, 'body' => 'Hi'],
            ['id_topic' => 2, 'id_board' => 1, 'id_member' => 2, 'body' => 'Hi'],
        ]);
    }

    private function insertCategoryAndBoard(): void
    {
        DB::table('categories')->insert(['name' => 'General', 'description' => '']);
        DB::table('boards')->insert(['id_cat' => 1, 'name' => 'Off topic', 'description' => '']);
    }

    private function assertIntegrityConstraint(callable $callback, string $message): void
    {
        try {
            $callback();
        } catch (QueryException $e) {
            $this->assertSame('23000', $e->getCode());
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }

        $this->fail('The database was expected to reject the row.');
    }
}
