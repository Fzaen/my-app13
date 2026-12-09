<?php

namespace Tests\Feature;

use App\Models\Auth\DatabaseUser;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ManualBookControllerTest extends TestCase
{
    public function test_guest_is_redirected_to_login_from_the_ba_online_manual(): void
    {
        $this->get(route('manual-book.faq.ba-online'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_the_manual(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ADM']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.ba-online'))
            ->assertForbidden();
    }

    public function test_ed1_can_view_ba_online_manual_content_from_json(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.ba-online'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('ManualBook/BaOnline')
                    ->where('manual.title', 'BA Online')
                    ->where(
                        'manual.announcement',
                        'FYI Per 19 Oct 2026, Berita Acara Online sudah Live dengan scope Pembatalan Struk.',
                    )
                    ->where('manual.scope', 'Pembatalan Struk')
                    ->where(
                        'manual.access.0.url',
                        'http://itcc.indomaret.lan/berita-acara-itcc/login',
                    )
                    ->etc()
            );
    }

    public function test_guest_is_redirected_to_login_from_the_manual_book_catalog(): void
    {
        $this->get(route('manual-book.faq.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_manual_documents(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ADM']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.view', ['slug' => 'panduan-login-2fa']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('manual-book.faq.download', ['slug' => 'panduan-login-2fa']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('manual-book.faq.file.view', [
                'slug' => 'surveyor-prod-apps',
                'file' => 'panduan-calon-member',
            ]))
            ->assertForbidden();
    }

    public function test_ed1_can_open_and_download_a_manual_book_pdf(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.index'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('ManualBook/FaqIndex')
                    ->has('manuals', 10)
                    ->where('manuals.0.title', 'Panduan Login 2FA IRK dan ESS Online')
                    ->has('manuals.0.files', 1)
                    ->where('manuals.0.files.0.title', 'panduan-login-2fa-irk-ess.pdf')
                    ->etc()
            );

        $this->get(route('manual-book.faq.view', ['slug' => 'panduan-login-2fa']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=panduan-login-2fa-irk-ess.pdf');

        $this->get(route('manual-book.faq.download', ['slug' => 'panduan-login-2fa']))
            ->assertDownload('panduan-login-2fa-irk-ess.pdf');
    }

    public function test_manual_book_folders_are_grouped_and_each_file_has_open_and_download_links(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.index'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('manuals', 10)
                    ->where('manuals.7.title', 'Surveyor Prod Apps')
                    ->has('manuals.7.files', 6)
                    ->where('manuals.7.files.0.title', 'FORMAT AKUN CMS SURVEYOR.txt')
                    ->where('manuals.7.files.0.canPreview', true)
                    ->where('manuals.7.files.0.downloadUrl', route('manual-book.faq.file.download', [
                        'slug' => 'surveyor-prod-apps',
                        'file' => 'format-akun-cms-surveyor',
                    ]))
                    ->where('manuals.7.files.1.canPreview', false)
                    ->where('manuals.8.title', 'Retur Kebutuhan SPI TO IGR')
                    ->has('manuals.8.files', 3)
                    ->where('manuals.9.title', 'PB MDIH KE ICC')
                    ->has('manuals.9.files', 3)
                    ->etc()
            );

        $response = $this->get(route('manual-book.faq.file.view', [
            'slug' => 'pb-mdih-ke-icc',
            'file' => 'manual-book-member-mdih',
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'inline',
            $response->headers->get('content-disposition'),
        );
        $this->assertStringContainsString(
            'Manual Book Member MDIH.pdf',
            $response->headers->get('content-disposition'),
        );

        $this->get(route('manual-book.faq.file.download', [
            'slug' => 'surveyor-prod-apps',
            'file' => 'format-akun-cms-surveyor',
        ]))
            ->assertDownload('FORMAT AKUN CMS SURVEYOR.txt');
    }

    public function test_unknown_manual_book_slug_returns_not_found(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.view', ['slug' => 'unknown']))
            ->assertNotFound();
    }

    public function test_unknown_manual_book_file_returns_not_found(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.faq.file.view', [
                'slug' => 'surveyor-prod-apps',
                'file' => 'not-a-real-file',
            ]))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_from_the_ho_links_page(): void
    {
        $this->get(route('manual-book.links.ho'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_the_ho_links_page(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ADM']);

        $this->actingAs($user)
            ->get(route('manual-book.links.ho'))
            ->assertForbidden();
    }

    public function test_ed1_can_view_the_ho_links_page(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.links.ho'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('ManualBook/HoLinks')
            );
    }

    public function test_guest_is_redirected_to_login_from_the_edp_query_page(): void
    {
        $this->get(route('manual-book.edp.query'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_other_than_ed1_is_forbidden_from_the_edp_query_page(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ADM']);

        $this->actingAs($user)
            ->get(route('manual-book.edp.query'))
            ->assertForbidden();
    }

    public function test_ed1_can_view_the_edp_query_page(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'ED1']);

        $this->actingAs($user)
            ->get(route('manual-book.edp.query'))
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('ManualBook/EdpQuery')
            );
    }
}
