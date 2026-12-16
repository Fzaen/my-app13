<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SonasReportControllerTest extends TestCase
{
    use DatabaseTransactions;

    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_from_sonas_pages_and_location_print(): void
    {
        foreach ([
            ['so.sonas.report', ['report' => 'live-lhso']],
            ['so.sonas.report', ['report' => 'live-manual-so']],
            ['so.sonas.report', ['report' => 'rekap-lhso-plu']],
            ['so.sonas.report', ['report' => 'rekap-lhso-lokasi']],
            ['so.sonas.location-print', []],
        ] as [$routeName, $parameters]) {
            $this->get(route($routeName, $parameters))
                ->assertRedirect(route('login'));
        }
    }

    public function test_live_lhso_aggregates_scan_phases_and_filters_to_current_day_limit_locations(): void
    {
        $this->createSonasTables();
        $today = $this->databaseToday();
        $this->addProduct('123450');
        $this->addStock('123450', 5, 2.5);
        $this->addLhsoLocation($today, 'A01', '01', 'G', '123450', 10, 'Y', null);
        $this->addHistory($today, 'A01', '01', 'G', '123450', '01', 8);
        $this->addHistory($today, 'A01', '01', 'G', '123450', '02', 7);
        $this->addLhsoLocation(
            date('Y-m-d', strtotime($today.' -1 day')),
            'OLD',
            '01',
            'G',
            '123450',
            4,
            'Y',
            'OLD-USER',
        );

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.report', ['report' => 'live-lhso']))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Sonas/Report')
                    ->where('report', 'live-lhso')
                    ->where('rows', fn (mixed $rows): bool => count($rows) === 1)
                    ->where('rows.0.qty01', fn (mixed $value): bool => (int) $value === 8)
                    ->where('rows.0.qty02', fn (mixed $value): bool => (int) $value === 7)
                    ->where('rows.0.sel01', fn (mixed $value): bool => (int) $value === -1)
                    ->where('rows.0.plano', fn (mixed $value): bool => (int) $value === 10)
                    ->where('rows.0.selreal', fn (mixed $value): bool => (int) $value === 3)
                    ->where('rows.0.max_flag', '02')
                    ->where('progressRows.0.total', 2)
                    ->where('progressRows.0.completed', 1)
                    ->where('summary.percentage', fn (mixed $value): bool => (float) $value === 50.0)
                    ->etc(),
            );
    }

    public function test_manual_so_uses_configurable_cutoff_and_keeps_strict_sudah_comparison(): void
    {
        $this->createSonasTables();
        $this->addProduct('123450');
        $this->addStock('123450', 5, 10);
        DB::connection(self::DATABASE_SITE)
            ->table('tbmaster_lokasi')
            ->insert([
                [
                    'lks_koderak' => 'A01',
                    'lks_kodesubrak' => '01',
                    'lks_tiperak' => 'G',
                    'lks_shelvingrak' => '01',
                    'lks_nourut' => 1,
                    'lks_prdcd' => '123450',
                    'lks_qty' => 8,
                    'lks_modify_dt' => '2026-06-10 11:46:00',
                    'lks_modify_by' => 'PETUGAS-A',
                ],
                [
                    'lks_koderak' => 'A01',
                    'lks_kodesubrak' => '01',
                    'lks_tiperak' => 'G',
                    'lks_shelvingrak' => '02',
                    'lks_nourut' => 2,
                    'lks_prdcd' => '123450',
                    'lks_qty' => 2,
                    'lks_modify_dt' => '2026-06-10 11:45:00',
                    'lks_modify_by' => 'PETUGAS-B',
                ],
            ]);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.report', [
                'report' => 'live-manual-so',
                'cutoff' => '2026-06-10T11:45',
            ]))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Sonas/Report')
                    ->where('filters.cutoff', '2026-06-10T11:45')
                    ->where('rows.0.so_status', 'SUDAH')
                    ->where('rows.0.plano', fn (mixed $value): bool => (int) $value === 10)
                    ->where('rows.0.sel', fn (mixed $value): bool => (int) $value === 5)
                    ->where('rows.1.so_status', 'BELUM')
                    ->where('progressRows.0.total', 2)
                    ->where('progressRows.0.completed', 1)
                    ->where('summary.percentage', fn (mixed $value): bool => (float) $value === 50.0)
                    ->etc(),
            );
    }

    public function test_manual_so_keeps_the_legacy_cutoff_as_its_default(): void
    {
        $this->createSonasTables();
        DB::connection(self::DATABASE_SITE)
            ->table('tbmaster_lokasi')
            ->insert([
                'lks_koderak' => 'A01',
                'lks_kodesubrak' => '01',
                'lks_tiperak' => 'G',
                'lks_shelvingrak' => '01',
                'lks_nourut' => 1,
                'lks_prdcd' => '123450',
                'lks_qty' => 1,
                'lks_modify_dt' => '2025-07-24 11:46:00',
                'lks_modify_by' => 'PETUGAS-A',
            ]);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.report', ['report' => 'live-manual-so']))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Sonas/Report')
                    ->where('filters.cutoff', '2025-07-24T11:45')
                    ->where('rows.0.so_status', 'SUDAH')
                    ->where('summary.completed', 1)
                    ->etc(),
            );
    }

    public function test_plu_recap_aggregates_all_five_phases_and_stock_values(): void
    {
        $this->createSonasTables();
        $today = $this->databaseToday();
        $this->addProduct('123450');
        $this->addStock('123450', 5, 2);
        $this->addLhsoLocation($today, 'A01', '01', 'G', '123450', 10, 'Y', null, '01');

        foreach ([
            ['01', 9],
            ['02', 8],
            ['03', 7],
            ['04', 6],
            ['05', 5],
        ] as [$stage, $quantity]) {
            $this->addHistory($today, 'A01', '01', 'G', '123450', $stage, $quantity, '01');
        }

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.report', ['report' => 'rekap-lhso-plu']))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Sonas/Report')
                    ->where('rows.0.plu', '123450')
                    ->where('rows.0.awal', fn (mixed $value): bool => (int) $value === 9)
                    ->where('rows.0.lhso01', fn (mixed $value): bool => (int) $value === 8)
                    ->where('rows.0.lhso04', fn (mixed $value): bool => (int) $value === 5)
                    ->where('rows.0.qtyso', fn (mixed $value): bool => (int) $value === 10)
                    ->where('rows.0.qtysel', fn (mixed $value): bool => (int) $value === 5)
                    ->where('rows.0.rphplano', fn (mixed $value): bool => (float) $value === 20.0)
                    ->where('rows.0.rphlpp', fn (mixed $value): bool => (float) $value === 10.0)
                    ->where('rows.0.rphsel', fn (mixed $value): bool => (float) $value === 10.0)
                    ->where('summary.pluCount', 1)
                    ->where('summary.valueDifference', fn (mixed $value): bool => (float) $value === 10.0)
                    ->etc(),
            );
    }

    public function test_location_recap_includes_current_day_locations_with_progress_totals(): void
    {
        $this->createSonasTables();
        $today = $this->databaseToday();
        $this->addLhsoLocation($today, 'B01', '01', 'B', '123450', 3, 'Y', 'PETUGAS-A');
        $this->addLhsoLocation($today, 'A01', '01', 'G', '123451', 2, 'N', null);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.report', ['report' => 'rekap-lhso-lokasi']))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Sonas/Report')
                    ->where('rows', fn (mixed $rows): bool => count($rows) === 2)
                    ->where('progressRows.0.location', 'DISPLAY')
                    ->where('progressRows.0.completed', 1)
                    ->where('progressRows.1.location', 'STORAGE')
                    ->where('progressRows.1.completed', 0)
                    ->where('summary.total', 2)
                    ->where('summary.completed', 1)
                    ->where('summary.percentage', fn (mixed $value): bool => (float) $value === 50.0)
                    ->etc(),
            );
    }

    public function test_location_print_opens_an_escaped_80mm_print_view_with_current_stage(): void
    {
        $this->createSonasTables();
        $today = $this->databaseToday();
        $this->addLhsoLocation($today, '<A01>', '02', 'G', '123450', 3, 'Y', null, '01');
        $this->addHistory($today, 'A01', '02', 'G', '123450', '03', 2);

        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.location-print'))
            ->assertOk()
            ->assertViewIs('sonas.location-print')
            ->assertSee('size: 80mm auto')
            ->assertSee('Tahap 03')
            ->assertSee('&lt;A01&gt;', false);
    }

    public function test_manual_so_rejects_an_invalid_cutoff(): void
    {
        $this->actingAs($this->authenticatedUser())
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.sonas.report', [
                'report' => 'live-manual-so',
                'cutoff' => "2026-06-10' OR 1=1 --",
            ]))
            ->assertSessionHasErrors(['cutoff']);
    }

    public function test_unknown_sonas_report_returns_not_found(): void
    {
        $this->actingAs($this->authenticatedUser())
            ->get('/so/sonas/not-a-report')
            ->assertNotFound();
    }

    private function createSonasTables(): void
    {
        Schema::connection(self::DATABASE_SITE)->create('tbtr_lokasi_so', function (Blueprint $table): void {
            $table->temporary();
            $table->string('lso_kodeigr', 2)->nullable();
            $table->timestamp('lso_tglso')->nullable();
            $table->string('lso_koderak', 7)->nullable();
            $table->string('lso_kodesubrak', 7)->nullable();
            $table->string('lso_tiperak', 2)->nullable();
            $table->string('lso_shelvingrak', 4)->nullable();
            $table->smallInteger('lso_nourut')->nullable();
            $table->string('lso_prdcd', 8)->nullable();
            $table->string('lso_lokasi', 2)->nullable();
            $table->bigInteger('lso_qty')->nullable();
            $table->string('lso_modify_by', 32)->nullable();
            $table->string('lso_flaglimit', 1)->nullable();
        });

        Schema::connection(self::DATABASE_SITE)->create('tbhistory_lhso_sonas', function (Blueprint $table): void {
            $table->temporary();
            $table->string('lso_kodeigr', 2)->nullable();
            $table->timestamp('lso_tglso')->nullable();
            $table->string('lso_koderak', 7)->nullable();
            $table->string('lso_kodesubrak', 7)->nullable();
            $table->string('lso_tiperak', 2)->nullable();
            $table->string('lso_shelvingrak', 4)->nullable();
            $table->smallInteger('lso_nourut')->nullable();
            $table->string('lso_prdcd', 8)->nullable();
            $table->string('lso_lokasi', 2)->nullable();
            $table->bigInteger('lso_qty')->nullable();
            $table->string('lso_flagtahap', 2)->nullable();
        });

        Schema::connection(self::DATABASE_SITE)->create('tbmaster_prodmast', function (Blueprint $table): void {
            $table->temporary();
            $table->string('prd_prdcd', 8)->nullable();
            $table->string('prd_deskripsipanjang', 100)->nullable();
            $table->bigInteger('prd_frac')->nullable();
            $table->string('prd_recordid', 1)->nullable();
        });

        Schema::connection(self::DATABASE_SITE)->create('tbmaster_stock', function (Blueprint $table): void {
            $table->temporary();
            $table->string('st_prdcd', 8)->nullable();
            $table->string('st_lokasi', 2)->nullable();
            $table->bigInteger('st_saldoakhir')->nullable();
            $table->float('st_avgcost')->nullable();
        });

        Schema::connection(self::DATABASE_SITE)->create('tbmaster_lokasi', function (Blueprint $table): void {
            $table->temporary();
            $table->string('lks_koderak', 7)->nullable();
            $table->string('lks_kodesubrak', 7)->nullable();
            $table->string('lks_tiperak', 2)->nullable();
            $table->string('lks_shelvingrak', 4)->nullable();
            $table->smallInteger('lks_nourut')->nullable();
            $table->string('lks_prdcd', 8)->nullable();
            $table->bigInteger('lks_qty')->nullable();
            $table->timestamp('lks_modify_dt')->nullable();
            $table->string('lks_modify_by', 32)->nullable();
        });
    }

    private function addProduct(string $plu): void
    {
        DB::connection(self::DATABASE_SITE)
            ->table('tbmaster_prodmast')
            ->insert([
                'prd_prdcd' => $plu,
                'prd_deskripsipanjang' => "PRODUK {$plu}",
                'prd_frac' => 1,
                'prd_recordid' => null,
            ]);
    }

    private function addStock(string $plu, int $balance, float $averageCost): void
    {
        DB::connection(self::DATABASE_SITE)
            ->table('tbmaster_stock')
            ->insert([
                'st_prdcd' => $plu,
                'st_lokasi' => '01',
                'st_saldoakhir' => $balance,
                'st_avgcost' => $averageCost,
            ]);
    }

    private function addLhsoLocation(
        string $date,
        string $rack,
        string $subrack,
        string $rackType,
        string $plu,
        int $quantity,
        string $limitFlag,
        ?string $operator,
        string $location = '01',
    ): void {
        DB::connection(self::DATABASE_SITE)
            ->table('tbtr_lokasi_so')
            ->insert([
                'lso_kodeigr' => '01',
                'lso_tglso' => "{$date} 08:00:00",
                'lso_koderak' => $rack,
                'lso_kodesubrak' => $subrack,
                'lso_tiperak' => $rackType,
                'lso_shelvingrak' => '01',
                'lso_nourut' => 1,
                'lso_prdcd' => $plu,
                'lso_lokasi' => $location,
                'lso_qty' => $quantity,
                'lso_modify_by' => $operator,
                'lso_flaglimit' => $limitFlag,
            ]);
    }

    private function addHistory(
        string $date,
        string $rack,
        string $subrack,
        string $rackType,
        string $plu,
        string $stage,
        int $quantity,
        string $location = '01',
    ): void {
        DB::connection(self::DATABASE_SITE)
            ->table('tbhistory_lhso_sonas')
            ->insert([
                'lso_kodeigr' => '01',
                'lso_tglso' => "{$date} 08:00:00",
                'lso_koderak' => $rack,
                'lso_kodesubrak' => $subrack,
                'lso_tiperak' => $rackType,
                'lso_shelvingrak' => '01',
                'lso_nourut' => 1,
                'lso_prdcd' => $plu,
                'lso_lokasi' => $location,
                'lso_qty' => $quantity,
                'lso_flagtahap' => $stage,
            ]);
    }

    private function databaseToday(): string
    {
        return (string) DB::connection(self::DATABASE_SITE)
            ->scalar('SELECT CURRENT_DATE::text');
    }

    private function authenticatedUser(): DatabaseUser
    {
        return (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
    }
}
