<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\NahauHero;
use App\Models\NahauReview;
use App\Models\Role;
use App\Models\User;
use App\Nahau\Engage;
use App\Nahau\Stories;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EngageTest extends TestCase
{
    use DatabaseTransactions;

    private function story()
    {
        $s = Stories::query()->first();
        $this->assertNotNull($s);

        return $s;
    }

    private function reader(string $n = 'Rita'): Maanuser
    {
        $u = (new Maanuser)->forceFill(['first_name' => $n, 'last_name' => 'Mushi', 'email' => $n.uniqid().'@t.test', 'password' => bcrypt('Secret12345')]);
        $u->save();

        return $u;
    }

    private function admin(): User
    {
        $u = (new User)->forceFill(['first_name' => 'Eng', 'last_name' => 'T', 'email' => 'eng-'.uniqid().'@t.test', 'user_name' => 'eng'.uniqid(), 'password' => 'Secret12345', 'user_type' => '2', 'is_active' => 1]);
        $u->save();
        $u->roles()->attach(Role::where('slug', 'admin')->firstOrFail()->id);

        return $u;
    }

    public function test_reading_numbers_are_real(): void
    {
        $id = $this->story()->id;
        $this->assertSame(0, Engage::stats($id)['read']);
        // one finished, one reading right now, one who stopped halfway and left
        DB::table('nahau_reading')->insert([
            ['news_id' => $id, 'visitor' => 'a', 'progress' => 100, 'started_at' => now(), 'last_seen_at' => now()],
            ['news_id' => $id, 'visitor' => 'b', 'progress' => 40, 'started_at' => now(), 'last_seen_at' => now()],
            ['news_id' => $id, 'visitor' => 'c', 'progress' => 35, 'started_at' => now()->subHour(), 'last_seen_at' => now()->subMinutes(30)],
        ]);
        $s = Engage::stats($id);
        $this->assertSame([1, 1, 1], [$s['read'], $s['now'], $s['stopped']]);
        // a visitor's beat is recorded once and only moves forward
        $this->withHeader('User-Agent', 'Mozilla/5.0')->postJson(route('engage.beat', $id), ['p' => 20])->assertOk()->assertJsonStructure(['now', 'read', 'stopped', 'avg', 'count']);
        $this->withHeader('User-Agent', 'Mozilla/5.0')->postJson(route('engage.beat', $id), ['p' => 10])->assertOk();
        $this->assertSame(1, DB::table('nahau_reading')->where('news_id', $id)->whereNotIn('visitor', ['a', 'b', 'c'])->count());
        $this->assertSame(20, (int) DB::table('nahau_reading')->where('news_id', $id)->whereNotIn('visitor', ['a', 'b', 'c'])->value('progress'));
    }

    public function test_only_signed_in_readers_rate_and_admin_can_hide_and_delete(): void
    {
        $st = $this->story();
        $this->post(route('engage.review', $st->id), ['stars' => 5])->assertRedirect();   // guests go to login
        $this->assertSame(0, NahauReview::count());

        $r1 = $this->reader('Rita');
        $r2 = $this->reader('Juma');
        $this->actingAs($r1, 'maanuser')->post(route('engage.review', $st->id), ['stars' => 5, 'body' => 'Loved it'])->assertRedirect();
        $this->post(route('engage.review', $st->id), ['stars' => 4, 'body' => 'Still good'])->assertRedirect();   // same reader updates, never duplicates
        $this->actingAs($r2, 'maanuser')->post(route('engage.review', $st->id), ['stars' => 2, 'body' => 'Not for me'])->assertRedirect();
        $this->post(route('engage.review', $st->id), ['stars' => 9])->assertSessionHasErrors('stars');
        $this->assertSame(2, NahauReview::count());
        $this->assertSame(3.0, Engage::stats($st->id)['avg']);
        $this->get(Stories::url($st))->assertOk()->assertSee('Still good')->assertSee('Not for me');

        auth('maanuser')->logout();
        $this->actingAs($this->admin());
        $bad = NahauReview::where('body', 'Not for me')->first();
        $this->get('/admin/nahau/reviews')->assertOk()->assertSee('Not for me');
        $this->patchJson('/admin/nahau/reviews/'.$bad->id.'/toggle/visible', ['value' => 0])->assertOk();
        $this->assertTrue((bool) $bad->fresh()->hidden);
        $this->assertSame(4.0, Engage::stats($st->id)['avg']);
        $this->get(Stories::url($st))->assertOk()->assertDontSee('Not for me');
        $this->patchJson('/admin/nahau/reviews/'.$bad->id.'/toggle/visible', ['value' => 1])->assertOk();
        $this->assertFalse((bool) $bad->fresh()->hidden);
        $this->deleteJson('/admin/nahau/reviews/'.$bad->id)->assertOk();
        $this->assertSame(1, NahauReview::count());
    }

    public function test_hero_page_has_ratings_and_help_desk_and_menu_marker_exist(): void
    {
        $h = NahauHero::where('active', 1)->whereNotNull('news_id')->first();
        $this->assertNotNull($h);
        $st = Stories::query()->where('news.id', $h->news_id)->first();
        $this->get(Stories::url($st))->assertOk()->assertSee('nx-eng', false)->assertSee('have read');
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString("querySelector('.nx-ai-tip')", $home);
        $this->assertStringNotContainsString('.nx-ai-pill', $home);
    }

    public function test_duties_popup_follows_role_and_language(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/panel/duties', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Msimamizi mkuu')->assertSee('Majukumu');
        $this->get('/admin/lang/en');
        $this->withCookie('nh_lang', 'en')->get('/admin/panel/duties', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('NahauAfrica Administrator');
    }

    public function test_reviews_screen_is_english_in_english_mode(): void
    {
        $this->actingAs($this->admin());
        $html = $this->withCookie('nh_lang', 'en')->get('/admin/nahau/reviews')->assertOk()->getContent();
        $this->assertStringContainsString('Reader reviews', $html);
        foreach (['Maoni ya wasomaji', 'Majukumu', 'Usalama na nenosiri'] as $sw) {
            $this->assertStringNotContainsString($sw, $html);
        }
    }
}
