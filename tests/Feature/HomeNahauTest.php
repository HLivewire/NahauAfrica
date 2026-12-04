<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeNahauTest extends TestCase
{
    public function test_home_renders_new_design_sections(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['African stories. Told in our voices.', 'Explore our sections', 'Latest stories', 'A good story is worth making time for.'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }

    public function test_classic_homes_redirect_to_new_site(): void
    {
        $this->get('/home-one')->assertRedirect('/');
        $this->get('/home-two')->assertRedirect('/');
        $this->get('/about-us')->assertRedirect();
    }

    public function test_subscribe_rejects_invalid_email(): void
    {
        $this->getJson('/subscribe/ajax?email=nope')->assertStatus(422);
    }

    public function test_latest_stories_bento_showcase_and_pagination_api(): void
    {
        $homeHtml = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('nx-bento-grid', $homeHtml);
        $this->assertStringNotContainsString('nx-bento-item--jobs-careers', $homeHtml);

        $res = $this->getJson('/api/latest-stories?offset=0&limit=20')->assertOk();
        $res->assertJsonStructure(['ok', 'html', 'count', 'next_offset', 'total', 'has_more']);
        $res->assertJson(['ok' => true]);
        $this->assertLessThanOrEqual(20, $res->json('count'));
        $this->assertStringNotContainsString('nx-bento-item--jobs-careers', (string) $res->json('html'));
    }
}
