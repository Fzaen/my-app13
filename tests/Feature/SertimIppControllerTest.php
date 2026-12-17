<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SertimIppControllerTest extends TestCase
{
    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_to_login_from_sertim_ipp(): void
    {
        $this->get(route('info.sertim-ipp'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_sertim_ipp_without_searching(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->get(route('info.sertim-ipp'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Info/SertimIpp/Index')
                ->where('noTrx', '')
                ->where('results.awb', [])
                ->where('results.serahTerima', [])
                ->where('results.createLogs', [])
                ->where('results.handoverLogs', [])
                ->where('results.apiLogs', [])
                ->where('results.dsp', [])
                ->etc()
            );
    }

    public function test_search_loads_all_sertim_data_with_the_transaction_as_a_bound_value(): void
    {
        $response = null;
        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use (&$response): void {
            $response = $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('info.sertim-ipp', ['no_trx' => '4681310']));
        });

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Info/SertimIpp/Index')
            ->where('noTrx', '4681310')
            ->has('results.awb')
            ->has('results.serahTerima')
            ->has('results.createLogs')
            ->has('results.handoverLogs')
            ->has('results.apiLogs')
            ->has('results.dsp')
            ->etc()
        );

        $dataQueries = collect($queries)->filter(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'tbtr_awb_ipp')
                || str_contains(strtolower($query['query']), 'tbtr_serahterima_ipp')
                || str_contains(strtolower($query['query']), 'log_createawb')
                || str_contains(strtolower($query['query']), 'log_serahterima_ipp')
                || str_contains(strtolower($query['query']), 'logssertimipp_api')
                || str_contains(strtolower($query['query']), 'tbtr_dsp_spi'),
        );

        $this->assertCount(6, $dataQueries);

        foreach ($dataQueries as $query) {
            $this->assertSame(['%4681310%'], $query['bindings']);
        }
    }

    public function test_search_rejects_non_numeric_transaction_numbers(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->getJson(route('info.sertim-ipp', ['no_trx' => '4681310%']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['no_trx']);
    }
}
