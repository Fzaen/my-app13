<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use App\Models\FrontEnd\MemberInfo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class MemberDetailTest extends TestCase
{
    private const DATABASE_CONNECTION = 'spi1m_banjarbaru_sim';

    private const MEMBER_CODE = 'GJ8279';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.'.self::DATABASE_CONNECTION => [
                ...config('database.connections.sqlite'),
                'database' => ':memory:',
            ],
        ]);
        DB::purge(self::DATABASE_CONNECTION);
    }

    public function test_guest_is_redirected_to_login_from_member_detail(): void
    {
        $this->get(route('info.member'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_member_detail_page(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $response = $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_CONNECTION])
            ->get(route('info.member'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Info/Member')
            ->where('memberSearch', '')
            ->where('member', null)
            ->where('purchaseHistory', [])
            ->where('visits', [])
        );
    }

    public function test_member_suggestions_only_include_registered_special_members(): void
    {
        $this->createCustomerTable();
        DB::connection(self::DATABASE_CONNECTION)->table('tbmaster_customer')->insert([
            [
                'cus_kodemember' => self::MEMBER_CODE,
                'cus_namamember' => 'MEMBER UJI',
                'cus_hpmember' => '08123456789',
                'cus_tglregistrasi' => '2025-01-01',
                'cus_flagmemberkhusus' => 'Y',
            ],
            [
                'cus_kodemember' => 'GJ8280',
                'cus_namamember' => 'BELUM TERDAFTAR',
                'cus_hpmember' => null,
                'cus_tglregistrasi' => null,
                'cus_flagmemberkhusus' => 'Y',
            ],
            [
                'cus_kodemember' => 'GJ8281',
                'cus_namamember' => 'MEMBER BIRU',
                'cus_hpmember' => null,
                'cus_tglregistrasi' => '2025-01-01',
                'cus_flagmemberkhusus' => 'N',
            ],
        ]);
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        try {
            $response = $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_CONNECTION])
                ->getJson(route('info.member.suggestions', ['search' => 'GJ82']));

            $response->assertOk();
            $this->assertSame([
                [
                    'member_code' => self::MEMBER_CODE,
                    'member_name' => 'MEMBER UJI',
                    'phone' => '08123456789',
                ],
            ], $response->json('suggestions'));
        } finally {
            Schema::connection(self::DATABASE_CONNECTION)->dropIfExists('tbmaster_customer');
        }
    }

    public function test_member_detail_scopes_to_the_selected_branch_and_formats_numeric_segment(): void
    {
        $this->createCustomerTable();
        $this->createMemberDetailLookupTables();

        $connection = DB::connection(self::DATABASE_CONNECTION);
        $connection->table('tbmaster_customer')->insert([
            'cus_kodemember' => self::MEMBER_CODE,
            'cus_namamember' => 'MEMBER UJI',
            'cus_kodeigr' => '1M',
            'cus_kodeoutlet' => '01',
            'cus_kodesuboutlet' => '001',
            'cus_alamatmember5' => 'ALAMAT UJI',
            'cus_alamatmember6' => 'KOTA UJI',
        ]);
        $connection->table('tbmaster_customer')->insert([
            'cus_kodemember' => 'IGR27MEMBER',
            'cus_kodeigr' => '27',
        ]);
        $connection->table('tbmaster_customercrm')->insert([
            'crm_kodemember' => self::MEMBER_CODE,
            'crm_idsegment' => 3,
            'crm_email' => 'member@example.test',
        ]);
        $connection->table('tbmaster_segmentasi')->insert([
            'seg_id' => 3,
            'seg_nama' => 'SEGMENT 3',
        ]);
        $connection->table('tbmaster_cabang')->insert([
            'cab_kodecabang' => '1M',
            'cab_namacabang' => 'BANJARBARU',
        ]);
        $connection->table('tbmaster_outlet')->insert([
            'out_kodeoutlet' => '01',
            'out_namaoutlet' => 'OUTLET UJI',
        ]);
        $connection->table('tbmaster_suboutlet')->insert([
            'sub_kodesuboutlet' => '001',
            'sub_namasuboutlet' => 'SUBOUTLET UJI',
        ]);

        $member = (new MemberInfo)->findByCode(self::MEMBER_CODE, self::DATABASE_CONNECTION);

        $this->assertNotNull($member);
        $this->assertSame('3 / SEGMENT 3', $member['segment']);
        $this->assertNull((new MemberInfo)->findByCode('IGR27MEMBER', self::DATABASE_CONNECTION));
    }

    public function test_point_popup_calculates_balance_from_selected_database_transactions(): void
    {
        $this->createCustomerTable();
        Schema::connection(self::DATABASE_CONNECTION)->create('tbtr_perolehanmypoin', function (Blueprint $table): void {
            $table->string('por_kodemember');
            $table->string('por_kodetransaksi')->nullable();
            $table->integer('por_perolehanpoint');
            $table->string('por_flagupdate')->nullable();
            $table->string('por_kodemypoin')->nullable();
            $table->timestamp('por_create_dt')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbtr_penukaranmypoin', function (Blueprint $table): void {
            $table->string('pot_kodemember');
            $table->string('pot_kodetransaksi')->nullable();
            $table->integer('pot_penukaranpoint')->default(0);
            $table->integer('pot_redeempoint')->default(0);
            $table->string('pot_kodemypoin')->nullable();
            $table->timestamp('pot_create_dt')->nullable();
        });
        DB::connection(self::DATABASE_CONNECTION)->table('tbmaster_customer')->insert([
            'cus_kodemember' => self::MEMBER_CODE,
        ]);
        DB::connection(self::DATABASE_CONNECTION)->table('tbtr_perolehanmypoin')->insert([
            [
                'por_kodemember' => self::MEMBER_CODE,
                'por_kodetransaksi' => 'EARN-1',
                'por_perolehanpoint' => 100,
                'por_flagupdate' => 'Y',
                'por_kodemypoin' => '08123456789',
                'por_create_dt' => '2026-11-01 10:00:00',
            ],
            [
                'por_kodemember' => self::MEMBER_CODE,
                'por_kodetransaksi' => 'EARN-2',
                'por_perolehanpoint' => 20,
                'por_flagupdate' => 'N',
                'por_kodemypoin' => '08987654321',
                'por_create_dt' => '2026-11-02 10:00:00',
            ],
        ]);
        DB::connection(self::DATABASE_CONNECTION)->table('tbtr_penukaranmypoin')->insert([
            'pot_kodemember' => self::MEMBER_CODE,
            'pot_kodetransaksi' => 'REDEEM-1',
            'pot_penukaranpoint' => 30,
            'pot_redeempoint' => 5,
            'pot_kodemypoin' => '08123456789',
            'pot_create_dt' => '2026-11-03 10:00:00',
        ]);
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        try {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_CONNECTION])
                ->getJson(route('info.member.popup', [
                    'panel' => 'points',
                    'member' => self::MEMBER_CODE,
                ]))
                ->assertOk()
                ->assertJsonPath('summary.earned', 100)
                ->assertJsonPath('summary.failed', 20)
                ->assertJsonPath('summary.redeemed', 30)
                ->assertJsonPath('summary.redeemed_points', 5)
                ->assertJsonPath('summary.balance', 65)
                ->assertJsonCount(3, 'transactions');
        } finally {
            Schema::connection(self::DATABASE_CONNECTION)->dropIfExists('tbtr_perolehanmypoin');
            Schema::connection(self::DATABASE_CONNECTION)->dropIfExists('tbtr_penukaranmypoin');
            Schema::connection(self::DATABASE_CONNECTION)->dropIfExists('tbmaster_customer');
        }
    }

    public function test_sales_popup_returns_monthly_sales_rows_for_the_selected_member(): void
    {
        $sales = collect([
            (object) [
                'month' => '2026-11',
                'gross' => 120000,
                'sales' => 108108.11,
                'margin' => 18000,
                'variants' => 3,
                'receipts' => 2,
            ],
        ]);
        $this->mock(MemberInfo::class, function (MockInterface $mock) use ($sales): void {
            $mock->shouldReceive('hasMember')
                ->once()
                ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                ->andReturn(true);
            $mock->shouldReceive('monthlySales')
                ->once()
                ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                ->andReturn($sales);
        });
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_CONNECTION])
            ->getJson(route('info.member.popup', [
                'panel' => 'sales',
                'member' => self::MEMBER_CODE,
            ]))
            ->assertOk()
            ->assertJsonPath('sales.0.month', '2026-11')
            ->assertJsonPath('sales.0.sales', 108108.11)
            ->assertJsonPath('sales.0.margin', 18000);
    }

    public function test_visit_photo_link_uses_public_month_folder_and_rejects_path_segments(): void
    {
        $monthFolder = public_path('fotosurveyor/2026-12');
        $createdMonthFolder = ! is_dir($monthFolder);
        $photoName = 'member-detail-test-'.Str::uuid();
        $photoPath = $monthFolder.DIRECTORY_SEPARATOR.$photoName.'.jpeg';

        try {
            if ($createdMonthFolder && ! mkdir($monthFolder, 0777, true) && ! is_dir($monthFolder)) {
                throw new RuntimeException('Unable to create the test photo directory.');
            }

            if (file_put_contents($photoPath, 'test image') === false) {
                throw new RuntimeException('Unable to create the test photo file.');
            }

            $this->mock(MemberInfo::class, function (MockInterface $mock) use ($photoName): void {
                $mock->shouldReceive('findByCode')
                    ->once()
                    ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                    ->andReturn(['member_code' => self::MEMBER_CODE]);
                $mock->shouldReceive('recentPurchases')
                    ->once()
                    ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                    ->andReturn(collect());
                $mock->shouldReceive('recentVisits')
                    ->once()
                    ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                    ->andReturn(collect([
                        (object) [
                            'photo' => $photoName,
                            'visited_at' => '2026-12-01 10:00:00',
                        ],
                        (object) [
                            'photo' => '../outside',
                            'visited_at' => '2026-12-01 10:00:00',
                        ],
                    ]));
            });
            $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

            $response = $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_CONNECTION])
                ->get(route('info.member', ['member' => self::MEMBER_CODE]));

            $response->assertInertia(fn (Assert $page) => $page
                ->component('Info/Member')
                ->where('visits.0.photo_url', asset("fotosurveyor/2026-12/{$photoName}.jpeg"))
                ->where('visits.1.photo_url', null)
            );
        } finally {
            if (is_file($photoPath)) {
                unlink($photoPath);
            }

            if ($createdMonthFolder && is_dir($monthFolder)) {
                $directoryContents = scandir($monthFolder);

                if ($directoryContents !== false && count($directoryContents) === 2) {
                    rmdir($monthFolder);
                }
            }
        }
    }

    public function test_receipt_item_export_downloads_excel_for_a_member_receipt(): void
    {
        $transactionCode = '20261130A1X000123S';
        Excel::fake();
        $this->mock(MemberInfo::class, function (MockInterface $mock) use ($transactionCode): void {
            $mock->shouldReceive('hasMember')
                ->once()
                ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                ->andReturn(true);
            $mock->shouldReceive('hasReceipt')
                ->once()
                ->with(self::MEMBER_CODE, $transactionCode, self::DATABASE_CONNECTION)
                ->andReturn(true);
        });
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_CONNECTION])
            ->get(route('info.member.receipt-export', [
                'member' => self::MEMBER_CODE,
                'transaction' => $transactionCode,
            ]))
            ->assertOk();

        Excel::assertDownloaded('detail-member-gj8279-struk-20261130a1x000123s.xlsx');
    }

    public function test_receipt_item_export_returns_not_found_for_a_receipt_not_owned_by_the_member(): void
    {
        $transactionCode = '20261130A1X000123S';
        $this->mock(MemberInfo::class, function (MockInterface $mock) use ($transactionCode): void {
            $mock->shouldReceive('hasMember')
                ->once()
                ->with(self::MEMBER_CODE, self::DATABASE_CONNECTION)
                ->andReturn(true);
            $mock->shouldReceive('hasReceipt')
                ->once()
                ->with(self::MEMBER_CODE, $transactionCode, self::DATABASE_CONNECTION)
                ->andReturn(false);
        });
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => self::DATABASE_CONNECTION])
            ->get(route('info.member.receipt-export', [
                'member' => self::MEMBER_CODE,
                'transaction' => $transactionCode,
            ]))
            ->assertNotFound();
    }

    public function test_receipt_item_export_binds_member_and_transaction_values_to_the_query(): void
    {
        $transactionCode = "20261130' OR 1=1 --";
        $query = (new MemberInfo)->salesItemDetails(
            self::MEMBER_CODE,
            self::DATABASE_CONNECTION,
            $transactionCode,
        );

        $this->assertSame(['1M', self::MEMBER_CODE, $transactionCode], $query->getBindings());
        $this->assertSame(false, str_contains($query->toSql(), $transactionCode));
    }

    public function test_receipt_list_uses_the_same_detail_rows_as_member_sales_and_exports(): void
    {
        $queries = DB::connection(self::DATABASE_CONNECTION)->pretend(function (): void {
            (new MemberInfo)->receipts(self::MEMBER_CODE, self::DATABASE_CONNECTION);
        });

        $this->assertCount(1, $queries);
        $sql = strtolower($queries[0]['query']);
        $this->assertSame(2, substr_count($sql, 'tbtr_jualdetail'));
        $this->assertStringContainsString('union', $sql);
        $this->assertStringNotContainsString('tbtr_jualheader', $sql);
        $this->assertStringContainsString('as transaction_code', $sql);
    }

    public function test_monthly_sales_query_joins_products_for_margin_calculation(): void
    {
        $queries = DB::connection(self::DATABASE_CONNECTION)->pretend(function (): void {
            (new MemberInfo)->monthlySales(self::MEMBER_CODE, self::DATABASE_CONNECTION);
        });

        $this->assertCount(1, $queries);
        $sql = strtolower($queries[0]['query']);
        $this->assertStringContainsString('"tbmaster_prodmast" as "product"', $sql);
        $this->assertStringContainsString('product.prd_unit', $sql);
    }

    public function test_member_item_export_returns_an_excel_download_for_the_selected_database(): void
    {
        $this->createCustomerTable();
        DB::connection(self::DATABASE_CONNECTION)->table('tbmaster_customer')->insert([
            'cus_kodemember' => self::MEMBER_CODE,
        ]);
        Excel::fake();
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        try {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_CONNECTION])
                ->get(route('info.member.export', ['member' => self::MEMBER_CODE]))
                ->assertOk();

            Excel::assertDownloaded('detail-member-gj8279.xlsx');
        } finally {
            Schema::connection(self::DATABASE_CONNECTION)->dropIfExists('tbmaster_customer');
        }
    }

    private function createCustomerTable(): void
    {
        Schema::connection(self::DATABASE_CONNECTION)->create('tbmaster_customer', function (Blueprint $table): void {
            $table->string('cus_kodemember')->primary();
            $table->string('cus_kodeigr')->default('1M');
            $table->string('cus_namamember')->nullable();
            $table->string('cus_hpmember')->nullable();
            $table->string('cus_kodeoutlet')->nullable();
            $table->string('cus_kodesuboutlet')->nullable();
            $table->string('cus_alamatmember5')->nullable();
            $table->string('cus_alamatmember6')->nullable();
            $table->timestamp('cus_tglregistrasi')->nullable();
            $table->string('cus_recordid')->nullable();
            $table->string('cus_flagmemberkhusus')->nullable();
        });
    }

    private function createMemberDetailLookupTables(): void
    {
        Schema::connection(self::DATABASE_CONNECTION)->create('tbmaster_customercrm', function (Blueprint $table): void {
            $table->string('crm_kodemember')->primary();
            $table->bigInteger('crm_idsegment')->nullable();
            $table->string('crm_email')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbmaster_segmentasi', function (Blueprint $table): void {
            $table->bigInteger('seg_id')->primary();
            $table->string('seg_nama')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbmaster_cabang', function (Blueprint $table): void {
            $table->string('cab_kodecabang')->primary();
            $table->string('cab_namacabang')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbmaster_outlet', function (Blueprint $table): void {
            $table->string('out_kodeoutlet')->primary();
            $table->string('out_namaoutlet')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbmaster_suboutlet', function (Blueprint $table): void {
            $table->string('sub_kodesuboutlet')->primary();
            $table->string('sub_namasuboutlet')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbtr_perolehanmypoin', function (Blueprint $table): void {
            $table->string('por_kodemember');
            $table->string('por_flagupdate')->nullable();
            $table->integer('por_perolehanpoint')->nullable();
            $table->string('por_kodemypoin')->nullable();
        });
        Schema::connection(self::DATABASE_CONNECTION)->create('tbtr_penukaranmypoin', function (Blueprint $table): void {
            $table->string('pot_kodemember');
            $table->integer('pot_penukaranpoint')->nullable();
            $table->integer('pot_redeempoint')->nullable();
            $table->string('pot_kodemypoin')->nullable();
        });
    }
}
