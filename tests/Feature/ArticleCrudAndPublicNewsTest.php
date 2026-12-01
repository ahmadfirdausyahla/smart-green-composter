<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleCrudAndPublicNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_admin_can_crud_stories_and_non_master_is_forbidden(): void
    {
        $masterAdmin = User::create([
            'name' => 'Master Admin',
            'email' => 'master.article@test.local',
            'password' => bcrypt('password'),
            'role' => UserRole::MASTER_ADMIN,
            'status' => 'active',
        ]);

        $adminKota = User::create([
            'name' => 'Admin Kota',
            'email' => 'kota.article@test.local',
            'password' => bcrypt('password'),
            'role' => UserRole::ADMIN_KOTA,
            'status' => 'active',
        ]);

        // Non-master admin forbidden
        $this->actingAs($adminKota)
            ->get(route('admin.articles.index'))
            ->assertForbidden();

        // Master admin can access CRUD page & create story
        $this->actingAs($masterAdmin)
            ->get(route('admin.articles.index'))
            ->assertOk();

        $this->actingAs($masterAdmin)
            ->post(route('admin.articles.store'), [
                'title' => 'Panen Kompos Pertama RT 03 Babakan',
                'category' => 'Cerita Komunitas',
                'location_label' => 'Kota Bogor',
                'excerpt' => 'Warga RT 03 sukses memanen kompos dari limbah dapur.',
                'content' => 'Cerita lengkap tentang keberhasilan pengolahan sampah organik warga RT 03 Babakan selama satu bulan penuh.',
                'is_published' => '1',
            ])
            ->assertRedirect();

        $article = Article::where('title', 'Panen Kompos Pertama RT 03 Babakan')->first();
        $this->assertNotNull($article);
        $this->assertTrue($article->is_published);

        // Public home, news, and detail pages show the published story
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Panen Kompos Pertama RT 03 Babakan');

        $this->get(route('public.news'))
            ->assertOk()
            ->assertSee('Panen Kompos Pertama RT 03 Babakan');

        $this->get(route('public.news.show', $article->slug))
            ->assertOk()
            ->assertSee('Cerita lengkap tentang keberhasilan pengolahan sampah organik');

        // Master admin can update to draft
        $this->actingAs($masterAdmin)
            ->put(route('admin.articles.update', $article->id), [
                'title' => 'Panen Kompos RT 03 (Revisi)',
                'category' => 'Cerita Komunitas',
                'location_label' => 'Kota Bogor',
                'excerpt' => 'Ringkasan revisi.',
                'content' => 'Isi cerita yang sudah diperbarui untuk verifikasi revisi.',
            ])
            ->assertRedirect();

        $article->refresh();
        $this->assertFalse($article->is_published);
        $this->get(route('public.news.show', $article->slug))->assertOk(); // Master admin preview
        auth()->logout();
        $this->get(route('public.news.show', $article->slug))->assertNotFound(); // Guest blocked

        // Master admin can delete
        $this->actingAs($masterAdmin)
            ->delete(route('admin.articles.destroy', $article->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    }
}
