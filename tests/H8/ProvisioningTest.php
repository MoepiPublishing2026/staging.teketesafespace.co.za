<?php

namespace Tests\H8;

use App\Models\Report;
use App\Models\User;
use App\Support\AttachmentAccess;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class ProvisioningTest extends TestCase
{
    public function createApplication()
    {
        $app = createTurnstileTestApplication();
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException('Isolated SQLite required');
        }

        Mail::fake();
        Storage::fake('public');
        Storage::fake('attachments');
        Http::preventStrayRequests();
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('username')->unique();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role')->nullable();
            $t->string('school_name')->nullable();
            $t->integer('district_id')->nullable();
            $t->integer('province_id')->nullable();
            $t->string('profile_picture')->nullable();
            $t->string('phone')->nullable();
            $t->timestamps();
        });
        Schema::create('schools', function (Blueprint $t) {
            $t->integer('school_id')->primary();
            $t->string('school_name')->collation('nocase');
            $t->integer('district_id');
            $t->integer('province_id');
        });
        Schema::create('districts', function (Blueprint $t) {
            $t->integer('district_id')->primary();
            $t->integer('province_id');
        });
        Schema::create('provinces', function (Blueprint $t) {
            $t->integer('province_id')->primary();
        });
        DB::table('provinces')->insert([['province_id' => 1], ['province_id' => 2]]);
        DB::table('districts')->insert([['district_id' => 10, 'province_id' => 1], ['district_id' => 20, 'province_id' => 2]]);
        DB::table('schools')->insert([['school_id' => 1, 'school_name' => 'Fictional Alpha', 'district_id' => 10, 'province_id' => 1], ['school_id' => 2, 'school_name' => 'Fictional Beta', 'district_id' => 20, 'province_id' => 2]]);
    }

    private function account(string $user = 'fictional'): array
    {
        return ['username' => $user, 'name' => 'Fictional Reviewer', 'email' => $user.'@example.invalid', 'password' => bin2hex(random_bytes(24)), 'role' => 'national', 'school_name' => null, 'district_id' => null, 'province_id' => null];
    }

    private function provision(array $a): void
    {
        config(['seed_admins.accounts' => $a]);
        (new AdminUserSeeder)->run();
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_11_17_000000_add_report_scope_to_users_table.php');
    }

    public function test_supported_roles_hashing_and_exact_access(): void
    {
        $a = $this->account('school');
        $a['role'] = 'school';
        $a['school_name'] = 'Fictional Alpha';
        $b = $this->account('district');
        $b['role'] = 'district';
        $b['district_id'] = 10;
        $c = $this->account('province');
        $c['role'] = 'provincial';
        $c['province_id'] = 1;
        $d = $this->account('national');
        $this->provision([$a, $b, $c, $d]);
        $this->assertSame(4, User::count());
        $own = new Report(['school_id' => 1, 'school_name' => 'Fictional Alpha', 'district_id' => 10, 'province_id' => 1]);
        $other = new Report(['school_id' => 2, 'school_name' => 'Fictional Beta', 'district_id' => 20, 'province_id' => 2]);
        foreach ([$a, $b, $c, $d] as $account) {
            $u = User::where('username', $account['username'])->first();
            $this->assertTrue($u->role === $account['role'], 'Requested supported role must persist');
            $this->assertTrue(Hash::check($account['password'], $u->password), 'Synthetic password must be hashed');
            $this->assertTrue(AttachmentAccess::canView($u, $own), 'Access inside assigned scope');
            $this->assertSame($account['role'] === 'national', AttachmentAccess::canView($u, $other), 'No cross-scope access');
        }
    }

    public function test_school_name_uses_canonical_database_value(): void
    {
        $account = $this->account();
        $account['role'] = 'school';
        $account['school_name'] = '  fictional alpha  ';
        $this->provision([$account]);
        $this->assertSame('Fictional Alpha', User::first()->school_name);
    }

    public function test_bad_role_and_scope_reject_entire_batch_before_creation(): void
    {
        $base = $this->account('bad');
        $invalid = [];
        foreach ([null, 'admin', 'unknown'] as $role) {
            $x = $base;
            $x['role'] = $role;
            $invalid[] = $x;
        }
        foreach (['school', 'district', 'provincial'] as $role) {
            $x = $base;
            $x['role'] = $role;
            $invalid[] = $x;
        }
        foreach ([['school', 'school_name', 'No Such Fictional School'], ['district', 'district_id', 999], ['district', 'district_id', 'not-an-id'], ['provincial', 'province_id', 999], ['provincial', 'province_id', 'not-an-id']] as [$role, $key, $value]) {
            $x = $base;
            $x['role'] = $role;
            $x[$key] = $value;
            $invalid[] = $x;
        }
        $x = $base;
        $x['district_id'] = 10;
        $invalid[] = $x;
        foreach ($invalid as $x) {
            $rejected = false;
            try {
                $this->provision([$this->account('first'), $x]);
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            $this->assertTrue($rejected, 'Invalid role/scope must reject the complete batch');
            $this->assertSame(0, User::count(), 'No partial account creation');
        }
    }

    public function test_repeated_seeders_preserve_credentials_profile_and_permissions(): void
    {
        $a = $this->account();
        $u = new User;
        $u->forceFill(array_replace($a, ['role' => 'district', 'district_id' => 10, 'province_id' => 1, 'profile_picture' => 'fictional/profile.txt', 'phone' => '0000000000']));
        $u->save();
        $u->refresh();
        $before = $u->getAttributes();
        $a['name'] = 'Changed Configuration';
        $a['email'] = 'changed@example.invalid';
        $a['password'] = bin2hex(random_bytes(24));
        $this->provision([$a]);
        (new UserSeeder)->run();
        $this->assertTrue($before === User::first()->getAttributes(), 'Both entry points must preserve all existing attributes');
    }

    public function test_missing_credentials_rejected_without_creating_defaults(): void
    {
        foreach (['name', 'email', 'password', 'username'] as $key) {
            $a = $this->account();
            $a[$key] = null;
            $rejected = false;
            try {
                $this->provision([$a]);
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            $this->assertTrue($rejected, 'Missing provisioning input rejected');
            $this->assertSame(0, User::count());
        }
    }

    public function test_seed_command_output_and_logs_exclude_credentials(): void
    {
        $a = $this->account();
        config(['seed_admins.accounts' => [$a]]);
        $events = [];
        Log::listen(function ($e) use (&$events) {
            $events[] = [$e->message, $e->context];
        });
        $code = Artisan::call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);
        $output = Artisan::output().json_encode($events);
        $this->assertSame(0, $code);
        $this->assertFalse(str_contains($output, $a['password']), 'No synthetic password in output/logs');
        $this->assertFalse(str_contains($output, User::first()->password), 'No stored hash in output/logs');
        Mail::assertNothingSent();
    }

    public function test_existing_scope_columns_survive_migration_rollback(): void
    {
        $a = $this->account();
        $u = new User;
        $u->forceFill(array_replace($a, ['role' => 'district', 'district_id' => 10, 'province_id' => 1, 'school_name' => 'Fictional Alpha']));
        $u->save();
        $u->refresh();
        $before = $u->getAttributes();
        $m = $this->migration();
        $m->up();
        $m->down();
        $this->assertTrue(Schema::hasColumns('users', ['role', 'school_name', 'district_id', 'province_id']), 'Rollback must not drop pre-existing authorization columns');
        $this->assertTrue($before === User::first()->getAttributes(), 'Existing authorization data must survive rollback');
    }

    public function test_legacy_entry_point_creates_supported_accounts(): void
    {
        $a = $this->account();
        config(['seed_admins.accounts' => [$a]]);
        (new UserSeeder)->run();
        $u = User::first();
        $this->assertSame('national', $u->role);
        $this->assertTrue(Hash::check($a['password'], $u->password));
    }

    public function test_fresh_scope_migration_roundtrip(): void
    {
        $m = $this->migration();
        Schema::drop('users');
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        $m->up();
        $this->assertTrue(Schema::hasColumns('users', ['role', 'school_name', 'district_id', 'province_id']));
        $m->down();
        $this->assertFalse(Schema::hasColumn('users', 'district_id'));
    }

    public function test_ambiguous_school_name_is_rejected_before_provisioning(): void
    {
        DB::table('schools')->insert(['school_id' => 3, 'school_name' => 'Fictional Alpha', 'district_id' => 20, 'province_id' => 2]);
        $a = $this->account();
        $a['role'] = 'school';
        $a['school_name'] = 'Fictional Alpha';
        $rejected = false;
        try {
            $this->provision([$this->account('first'), $a]);
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        $this->assertSame(0, User::count(), 'Ambiguous scope must reject the entire batch');
        $u = User::where('username', $a['username'])->first();
        $other = new Report(['school_id' => 3, 'school_name' => 'Fictional Alpha', 'district_id' => 20, 'province_id' => 2]);
        $this->assertFalse($u && AttachmentAccess::canView($u, $other), 'Provisioning must not grant another same-name school access');
        $this->assertTrue($rejected, 'Ambiguous school scope must be rejected');
    }

    public function test_case_equivalent_duplicate_names_reject_the_whole_batch(): void
    {
        DB::table('schools')->insert(['school_id' => 3, 'school_name' => 'FICTIONAL ALPHA', 'district_id' => 20, 'province_id' => 2]);
        $account = $this->account();
        $account['role'] = 'school';
        $account['school_name'] = 'Fictional Alpha';
        try {
            $this->provision([$this->account('first'), $account]);
            $this->fail('Collation-equivalent school names must be rejected');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, User::count());
        }
    }
}
