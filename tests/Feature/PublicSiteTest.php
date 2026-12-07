<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\GalleryAlbum;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_and_shows_the_organization_name_from_settings(): void
    {
        Setting::updateOrCreate(
            ['key' => 'site_name'],
            ['value' => 'Himpunan Uji Coba', 'group' => 'umum', 'type' => 'text', 'label' => 'Nama organisasi', 'is_public' => true]
        );

        $this->get('/')->assertOk()->assertSee('Himpunan Uji Coba', false);
    }

    public function test_only_published_and_dated_articles_are_public(): void
    {
        Article::create([
            'title' => 'Berita Terbit', 'slug' => 'berita-terbit', 'type' => 'berita',
            'status' => 'published', 'published_at' => now()->subDay(), 'content' => 'Isi berita terbit.',
        ]);
        Article::create([
            'title' => 'Berita Draf', 'slug' => 'berita-draf', 'type' => 'berita',
            'status' => 'draft', 'published_at' => null, 'content' => 'Isi draf.',
        ]);
        Article::create([
            'title' => 'Berita Dijadwalkan', 'slug' => 'berita-dijadwalkan', 'type' => 'berita',
            'status' => 'published', 'published_at' => now()->addWeek(), 'content' => 'Rencana tayang.',
        ]);

        $this->get('/berita')->assertOk()->assertSee('Berita Terbit')->assertDontSee('Berita Draf')->assertDontSee('Berita Dijadwalkan');
        $this->get('/berita/berita-terbit')->assertOk();
        $this->get('/berita/berita-draf')->assertNotFound();
        $this->get('/berita/berita-dijadwalkan')->assertNotFound();

        $this->assertSame(1, Article::query()->published()->count());
    }

    public function test_gallery_category_filter_only_returns_matching_published_albums(): void
    {
        GalleryAlbum::create(['title' => 'Dokumentasi Pelatihan', 'slug' => 'dokumentasi-pelatihan', 'category' => 'kegiatan', 'is_published' => true]);
        GalleryAlbum::create(['title' => 'Piala Kompetisi', 'slug' => 'piala-kompetisi', 'category' => 'prestasi', 'is_published' => true]);
        GalleryAlbum::create(['title' => 'Rahasia Panitia', 'slug' => 'rahasia-panitia', 'category' => 'kegiatan', 'is_published' => false]);

        $this->get('/galeri?kategori=prestasi')
            ->assertOk()
            ->assertSee('Piala Kompetisi')
            ->assertDontSee('Dokumentasi Pelatihan')
            ->assertDontSee('Rahasia Panitia');
    }

    public function test_article_search_matches_title_and_body_only_in_published_rows(): void
    {
        Article::create(['title' => 'Workshop AI', 'slug' => 'workshop-ai', 'type' => 'berita', 'status' => 'published',
            'published_at' => now()->subDay(), 'content' => 'Membahas machine learning.']);
        Article::create(['title' => 'Rapat Tertutup', 'slug' => 'rapat-tertutup', 'type' => 'berita', 'status' => 'draft',
            'published_at' => now()->subDay(), 'content' => 'Workshop internal panitia.']);

        $this->get('/berita?q=workshop')->assertOk()->assertSee('Workshop AI')->assertDontSee('Rapat Tertutup');
        $this->get('/berita?q=kataabstraktidakada')->assertOk()->assertSee('Belum ada berita', false);
    }

    public function test_contact_form_stores_a_message_and_rejects_the_honeypot(): void
    {
        $payload = [
            'name' => 'Calon Anggota', 'email' => 'calon@example.test',
            'subject' => 'Tanya kepengurusan', 'message' => 'Saya ingin bertanya soal divisi media.',
        ];

        $this->post('/kontak', $payload + ['website' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contact_messages', ['email' => 'calon@example.test', 'status' => 'new']);

        $this->post('/kontak', $payload + ['website' => 'http://spam.test'])->assertSessionHasErrors('website');
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_contact_form_requires_substantial_message(): void
    {
        $this->post('/kontak', [
            'name' => 'A', 'email' => 'bukan-email', 'subject' => '', 'message' => 'pendek', 'website' => '',
        ])->assertSessionHasErrors(['email', 'subject', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }
}
