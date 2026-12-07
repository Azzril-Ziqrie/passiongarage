<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\AdminAuth;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Halaman /links. Berjalan di database lokal; semua perubahan di-rollback. */
final class LinkPageTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): self
    {
        return $this->withSession([
            'admin_ok' => true, 'admin_last' => time(),
            'admin_pw_ver' => app(AdminAuth::class)->pwVersion(), 'admin' => ['id' => 1, 'via' => 'password'],
        ]);
    }

    /** @param array<string, mixed> $link */
    private function form(array $link): array
    {
        return ['enabled' => '1', 'title' => 'Garage', 'bio' => '', 'background' => 'color', 'preset' => 'ink', 'color' => '#ffffff', 'links' => [$link]];
    }

    public function test_saved_links_show_on_the_public_page(): void
    {
        $this->admin()->post('/admin/dashboard-links', $this->form(['label' => 'My shop', 'url' => 'https://example.com/a', 'active' => '1']))
            ->assertSessionHas('message');

        $this->get('/links')->assertOk()->assertSee('My shop')->assertSee('https://example.com/a', false)->assertSee('color: #111', false);
    }

    public function test_script_urls_are_rejected(): void
    {
        $this->admin()->post('/admin/dashboard-links', $this->form(['label' => 'x', 'url' => 'javascript:alert(1)', 'active' => '1']))
            ->assertSessionHasErrors('links.0.url');
    }
}
