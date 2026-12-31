<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\ReleaseNotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpAndReleasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_help_or_dismiss_release(): void
    {
        $this->get(route('admin.help.index'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.help.dismiss-release'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_all_authenticated_roles_can_access_help_center_in_user_friendly_language(): void
    {
        $version = ReleaseNotes::currentVersion();

        $users = [
            User::factory()->admin()->create(),
            User::factory()->editor()->create(),
            User::factory()->correspondente()->create(),
        ];

        foreach ($users as $user) {
            $response = $this->actingAs($user)
                ->get(route('admin.help.index'))
                ->assertOk()
                ->assertSee('Guia do Correspondente')
                ->assertSee('Guia do Editor')
                ->assertSee('Guia do Administrador')
                ->assertSee('Atualizações e Novidades')
                ->assertSee('Devolvido para Ajustes')
                ->assertSee('Perfis de Acesso e Permissões')
                ->assertSee('Guia Completo por Módulo')
                ->assertSee('não é preciso saber HTML')
                ->assertSee('v'.$version);

            // Todos os perfis definidos em UserRole aparecem explicados
            foreach (['Administrador', 'Editor', 'Correspondente'] as $roleLabel) {
                $response->assertSee($roleLabel);
            }

            // Todos os 15 módulos do painel constam no manual completo
            foreach ([
                '1. Dashboard',
                '2. Postagens (Notícias, Artigos, Missões e Lições Bíblicas)',
                '3. Fila de Revisão',
                '4. Categorias e Autores',
                '5. Eventos (Agenda)',
                '6. TV AD / Vídeos',
                '7. Banners',
                '8. Congregações',
                '9. Páginas Institucionais',
                '10. Contas / PIX (Doações)',
                '11. Mensagens de Contato',
                '12. Configurações do Site',
                '13. Usuários',
                '14. Logs de Auditoria',
                '15. Meu Perfil e Alteração de Senha',
            ] as $moduleTitle) {
                $response->assertSee($moduleTitle);
            }

            // Garante ausência de jargões técnicos visíveis na tela para o usuário final
            foreach (['SemVer', 'Changelog', 'RBAC', 'Policy', 'review_notes', 'pending_review', 'WebP', 'RSS', 'slug', 'API', 'endpoint', 'CRUD', 'migration', 'payload'] as $jargon) {
                $response->assertDontSee($jargon);
            }
        }
    }

    public function test_public_portal_does_not_expose_version_badge_or_help_link(): void
    {
        $version = ReleaseNotes::currentVersion();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('v'.$version)
            ->assertDontSee('/admin/ajuda')
            ->assertDontSee('Atualizações e Novidades');
    }

    public function test_release_modal_shows_until_dismissed_and_persists_last_seen_version(): void
    {
        $version = ReleaseNotes::currentVersion();

        // 1. Usuário com last_seen_version nulo vê o modal
        $user = User::factory()->correspondente()->create([
            'last_seen_version' => null,
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Atualizações e Novidades')
            ->assertSee('O que há de novo')
            ->assertSee('v'.$version);

        // 2. Confirma leitura via JSON (como faz o fetch do Alpine.js)
        $this->actingAs($user)
            ->postJson(route('admin.help.dismiss-release'))
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'version' => $version,
            ]);

        $this->assertSame($version, $user->fresh()->last_seen_version);

        // 3. Após confirmação, o modal não reaparece
        $this->actingAs($user->fresh())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('id="release-modal-title"', false);

        // 4. Usuário com versão antiga volta a ver o modal e pode confirmar via redirect padrão
        $outdatedUser = User::factory()->editor()->create([
            'last_seen_version' => '0.9.0',
        ]);

        $this->actingAs($outdatedUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Atualizações e Novidades');

        $this->actingAs($outdatedUser)
            ->from(route('admin.dashboard'))
            ->post(route('admin.help.dismiss-release'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame($version, $outdatedUser->fresh()->last_seen_version);
    }
}
