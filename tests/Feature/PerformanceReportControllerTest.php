<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PerformanceReportControllerTest extends TestCase
{
    use DatabaseTransactions;

    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_picking_report_uses_database_user_names_and_daily_rph_share(): void
    {
        $this->createReportTables();
        $connection = DB::connection(self::DATABASE_SITE);
        $connection->table('tbmaster_user')->insert([
            ['userid' => 'P01', 'username' => 'AL FARISI'],
            ['userid' => 'P02', 'username' => 'BAGUS'],
        ]);
        $connection->table('tbtr_obi_d')->insert([
            [
                'obi_pick_dt' => '2026-06-10 08:00:00',
                'obi_tgltrans' => '2026-06-10 07:00:00',
                'obi_notrans' => '00001',
                'obi_picker' => 'P01',
                'obi_prdcd' => '111111',
                'obi_hargasatuan' => 10,
                'obi_ppn' => 1,
                'obi_qtyorder' => 2,
            ],
            [
                'obi_pick_dt' => '2026-06-10 09:00:00',
                'obi_tgltrans' => '2026-06-10 07:00:00',
                'obi_notrans' => '00001',
                'obi_picker' => 'P01',
                'obi_prdcd' => '222222',
                'obi_hargasatuan' => 10,
                'obi_ppn' => 0,
                'obi_qtyorder' => 1,
            ],
            [
                'obi_pick_dt' => '2026-06-10 09:30:00',
                'obi_tgltrans' => '2026-06-09 07:00:00',
                'obi_notrans' => '00001',
                'obi_picker' => 'P01',
                'obi_prdcd' => '222223',
                'obi_hargasatuan' => 0,
                'obi_ppn' => 0,
                'obi_qtyorder' => 1,
            ],
            [
                'obi_pick_dt' => '2026-06-10 10:00:00',
                'obi_tgltrans' => '2026-06-10 08:00:00',
                'obi_notrans' => '00002',
                'obi_picker' => 'P02',
                'obi_prdcd' => '333333',
                'obi_hargasatuan' => 68,
                'obi_ppn' => 0,
                'obi_qtyorder' => 1,
            ],
            [
                'obi_pick_dt' => '2026-06-11 08:00:00',
                'obi_tgltrans' => '2026-06-11 07:00:00',
                'obi_notrans' => '00003',
                'obi_picker' => 'P01',
                'obi_prdcd' => '444444',
                'obi_hargasatuan' => 500,
                'obi_ppn' => 0,
                'obi_qtyorder' => 1,
            ],
        ]);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.picking', [
                'tglstart' => '2026-06-10',
                'tglend' => '2026-06-10',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Report')
                    ->where('report', 'picking')
                    ->where('operators.0.label', 'AL FARISI (P01)')
                    ->where('operators.1.label', 'BAGUS (P02)')
                    ->where('rows.0.operatorLabel', 'AL FARISI (P01)')
                    ->where('rows.0.pbCount', 2)
                    ->where('rows.0.items', 3)
                    ->where('rows.0.amount', fn (mixed $value): bool => (float) $value === 32.0)
                    ->where('rows.0.percentage', fn (mixed $value): bool => abs((float) $value - 32.0) < 0.001)
                    ->where('rows.1.operatorLabel', 'BAGUS (P02)')
                    ->where('rows.1.pbCount', 1)
                    ->where('rows.1.percentage', fn (mixed $value): bool => abs((float) $value - 68.0) < 0.001)
                    ->where('totals.items', 4)
                    ->where('totals.amount', fn (mixed $value): bool => (float) $value === 100.0)
                    ->etc()
            );
    }

    public function test_packing_report_uses_database_user_names_and_daily_item_share(): void
    {
        $this->createReportTables();
        $connection = DB::connection(self::DATABASE_SITE);
        $connection->table('tbmaster_user')->insert([
            ['userid' => 'P01', 'username' => 'M HAFIZ'],
            ['userid' => 'P02', 'username' => 'WAHID'],
        ]);
        $connection->table('tbtr_packing_obi')->insert([
            [
                'pobi_create_dt' => '2026-06-10 08:00:00',
                'pobi_create_by' => 'P01',
                'pobi_prdcd' => '111111',
            ],
            [
                'pobi_create_dt' => '2026-06-10 09:00:00',
                'pobi_create_by' => 'P01',
                'pobi_prdcd' => '222222',
            ],
            [
                'pobi_create_dt' => '2026-06-10 10:00:00',
                'pobi_create_by' => 'P02',
                'pobi_prdcd' => '333333',
            ],
            [
                'pobi_create_dt' => '2026-06-10 11:00:00',
                'pobi_create_by' => null,
                'pobi_prdcd' => '444444',
            ],
        ]);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.packing', [
                'tglstart' => '2026-06-10',
                'tglend' => '2026-06-10',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Report')
                    ->where('report', 'packing')
                    ->where('operators.0.label', 'M HAFIZ (P01)')
                    ->where('operators.1.label', 'WAHID (P02)')
                    ->where('operators.2.label', 'TANPA USER')
                    ->where('rows.0.operatorLabel', 'M HAFIZ (P01)')
                    ->where('rows.0.items', 2)
                    ->where('rows.0.percentage', fn (mixed $value): bool => abs((float) $value - 50.0) < 0.001)
                    ->where('rows.1.operatorLabel', 'WAHID (P02)')
                    ->where('rows.1.percentage', fn (mixed $value): bool => abs((float) $value - 25.0) < 0.001)
                    ->where('rows.2.operatorLabel', 'TANPA USER')
                    ->where('totals.items', 4)
                    ->where('totals.operators', 3)
                    ->etc()
            );
    }

    public function test_reports_hide_operators_without_positive_contributions(): void
    {
        $this->createReportTables();
        $connection = DB::connection(self::DATABASE_SITE);
        $connection->table('tbmaster_user')->insert([
            ['userid' => 'P01', 'username' => 'PETUGAS AKTIF'],
            ['userid' => 'P02', 'username' => 'PETUGAS TANPA KONTRIBUSI'],
        ]);
        $connection->table('tbtr_obi_d')->insert([
            [
                'obi_pick_dt' => '2026-06-10 08:00:00',
                'obi_picker' => 'P01',
                'obi_prdcd' => '111111',
                'obi_hargasatuan' => 10,
                'obi_ppn' => 0,
                'obi_qtyorder' => 1,
            ],
            [
                'obi_pick_dt' => '2026-06-10 09:00:00',
                'obi_picker' => 'P02',
                'obi_prdcd' => '222222',
                'obi_hargasatuan' => null,
                'obi_ppn' => null,
                'obi_qtyorder' => 1,
            ],
        ]);
        $connection->table('tbtr_packing_obi')->insert([
            [
                'pobi_create_dt' => '2026-06-10 08:00:00',
                'pobi_create_by' => 'P01',
                'pobi_prdcd' => '111111',
            ],
            [
                'pobi_create_dt' => '2026-06-10 09:00:00',
                'pobi_create_by' => 'P02',
                'pobi_prdcd' => null,
            ],
        ]);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.picking', [
                'tglstart' => '2026-06-10',
                'tglend' => '2026-06-10',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Report')
                    ->where('operators', fn (mixed $operators): bool => collect($operators)->pluck('id')->all() === ['P01'])
                    ->where('totals.operators', 1)
                    ->etc()
            );

        $this->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.packing', [
                'tglstart' => '2026-06-10',
                'tglend' => '2026-06-10',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Report')
                    ->where('operators', fn (mixed $operators): bool => collect($operators)->pluck('id')->all() === ['P01'])
                    ->where('totals.operators', 1)
                    ->etc()
            );
    }

    public function test_performance_reports_reject_reversed_date_ranges(): void
    {
        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.picking', [
                'tglstart' => '2026-06-11',
                'tglend' => '2026-06-10',
            ]))
            ->assertSessionHasErrors(['tglstart', 'tglend']);
    }

    public function test_performance_reports_default_to_the_last_three_days_including_today(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $this->createReportTables();

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('performance.picking'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Performance/Report')
                    ->where('filters.tglstart', '2026-06-13')
                    ->where('filters.tglend', '2026-06-15')
                    ->etc()
            );
    }

    public function test_performance_reports_redirect_guests_to_login(): void
    {
        $this->get(route('performance.packing'))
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
            $table->string('pobi_create_by')->nullable();
            $table->string('pobi_prdcd')->nullable();
        });
    }

    private function authenticatedUser(): DatabaseUser
    {
        return (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
    }
}
