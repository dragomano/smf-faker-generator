<?php

namespace Tests\Feature\Database\Seeders;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_the_forum(): void
    {
        $this->seed();

        $this->assertSame(18, DB::table('membergroups')->count());
        $this->assertSame(51, DB::table('members')->count());

        $categories = DB::table('categories')->count();
        $this->assertGreaterThanOrEqual(3, $categories);
        $this->assertLessThanOrEqual(6, $categories);

        $boards = DB::table('boards')->count();
        $this->assertGreaterThanOrEqual($categories, $boards, 'Every category must get a board');
        $this->assertLessThanOrEqual(2 * $categories, $boards);
        $this->assertSame(2 * $boards, DB::table('board_permissions_view')->count());

        $topics = DB::table('topics')->count();
        $this->assertGreaterThanOrEqual(3 * $boards, $topics, 'Every board must get topics');
        $this->assertLessThanOrEqual(6 * $boards, $topics);

        $messages = DB::table('messages')->count();
        $this->assertGreaterThanOrEqual(5 * $topics, $messages);
        $this->assertLessThanOrEqual(17 * $topics, $messages);

        $this->assertNoDanglingReferences('members', 'id_group', 'membergroups', 'id_group');
        $this->assertNoDanglingReferences('topics', 'id_member_started', 'members', 'id_member');
        $this->assertNoDanglingReferences('messages', 'id_member', 'members', 'id_member');

        $this->assertCountersMatch('members', 'id_member', 'posts', DB::table('messages'));
        $this->assertCountersMatch('boards', 'id_board', 'num_topics', DB::table('topics'));
        $this->assertCountersMatch('boards', 'id_board', 'num_posts', DB::table('messages'));
    }

    public function test_seeds_the_portal(): void
    {
        $this->seed();

        $this->assertSame(6, DB::table('lp_blocks')->count());
        $this->assertSame(10, DB::table('lp_categories')->count());
        $this->assertSame(30, DB::table('lp_tags')->count());
        $this->assertSame(50, DB::table('lp_pages')->count());
        $this->assertSame(150, DB::table('lp_params')->count());

        $comments = DB::table('lp_comments')->count();
        $translations = DB::table('lp_translations')->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->sortKeys();

        $this->assertSame(
            ['block' => 2 * 6, 'category' => 2 * 10, 'comment' => 2 * $comments, 'page' => 2 * 50, 'tag' => 2 * 30],
            $translations->all(),
            'Every item must be translated to two languages'
        );

        $this->assertNoDanglingReferences('lp_pages', 'author_id', 'members', 'id_member');
        $this->assertNoDanglingReferences('lp_pages', 'category_id', 'lp_categories', 'category_id');
        $this->assertNoDanglingReferences('lp_comments', 'author_id', 'members', 'id_member');
        $this->assertNoDanglingReferences('lp_comments', 'page_id', 'lp_pages', 'page_id');
        $this->assertNoDanglingReferences('lp_page_tag', 'page_id', 'lp_pages', 'page_id');
        $this->assertNoDanglingReferences('lp_page_tag', 'tag_id', 'lp_tags', 'tag_id');
        $this->assertNoDanglingReferences('lp_params', 'item_id', 'lp_pages', 'page_id', ['type' => 'page']);
        $this->assertNoDanglingReferences('lp_translations', 'item_id', 'lp_pages', 'page_id', ['type' => 'page']);
        $this->assertNoDanglingReferences('lp_translations', 'item_id', 'lp_comments', 'id', ['type' => 'comment']);

        $this->assertCountersMatch('lp_pages', 'page_id', 'num_comments', DB::table('lp_comments'));
    }

    private function assertNoDanglingReferences(string $table, string $column, string $referencedTable, string $referencedColumn, array $where = []): void
    {
        $query = DB::table($table)
            ->leftJoin($referencedTable, "{$referencedTable}.{$referencedColumn}", '=', "{$table}.{$column}")
            ->whereNull("{$referencedTable}.{$referencedColumn}")
            ->where("{$table}.{$column}", '!=', 0);

        foreach ($where as $key => $value) {
            $query->where("{$table}.{$key}", $value);
        }

        $this->assertSame(0, $query->count(), "[$table.$column] points to a row missing in [$referencedTable]");
    }

    /** The column must hold the number of rows having the same value in the column named like the table key. */
    private function assertCountersMatch(string $table, string $key, string $column, Builder $rows): void
    {
        $actual = $rows->selectRaw("{$key} as id, count(*) as total")->groupBy($key);

        $mismatch = DB::table($table)
            ->leftJoinSub($actual, 'actual', 'actual.id', '=', "{$table}.{$key}")
            ->whereRaw("coalesce(actual.total, 0) != {$table}.{$column}")
            ->count();

        $this->assertSame(0, $mismatch, "[$table.$column] does not match the number of related rows");
    }
}
