<?php

namespace Tests\H8;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ScopeMigrationMySQLTest extends TestCase
{
    private const LEDGER = 'migration_h8_user_scope_columns';

    private const VALUES = ['role' => 'district', 'school_name' => 'Fictional Alpha', 'district_id' => 10, 'province_id' => 1];

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists(self::LEDGER);
        parent::tearDown();
    }

    public static function schemas(): iterable
    {
        $columns = array_keys(self::VALUES);
        for ($mask = 0; $mask < 16; $mask++) {
            $present = array_values(array_filter($columns, fn ($column) => $mask & (1 << array_search($column, $columns, true))));
            yield 'existing columns: '.($present ? implode(',', $present) : 'none') => [$present];
        }
    }

    private function fixture(array $present): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists(self::LEDGER);
        Schema::create('users', function (Blueprint $table) use ($present) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name');
            foreach ($present as $column) {
                if (in_array($column, ['district_id', 'province_id'], true)) {
                    $table->unsignedBigInteger($column)->nullable();
                } else {
                    $table->string($column)->nullable();
                }
            }
        });
        DB::table('users')->insert(['id' => 1, 'name' => 'Fictional user', ...array_intersect_key(self::VALUES, array_flip($present))]);
    }

    private function snapshot(): array
    {
        return json_decode(json_encode([
            'schema' => DB::select('SHOW CREATE TABLE users'),
            'rows' => DB::table('users')->orderBy('id')->get()->all(),
        ]), true);
    }

    private function migrate(string $direction): void
    {
        // Each invocation boots a new interpreter and migration object. Ownership
        // cannot accidentally survive only in the up() object's memory.
        $process = new Process([PHP_BINARY, __DIR__.'/migrate-scope.php', $direction]);
        $process->setTimeout(30);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), 'Isolated migration subprocess failed: '.$process->getErrorOutput());
    }

    #[DataProvider('schemas')]
    public function test_separate_process_roundtrip_preserves_existing_schema_and_data(array $present): void
    {
        $this->fixture($present);
        $before = $this->snapshot();
        $this->migrate('up');
        $this->assertTrue(Schema::hasColumns('users', array_keys(self::VALUES)));
        $owned = DB::table(self::LEDGER)->pluck('column_name')->all();
        $this->assertEqualsCanonicalizing(array_diff(array_keys(self::VALUES), $present), $owned);
        $this->migrate('up'); // Repeat after a process restart; retain original ownership.
        $this->assertEqualsCanonicalizing($owned, DB::table(self::LEDGER)->pluck('column_name')->all());
        $this->migrate('down');
        $this->assertSame($before, $this->snapshot(), 'Original schema and permission data must survive');
        $this->assertFalse(Schema::hasTable(self::LEDGER));
    }

    public function test_missing_ownership_keeps_all_columns_and_data(): void
    {
        $this->fixture(array_keys(self::VALUES));
        $before = $this->snapshot();
        $this->migrate('down');
        $this->assertSame($before, $this->snapshot());
    }
}
