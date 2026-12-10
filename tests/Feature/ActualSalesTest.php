<?php

namespace Tests\Feature;

use App\Exports\ActualSalesCashbackExport;
use App\Exports\ActualSalesExport;
use App\Models\Auth\DatabaseUser;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ActualSalesTest extends TestCase
{
    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_to_login_from_actual_sales(): void
    {
        $this->get(route('manual-book.actual-sales'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_actual_sales(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->get(route('manual-book.actual-sales'))
            ->assertForbidden();
    }

    public function test_ed1_can_view_actual_sales_for_the_selected_date(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);
        $date = '2026-12-05';

        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use ($user, $date): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('manual-book.actual-sales', ['date' => $date]))
                ->assertInertia(
                    fn ($page) => $page
                        ->component('ManualBook/ActualSales')
                        ->where('date', $date)
                        ->has('rows')
                        ->etc()
                );
        });

        $actualSalesQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'full join'),
        );

        $this->assertNotNull($actualSalesQuery);
        $this->assertSame([$date, '2026-12-06', $date, '2026-12-06'], $actualSalesQuery['bindings']);
        $this->assertStringContainsString('tbtr_jualdetail', strtolower($actualSalesQuery['query']));
        $this->assertStringContainsString('tbtr_jualheader', strtolower($actualSalesQuery['query']));
        $this->assertStringContainsString('tbtr_obi_h', strtolower($actualSalesQuery['query']));
        $this->assertStringContainsString(
            "trjd_transactiondate >= '{$date}'",
            strtolower($actualSalesQuery['query']),
        );
        $this->assertStringNotContainsString('trjd_transactiondate::date', strtolower($actualSalesQuery['query']));
    }

    public function test_actual_sales_uses_yesterday_as_the_default_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(12, 0));
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        DB::connection(self::DATABASE_SITE)->pretend(function () use ($user): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('manual-book.actual-sales'))
                ->assertInertia(
                    fn ($page) => $page
                        ->component('ManualBook/ActualSales')
                        ->where('date', '2026-12-07')
                        ->etc()
                );
        });
    }

    public function test_actual_sales_rejects_an_invalid_date(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ED1']))
            ->getJson(route('manual-book.actual-sales', ['date' => '2026-02-30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    public function test_ed1_can_view_cashback_summary_for_the_selected_date(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);
        $date = '2026-12-05';

        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use ($user, $date): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('manual-book.actual-sales', ['date' => $date, 'tab' => 'cashback']))
                ->assertInertia(
                    fn ($page) => $page
                        ->component('ManualBook/ActualSales')
                        ->where('date', $date)
                        ->where('tab', 'cashback')
                        ->has('rows')
                        ->etc()
                );
        });

        $cashbackQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'promo_klikigr'),
        );

        $this->assertNotNull($cashbackQuery);
        $this->assertSame(
            [$date, '2026-12-06', $date, '2026-12-06', $date, '2026-12-06'],
            $cashbackQuery['bindings'],
        );
        $this->assertStringContainsString('m_promosi_h', strtolower($cashbackQuery['query']));
        $this->assertStringContainsString('tbtr_transaksi_promosi', strtolower($cashbackQuery['query']));
        $this->assertStringContainsString('status_perbandingan_total', strtolower($cashbackQuery['query']));
        $this->assertStringNotContainsString('obi_tglstruk::date =', strtolower($cashbackQuery['query']));
    }

    public function test_ed1_can_open_cashback_details_using_a_bound_receipt_key(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);
        $date = '2026-12-05';
        $pbstruk = '2026120501ONL00008S';

        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use ($user, $date, $pbstruk): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->getJson(route('manual-book.actual-sales.cashback.details', [
                    'date' => $date,
                    'pbstruk' => $pbstruk,
                ]))
                ->assertOk()
                ->assertExactJson([]);
        });

        $cashbackDetailQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'promo_klikigr'),
        );

        $this->assertNotNull($cashbackDetailQuery);
        $this->assertSame([
            $date,
            '2026-12-06',
            $pbstruk,
            $date,
            '2026-12-06',
            $pbstruk,
            $date,
            '2026-12-06',
            $pbstruk,
        ], $cashbackDetailQuery['bindings']);
        $this->assertStringContainsString('m_promosi_h', strtolower($cashbackDetailQuery['query']));
        $this->assertStringContainsString('tbtr_transaksi_promosi', strtolower($cashbackDetailQuery['query']));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_cashback_details(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->getJson(route('manual-book.actual-sales.cashback.details', [
                'date' => '2026-12-05',
                'pbstruk' => '2026120501ONL00008S',
            ]))
            ->assertForbidden();
    }

    public function test_cashback_details_reject_an_invalid_pbstruk(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ED1']))
            ->getJson(route('manual-book.actual-sales.cashback.details', [
                'date' => '2026-12-05',
                'pbstruk' => '',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pbstruk']);
    }

    public function test_ed1_can_export_actual_sales_for_the_selected_date(): void
    {
        Excel::fake();
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);
        $date = '2026-12-05';

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->post(route('manual-book.actual-sales.export'), [
                'date' => $date,
                'row_keys' => [],
            ])
            ->assertOk();

        Excel::assertDownloaded(
            "actual-sales-{$date}.xlsx",
            fn (ActualSalesExport $export): bool => $export->headings()[0] === 'NOPB',
        );
    }

    public function test_ed1_can_export_cashback_summary(): void
    {
        Excel::fake();
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);
        $date = '2026-12-05';

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_SITE])
            ->post(route('manual-book.actual-sales.cashback.export'), [
                'date' => $date,
                'row_keys' => [],
            ])
            ->assertOk();

        Excel::assertDownloaded(
            "actual-sales-cashback-{$date}.xlsx",
            fn (ActualSalesCashbackExport $export): bool => $export->headings()[0] === 'KODE MEMBER',
        );
    }

    public function test_guest_is_redirected_to_login_from_actual_sales_export(): void
    {
        $this->post(route('manual-book.actual-sales.export'), [
            'date' => '2026-12-05',
            'row_keys' => [],
        ])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_actual_sales_export(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'ADM']))
            ->post(route('manual-book.actual-sales.export'), [
                'date' => '2026-12-05',
                'row_keys' => [],
            ])
            ->assertForbidden();
    }
}
