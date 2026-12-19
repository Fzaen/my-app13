<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SoIcControllerTest extends TestCase
{
    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_to_login_from_soic_pages(): void
    {
        foreach ([
            'so.ic.live',
            'so.ic.results',
            'so.ic.report',
            'so.ic.recap',
            'so.ic.live.location-racks.data',
            'so.ic.live.location-racks',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_can_open_live_soic_with_progress_and_rows(): void
    {
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('so.ic.live'));
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('SoIc/Index')
                ->where('mode', 'live')
                ->where('title', 'Live SOIC')
                ->has('rows')
                ->has('progressRows')
                ->etc()
        );

        $this->assertNotNull(collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'tbtr_tempso'),
        ));
        $this->assertNotNull(collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'lso_flagtahap'),
        ));
    }

    public function test_progress_refresh_uses_the_selected_stage(): void
    {
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->getJson(route('so.ic.live.progress', ['stage' => '03']));
        });

        $response->assertOk()->assertExactJson(['rows' => []]);
        $progressQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'lso_flagtahap'),
        );
        $this->assertNotNull($progressQuery);
        $this->assertSame(['03'], $progressQuery['bindings']);
    }

    public function test_results_use_the_selected_date_as_a_bound_value(): void
    {
        $date = '2026-07-18';
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response, $date): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('so.ic.results', ['date' => $date]));
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('SoIc/Index')
                ->where('mode', 'results')
                ->where('date', $date)
                ->has('rows')
                ->etc()
        );

        $resultsQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'prior_reset'),
        );
        $this->assertNotNull($resultsQuery);
        $this->assertSame([$date, $date, $date], $resultsQuery['bindings']);
    }

    public function test_results_reject_an_invalid_date(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->getJson(route('so.ic.results', ['date' => '2026-02-30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    public function test_report_uses_the_selected_date_for_each_query(): void
    {
        $date = '2026-07-18';
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response, $date): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('so.ic.report', [
                    'date' => $date,
                    'target' => 'TARGET-01',
                    'storage' => '10',
                ]));
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('SoIc/Index')
                ->where('mode', 'report')
                ->where('date', $date)
                ->where('target', 'TARGET-01')
                ->where('storage', '10')
                ->has('report.plus')
                ->has('report.minus')
                ->etc()
        );

        $reportQueries = collect($queries)->filter(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'rso_tglso::date ='),
        );
        $this->assertCount(3, $reportQueries);
        foreach ($reportQueries as $query) {
            $this->assertSame([$date], $query['bindings']);
        }
    }

    public function test_recap_filters_by_the_selected_year_and_contains_all_months(): void
    {
        $year = 2026;
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response, $year): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('so.ic.recap', ['year' => $year]));
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('SoIc/Index')
                ->where('mode', 'recap')
                ->where('year', $year)
                ->has('rows')
                ->etc()
        );

        $recapQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'sourcedata'),
        );
        $this->assertNotNull($recapQuery);
        $this->assertSame([$year, $year], $recapQuery['bindings']);
        $this->assertStringContainsString('"01_QTY"', $recapQuery['query']);
        $this->assertStringContainsString('"12_RPH"', $recapQuery['query']);
    }

    public function test_location_racks_are_loaded_from_todays_soic_items(): void
    {
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('so.ic.live.location-racks'));
        });

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('SoIc/Index')
                ->where('mode', 'location-racks')
                ->has('rows')
                ->etc()
        );

        $rackQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'select distinct lks_koderak'),
        );
        $this->assertNotNull($rackQuery);
        $this->assertStringContainsString('tbtr_tempso', strtolower($rackQuery['query']));
    }

    public function test_location_rack_data_returns_json_for_the_print_dialog(): void
    {
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->getJson(route('so.ic.live.location-racks.data'));
        });

        $response->assertOk()->assertExactJson(['rows' => []]);
        $rackQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'select distinct lks_koderak'),
        );
        $this->assertNotNull($rackQuery);
        $this->assertStringContainsString('tbtr_tempso', strtolower($rackQuery['query']));
    }

    public function test_recap_rejects_a_year_outside_the_supported_range(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->getJson(route('so.ic.recap', ['year' => 1800]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);
    }
}
