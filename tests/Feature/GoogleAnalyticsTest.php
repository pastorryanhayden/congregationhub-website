<?php
namespace Tests\Feature;
use App\Services\CongregationHubApi;
use Tests\TestCase;
class GoogleAnalyticsTest extends TestCase
{
    public function test_public_home_and_inner_pages_use_their_church_measurement_id(): void
    {
        $this->withoutVite();
        $api = $this->mock(CongregationHubApi::class);
        $api->shouldReceive('homepage')->once()->andReturn(['theme' => ['googleAnalyticsId' => 'G-HOME12345']]);
        $api->shouldReceive('page')->with('doctrine', [])->once()->andReturn(['_template' => 'content-page', 'pageContent' => 'Our beliefs', 'theme' => ['googleAnalyticsId' => 'G-PAGE12345']]);
        $this->get('/')->assertOk()->assertSee('gtag/js?id=G-HOME12345', false)->assertDontSee('G-PAGE12345');
        $this->get('/doctrine')->assertOk()->assertSee('gtag/js?id=G-PAGE12345', false)->assertDontSee('G-HOME12345');
    }
    public function test_missing_or_invalid_measurement_id_does_not_load_tracking(): void
    {
        $this->withoutVite();
        $api = $this->mock(CongregationHubApi::class);
        $api->shouldReceive('homepage')->andReturn(['theme' => ['googleAnalyticsId' => 'G-123<script>']]);
        $api->shouldReceive('page')->with('doctrine', [])->once()->andReturn(['_template' => 'content-page', 'pageContent' => 'Our beliefs']);
        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com');
        $this->get('/doctrine')->assertOk()->assertDontSee('googletagmanager.com');
    }
}
