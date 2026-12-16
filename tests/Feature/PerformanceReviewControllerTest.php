<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PerformanceReviewControllerTest extends TestCase
{
    use DatabaseTransactions;

    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_review_defaults_to_five_days_and_selects_p01_when_available(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $this->createReportTables();
        $this->addOperator('P01', 'AL FARISI');
        $this->addPickingRow('2026-06-14 08:00:00', '2026-06-14 07:00:00', '00001', 'P01', '111111', 10, 1);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.review'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Review')
                    ->where('filters.report', 'picking')
                    ->where('filters.operator', 'P01')
                    ->where('filters.tglstart', '2026-06-11')
                    ->where('filters.tglend', '2026-06-15')
                    ->where('dailyRows', fn (mixed $rows): bool => count($rows) === 1)
                    ->where('dailyRows.0.date', '2026-06-14')
                    ->etc()
            );
    }

    public function test_picking_review_returns_per_day_pb_item_rph_and_contribution_trends(): void
    {
        $this->createReportTables();
        $this->addOperator('P01', 'AL FARISI');
        $this->addOperator('P02', 'BAGUS');
        $this->addPickingRow('2026-06-10 08:00:00', '2026-06-10 07:00:00', '00001', 'P01', '111111', 110, 1);
        $this->addPickingRow('2026-06-10 08:10:00', '2026-06-10 07:00:00', '00001', 'P01', '222222', 50, 2);
        $this->addPickingRow('2026-06-10 08:20:00', '2026-06-10 07:30:00', '00002', 'P01', '333333', 90, 1);
        $this->addPickingRow('2026-06-10 09:00:00', '2026-06-10 08:00:00', '00003', 'P02', '444444', 300, 1);
        $this->addPickingRow('2026-06-11 08:00:00', '2026-06-11 07:00:00', '00004', 'P02', '666666', 500, 1);
        $this->addPickingRow('2026-06-12 08:00:00', '2026-06-12 07:00:00', '00004', 'P01', '555555', 100, 1);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.review', [
                'report' => 'picking',
                'operator' => 'P01',
                'tglstart' => '2026-06-10',
                'tglend' => '2026-06-12',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Review')
                    ->where('operator.id', 'P01')
                    ->where('dailyRows.0.date', '2026-06-10')
                    ->where('dailyRows.0.pbCount', 2)
                    ->where('dailyRows.0.items', 3)
                    ->where('dailyRows.0.amount', fn (mixed $value): bool => (float) $value === 300.0)
                    ->where('dailyRows.0.contribution', fn (mixed $value): bool => (float) $value === 50.0)
                    ->where('dailyRows', fn (mixed $rows): bool => count($rows) === 2)
                    ->where('dailyRows.1.date', '2026-06-12')
                    ->where('dailyRows.1.pbCount', 1)
                    ->where('dailyRows.1.amount', fn (mixed $value): bool => (float) $value === 100.0)
                    ->where('summary.pbCount', 3)
                    ->where('summary.items', 4)
                    ->where('summary.amount', fn (mixed $value): bool => (float) $value === 400.0)
                    ->where('summary.contribution', fn (mixed $value): bool => abs((float) $value - (400 / 700 * 100)) < 0.001)
                    ->etc()
            );
    }

    public function test_review_returns_no_daily_rows_when_the_operator_has_no_activity_in_the_period(): void
    {
        $this->createReportTables();
        $this->addOperator('P01', 'AL FARISI');
        $this->addPickingRow('2026-06-10 08:00:00', '2026-06-10 07:00:00', '00001', 'P01', '111111', 10, 1);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.review', [
                'report' => 'picking',
                'operator' => 'P01',
                'tglstart' => '2026-06-11',
                'tglend' => '2026-06-12',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Review')
                    ->where('dailyRows', [])
                    ->where('summary.pbCount', 0)
                    ->where('summary.items', 0)
                    ->where('summary.amount', 0)
                    ->where('summary.contribution', 0)
                    ->etc()
            );
    }

    public function test_packing_review_calculates_packed_rph_from_scanned_quantity(): void
    {
        $this->createReportTables();
        $this->addOperator('P01', 'AL FARISI');
        $this->addOperator('P02', 'BAGUS');
        $this->addPickingRow('2026-06-10 07:00:00', '2026-06-10 06:00:00', '00001', 'P01', '111111', 10, 3, 1);
        $this->addPickingRow('2026-06-10 07:10:00', '2026-06-10 06:00:00', '00001', 'P01', '222222', 20, 1);
        $this->addPickingRow('2026-06-10 07:20:00', '2026-06-10 06:30:00', '00002', 'P02', '333333', 100, 1);
        $connection = DB::connection(self::DATABASE_SITE);
        $connection->table('tbtr_packing_obi')->insert([
            [
                'pobi_create_dt' => '2026-06-10 08:00:00',
                'pobi_tgltransaksi' => '2026-06-10 06:00:00',
                'pobi_notransaksi' => '00001',
                'pobi_create_by' => 'P01',
                'pobi_prdcd' => '111111',
                'pobi_qty' => 2,
            ],
            [
                'pobi_create_dt' => '2026-06-10 08:10:00',
                'pobi_tgltransaksi' => '2026-06-10 06:00:00',
                'pobi_notransaksi' => '00001',
                'pobi_create_by' => 'P01',
                'pobi_prdcd' => '222222',
                'pobi_qty' => 1,
            ],
            [
                'pobi_create_dt' => '2026-06-10 08:20:00',
                'pobi_tgltransaksi' => '2026-06-10 06:30:00',
                'pobi_notransaksi' => '00002',
                'pobi_create_by' => 'P02',
                'pobi_prdcd' => '333333',
                'pobi_qty' => 1,
            ],
        ]);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.review', [
                'report' => 'packing',
                'operator' => 'P01',
                'tglstart' => '2026-06-10',
                'tglend' => '2026-06-10',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Review')
                    ->where('operator.id', 'P01')
                    ->where('dailyRows.0.pbCount', 1)
                    ->where('dailyRows.0.items', 2)
                    ->where('dailyRows.0.amount', fn (mixed $value): bool => (float) $value === 42.0)
                    ->where('dailyRows.0.contribution', fn (mixed $value): bool => abs((float) $value - (2 / 3 * 100)) < 0.001)
                    ->where('summary.amount', fn (mixed $value): bool => (float) $value === 42.0)
                    ->etc()
            );
    }

    public function test_review_rejects_an_operator_not_found_in_activity_data(): void
    {
        $this->createReportTables();
        $this->addOperator('P01', 'AL FARISI');
        $this->addPickingRow('2026-06-10 08:00:00', '2026-06-10 07:00:00', '00001', 'P01', '111111', 10, 1);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.review', ['operator' => 'INVALID']))
            ->assertSessionHasErrors(['operator']);
    }

    public function test_review_rejects_a_reversed_date_range(): void
    {
        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.review', [
                'tglstart' => '2026-06-12',
                'tglend' => '2026-06-10',
            ]))
            ->assertSessionHasErrors(['tglstart', 'tglend']);
    }

    public function test_guests_are_redirected_to_login_from_performance_review(): void
    {
        $this->get(route('performance.review'))
            ->assertRedirect(route('login'));
    }

    private function createReportTables(): void
    {
        Schema::connection(self::DATABASE_SITE)->create('tbmaster_user', function (Blueprint $table): void {
            $table->temporary();
            $table->string('userid')->primary();
            $table->string('username')->nullable();
        });

        Schema::connection(self::DATABASE_SITE)->create('tbtr_obi_d', function (Blueprint $table): void {
            $table->temporary();
            $table->timestamp('obi_pick_dt')->nullable();
            $table->timestamp('obi_tgltrans')->nullable();
            $table->string('obi_notrans')->nullable();
            $table->string('obi_picker')->nullable();
            $table->string('obi_prdcd')->nullable();
            $table->decimal('obi_hargasatuan', 12, 2)->nullable();
            $table->decimal('obi_ppn', 12, 2)->nullable();
            $table->decimal('obi_qtyorder', 12, 2)->nullable();
        });

        Schema::connection(self::DATABASE_SITE)->create('tbtr_packing_obi', function (Blueprint $table): void {
            $table->temporary();
            $table->timestamp('pobi_create_dt')->nullable();
            $table->timestamp('pobi_tgltransaksi')->nullable();
            $table->string('pobi_notransaksi')->nullable();
            $table->string('pobi_create_by')->nullable();
            $table->string('pobi_prdcd')->nullable();
            $table->decimal('pobi_qty', 12, 2)->nullable();
        });
    }

    private function addOperator(string $id, string $name): void
    {
        DB::connection(self::DATABASE_SITE)
            ->table('tbmaster_user')
            ->insert(['userid' => $id, 'username' => $name]);
    }

    private function addPickingRow(
        string $pickDate,
        string $transactionDate,
        string $transactionNumber,
        string $operatorId,
        string $productCode,
        float $unitPrice,
        float $quantity,
        float $tax = 0,
    ): void {
        DB::connection(self::DATABASE_SITE)
            ->table('tbtr_obi_d')
            ->insert([
                'obi_pick_dt' => $pickDate,
                'obi_tgltrans' => $transactionDate,
                'obi_notrans' => $transactionNumber,
                'obi_picker' => $operatorId,
                'obi_prdcd' => $productCode,
                'obi_hargasatuan' => $unitPrice,
                'obi_ppn' => $tax,
                'obi_qtyorder' => $quantity,
            ]);
    }

    private function authenticatedUser(): DatabaseUser
    {
        return (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
    }
}
