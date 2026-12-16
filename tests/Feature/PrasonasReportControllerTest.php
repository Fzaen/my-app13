<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PrasonasReportControllerTest extends TestCase
{
    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_to_login_from_a_prasonas_report(): void
    {
        $this->get(route('so.prasonas.report', ['report' => 'slp']))
            ->assertRedirect(route('login'));
    }

    #[DataProvider('reportSlugs')]
    public function test_authenticated_user_can_open_each_prasonas_report(string $report, string $title): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $query = ['report' => $report];
        $expectedBindings = [];

        if ($report === 'budget-so') {
            $query['tglstart'] = '2026-01-01';
            $query['tglend'] = '2026-10-30';
            $expectedBindings = [
                '2026-01-01',
                '2026-10-30',
                '2026-01-01',
                '2026-10-30',
                '2026-01-01',
                '2026-10-30',
                '2026-01-01',
                '2026-10-30',
            ];
        }

        $queryLog = DB::connection(self::DATABASE_SITE)->pretend(function () use ($user, $query, $title): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('so.prasonas.report', $query))
                ->assertInertia(
                    fn (Assert $page) => $page
                        ->component('Prasonas/Report')
                        ->where('report', $query['report'])
                        ->where('reportTitle', $title)
                        ->has('rows')
                        ->etc(),
                );
        });

        $this->assertCount($report === 'stock-retur' ? 3 : 2, $queryLog);

        if ($report === 'budget-so') {
            $this->assertSame($expectedBindings, $queryLog[count($queryLog) - 1]['bindings']);
        }
    }

    public function test_unknown_prasonas_report_returns_not_found(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->get(route('so.prasonas.report', ['report' => 'not-a-report']))
            ->assertNotFound();
    }

    public function test_budget_so_rejects_reversed_dates(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.prasonas.report', [
                'report' => 'budget-so',
                'tglstart' => '2026-09-10',
                'tglend' => '2026-09-01',
            ]))
            ->assertSessionHasErrors(['tglstart', 'tglend']);
    }

    public function test_budget_so_rejects_sql_injection_in_a_date_filter(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('so.prasonas.report', [
                'report' => 'budget-so',
                'tglstart' => "2026-01-01' OR 1=1 --",
                'tglend' => '2026-10-30',
            ]))
            ->assertSessionHasErrors('tglstart');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function reportSlugs(): array
    {
        return [
            'SLP' => ['slp', 'SLP'],
            'SPB' => ['spb', 'SPB'],
            'ACOST NULL' => ['acost-null', 'ACOST NULL'],
            'ACOST 25%' => ['acost-25', 'ACOST 25%'],
            'PLANO STORAGE <= 0' => ['plano-storage-zero', 'PLANO STORAGE <= 0'],
            'PLANO ADA LPP 0' => ['plano-ada-lpp-zero', 'PLANO ADA LPP 0'],
            'LPP ADA PLANO 0' => ['lpp-ada-plano-zero', 'LPP ADA PLANO 0'],
            'PLANO MINUS' => ['plano-minus', 'PLANO MINUS'],
            'LPP MINUS' => ['lpp-minus', 'LPP MINUS'],
            'NON LOKASI' => ['non-lokasi', 'NON LOKASI'],
            'DISCONTINUE' => ['discontinue', 'DISCONTINUE'],
            'TAG N.X' => ['tag-nx', 'TAG N.X'],
            'STOCK RETUR' => ['stock-retur', 'STOCK RETUR'],
            'STOCK RUSAK' => ['stock-rusak', 'STOCK RUSAK'],
            'MONITORING BIGGEST 25' => ['monitoring-biggest-25', 'MONITORING BIGGEST 25'],
            'MONITORING SONAS01' => ['monitoring-sonas01', 'MONITORING SONAS01'],
            'MONITORING SONAS02' => ['monitoring-sonas02', 'MONITORING SONAS02'],
            'ALL LOKASI' => ['all-lokasi', 'ALL LOKASI'],
            'LOKASI SONAS' => ['lokasi-sonas', 'LOKASI SONAS'],
            'BUDGET SO' => ['budget-so', 'BUDGET SO'],
        ];
    }
}
