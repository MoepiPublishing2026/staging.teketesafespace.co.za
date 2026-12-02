<?php

namespace Tests\Feature;

use App\Http\Controllers\ProvincialReportController;
use App\Models\Report;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProvincialReportExportTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);

        Schema::create('provinces', function (Blueprint $table) {
            $table->unsignedBigInteger('province_id')->primary();
            $table->string('province_name');
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('abuse_type_id')->nullable();
            $table->string('case_number')->nullable();
            $table->string('reporter_email')->nullable();
            $table->string('status')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('schools', function (Blueprint $table) {
            $table->unsignedBigInteger('school_id')->primary();
        });

        Schema::create('abuse_types', function (Blueprint $table) {
            $table->id();
            $table->string('type_name');
        });

        DB::table('provinces')->insert([
            ['province_id' => 1, 'province_name' => 'Synthetic North'],
            ['province_id' => 2, 'province_name' => 'Synthetic South'],
        ]);

        Report::create([
            'province_id' => 1,
            'case_number' => 'SYNTHETIC-OWN',
            'status' => 'pending',
            'description' => 'Synthetic report in the assigned province.',
        ]);

        Report::create([
            'province_id' => 2,
            'case_number' => 'SYNTHETIC-OTHER',
            'status' => 'pending',
            'description' => 'Synthetic report in another province.',
        ]);
    }

    protected function tearDown(): void
    {
        Auth::logout();
        Schema::dropIfExists('abuse_types');
        Schema::dropIfExists('schools');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('provinces');

        parent::tearDown();
    }

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }

    public function test_assigned_provincial_admin_receives_a_pdf(): void
    {
        Auth::setUser(new User(['role' => 'provincial', 'province_id' => 1]));

        $response = app(ProvincialReportController::class)->exportPDF(1);

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('Provincial_Report_Synthetic North.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_provincial_admin_cannot_export_another_province(): void
    {
        Auth::setUser(new User(['role' => 'provincial', 'province_id' => 1]));

        $this->expectException(HttpException::class);

        app(ProvincialReportController::class)->exportPDF(2);
    }

    public function test_export_contains_only_reports_from_the_assigned_province(): void
    {
        Auth::setUser(new User(['role' => 'provincial', 'province_id' => 1]));

        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        $pdf->shouldReceive('download')->once()->andReturn(response('synthetic pdf'));

        Pdf::shouldReceive('loadView')
            ->once()
            ->with('livewire.provincial_report_pdf', \Mockery::on(function (array $data): bool {
                $this->assertSame([1], $data['reports']->pluck('province_id')->all());
                $this->assertSame(['SYNTHETIC-OWN'], $data['reports']->pluck('case_number')->all());

                return $data['provinceName'] === 'Synthetic North';
            }))
            ->andReturn($pdf);

        app(ProvincialReportController::class)->exportPDF(1);
    }

    public function test_non_provincial_admin_is_denied(): void
    {
        Auth::setUser(new User(['role' => 'district', 'province_id' => 1]));

        $this->expectException(HttpException::class);

        app(ProvincialReportController::class)->exportPDF(1);
    }
}
