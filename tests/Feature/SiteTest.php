<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Province;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\Blog;
use Illuminate\Support\Str;
use Tests\TestCase;

class SiteTest extends TestCase
{
    public function test_home_page_shows_only_published_recommendations(): void
    {
        $this->get('/')->assertOk()->assertSee('ilk tavsiyeyi sen ver'); // henüz hiç tavsiye yokken de açılır

        $user = User::factory()->create(['name' => 'Ayşe Gizlisoy', 'username' => 'ayse_gezer']);
        $this->recommend($user, '34', 'Vapurla geçin.');
        $this->recommend($user, 'DE-BY', 'Göllere gidin.');
        $this->recommend($user, '34', 'Bekleyen metin.', Recommendation::PENDING);

        $this->get('/')->assertOk()
            ->assertSee('Vapurla geçin.')->assertSee('Göllere gidin.')->assertSee('Almanya')->assertSee('81 il · 1 gezgin tavsiyesi')
            ->assertDontSee('Bekleyen metin.')->assertDontSee('Gizlisoy');
    }

    public function test_country_buttons_follow_visits_and_recommendations(): void
    {
        $buttons = fn () => preg_match_all('/class="tag-btn" @click="openPlace\(\'([A-Z]{2})\'\)"/', $this->get('/')->assertOk()->getContent(), $found) ? $found[1] : [];
        $this->assertSame(['TR', 'IT', 'FR', 'DE'], $buttons());

        [$one, $two] = User::factory()->count(2)->create();
        $this->recommend($one, 'JP', 'Trenle gezin.');
        $this->recommend($one, 'DE-BY', 'Göllere gidin.');
        $this->recommend($one, 'ES', 'Bekleyen metin.', Recommendation::PENDING);
        foreach ([$one, $two] as $user) {
            $user->userProvinces()->make()->province()->associate(Province::firstWhere('plate_code', 'JP'))->forceFill(['is_visited' => true])->save();
        }

        $this->assertSame(['JP', 'DE', 'TR', 'IT'], $buttons());
    }

    public function test_turkey_pages_list_provinces_and_their_published_recommendations(): void
    {
        $user = User::factory()->create(['name' => 'Ayşe Gizlisoy', 'username' => 'ayse_gezer']);
        $this->recommend($user, '43', 'Çiniye <b>bakın</b>.');
        $this->recommend($user, '43', 'Bekleyen metin.', Recommendation::PENDING);

        $html = $this->get('/turkiye')->assertOk()->assertSee('1 tavsiye')->getContent();
        $this->assertSame(81, substr_count($html, 'href="/turkiye/'));

        $this->get('/turkiye/kutahya')->assertOk()
            ->assertSee('Kütahya')->assertSee('Çiniye <b>bakın</b>.')->assertSee('/?il=43')->assertSee('/@ayse_gezer')
            ->assertDontSee('Bekleyen metin.')->assertDontSee('Gizlisoy');
        $this->get('/turkiye/konya')->assertOk()->assertSee('henüz tavsiye yazılmadı');
        $this->get('/turkiye/almanya')->assertNotFound();

        $this->actingAs($user)->get('/turkiye/kutahya')->assertOk()->assertDontSee('Bekleyen metin.');
    }

    public function test_menu_pages_open_and_mark_themselves(): void
    {
        foreach (['/' => 'Ana Sayfa', '/hakkimizda' => 'Hakkımızda', '/blog' => 'Blog', '/iletisim' => 'İletişim'] as $url => $label) {
            $nav = Str::betweenFirst($this->get($url)->assertOk()->getContent(), '<nav class="site-nav"', '</nav>');
            $this->assertMatchesRegularExpression('/aria-current="page"\s*>'.$label.'</', $nav);
            $this->assertSame(4, substr_count($nav, '<a '));
            $this->assertSame(1, substr_count($nav, 'aria-current'));
        }
    }

    public function test_every_blog_post_opens(): void
    {
        $list = $this->get('/blog')->assertOk();
        $posts = app(Blog::class)->posts();
        $this->assertNotEmpty($posts);
        foreach ($posts as $post) {
            $list->assertSee($post['title'])->assertSee('/blog/'.$post['slug']);
            $this->get('/blog/'.$post['slug'])->assertOk()->assertSee($post['title'])->assertSee('<h2>', false);
        }
        $this->get('/blog/olmayan-yazi')->assertNotFound();
    }

    public function test_contact_messages_reach_only_the_admin(): void
    {
        $this->from('/iletisim')->post('/iletisim', ['name' => 'Ece', 'email' => 'yanlis', 'message' => 'kısa'])
            ->assertRedirect('/iletisim')->assertSessionHasErrors(['email', 'message']);
        $data = ['name' => 'Ece', 'email' => 'ece@example.com', 'message' => 'Merhaba, <b>bir</b> önerim var.'];
        $this->post('/iletisim', $data + ['website' => 'spam'])->assertRedirect('/iletisim');
        $this->assertDatabaseCount('contact_messages', 0);
        $this->followingRedirects()->post('/iletisim', $data)->assertOk()->assertSee('Mesajın bize ulaştı');
        $id = ContactMessage::sole()->id;

        $this->get('/yonetim/mesajlar')->assertDontSee('önerim var');
        $this->actingAs(User::factory()->create())->get('/yonetim/mesajlar')->assertForbidden();
        $this->delete("/yonetim/mesajlar/{$id}")->assertForbidden();
        $this->get('/')->assertDontSee('Gelen mesajlar');

        $this->actingAs(tap(User::factory()->create())->forceFill(['is_admin' => true]));
        $this->get('/')->assertSee('Gelen mesajlar')->assertSee('"unreadMessages":1', false);
        $this->get('/yonetim/mesajlar')->assertOk()->assertSee('Merhaba, <b>bir</b> önerim var.')->assertSee('Yeni');
        $this->get('/')->assertSee('"unreadMessages":0', false);
        $this->delete("/yonetim/mesajlar/{$id}")->assertRedirect('/yonetim/mesajlar');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    private function recommend(User $user, string $plate, string $body, string $status = Recommendation::APPROVED): void
    {
        $item = $user->recommendations()->make(['body' => $body]);
        $item->province()->associate(Province::firstWhere('plate_code', $plate))->forceFill(['status' => $status])->save();
    }
}
