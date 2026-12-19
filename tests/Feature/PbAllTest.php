<?php

namespace Tests\Feature;

use App\Exports\PbSummaryExport;
use App\Models\Auth\DatabaseUser;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class PbAllTest extends TestCase
{
    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_to_login_from_pb_all(): void
    {
        $this->get('/pb/all')->assertRedirect(route('login'));

        $this->getJson(route('pb.all.data'))
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_read_pb_all_from_selected_sim_database(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $response = null;
        DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response, $user): void {
            $response = $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get('/pb/all');
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('Pb/All')
                ->has('rows')
                ->etc()
        );
    }

    public function test_pb_all_defaults_to_the_last_seven_calendar_days(): void
    {
        $this->travelTo('2026-12-18 10:00:00');
        $response = null;
        DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('pb.all'));
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('Pb/All')
                ->where('startDate', '2026-12-12')
                ->where('endDate', '2026-12-18')
                ->has('rows')
                ->etc()
        );
    }

    public function test_authenticated_user_can_load_pb_all_for_a_selected_date_range(): void
    {
        $startDate = '2026-12-10';
        $endDate = '2026-12-18';
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (
            &$response,
            $startDate,
            $endDate,
        ): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->getJson(route('pb.all.data', [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]));
        });

        $response->assertExactJson(['rows' => []]);
        $summaryQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'tbtr_obi_h')
                && str_contains(strtolower($query['query']), 'obi_tglpb')
                && str_contains(strtolower($query['query']), '::date'),
        );
        $this->assertNotNull($summaryQuery);
        $this->assertSame([$startDate, $endDate], $summaryQuery['bindings']);
        $sql = strtolower($summaryQuery['query']);
        $this->assertStringContainsString(
            "count(case when obi_kdekspedisi like '%indopaket%' and obi_recid = '6' then 1 end) as indo_paket",
            $sql,
        );
        $this->assertStringContainsString(
            "count(case when obi_kdekspedisi like '%ambil di%' and obi_recid = '6' then 1 end) as ambil_ditoko",
            $sql,
        );
        $this->assertStringNotContainsString("obi_recid not like 'b%'", $sql);
    }

    public function test_pb_all_rejects_a_date_range_when_the_start_is_after_the_end(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']))
            ->getJson(route('pb.all.data', [
                'start_date' => '2026-12-19',
                'end_date' => '2026-12-18',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'end_date']);
    }

    public function test_authenticated_user_can_export_the_pb_all_summary_to_excel(): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->get(route('pb.all.export'))
            ->assertOk();

        Excel::assertDownloaded(
            'pb-all-h7.xlsx',
            fn (PbSummaryExport $export): bool => $export->headings()[0] === 'TGL',
        );
    }
}
