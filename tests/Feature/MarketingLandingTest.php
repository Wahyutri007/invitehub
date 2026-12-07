<?php

namespace Tests\Feature;

use Tests\TestCase;

class MarketingLandingTest extends TestCase
{
    private function package(): array
    {
        return ['id' => 7, 'slug' => 'basic', 'name' => 'Basic', 'price' => 125000,
            'discount_type' => 'percent', 'discount_value' => 20, 'description' => 'Fitur untuk acara keluarga.',
            'max_weddings' => 3, 'max_gallery' => 25, 'max_storage_mb' => 200,
            'allow_music' => 1, 'allow_gift' => 1, 'allow_custom_slug' => 1,
            'duration_type' => 'fixed_days', 'duration_days' => 365];
    }

    public function test_hero_opens_the_real_template_preview_and_offers_registration(): void
    {
        $html = view('public.landing.hero', ['heroTemplate' => [
            'id' => 42, 'name' => 'Desain contoh', 'preview_image' => '/assets/example.webp',
        ]])->render();
        $this->assertStringContainsString('templates/preview.php?id=42', $html);
        $this->assertStringContainsString('auth/register.php', $html);
        $this->assertStringContainsString('href="#template"', $html);
        $this->assertStringContainsString('Contoh desain', $html);
        $this->assertStringNotContainsString('Malam Apresiasi', $html);
    }

    public function test_empty_catalog_does_not_create_a_preview_link_to_an_invalid_id(): void
    {
        $html = view('public.landing.hero', ['heroTemplate' => null])->render();
        $this->assertStringNotContainsString('templates/preview.php?id=', $html);
        $this->assertStringContainsString('href="#template"', $html);
    }

    public function test_pricing_keeps_actual_discounts_duration_and_registration_destination(): void
    {
        $html = view('public.landing.pricing', ['packages' => [$this->package()], 'landingUser' => null])->render();
        $this->assertStringContainsString(e(format_rupiah(125000)), $html);
        $this->assertStringContainsString(e(format_rupiah(100000)), $html);
        $this->assertStringContainsString('auth/register.php?package=basic', $html);
        $this->assertStringContainsString('365 hari', $html);
        $this->assertStringContainsString('25 foto', $html);
    }

    public function test_signed_in_package_selection_preserves_the_billing_destination(): void
    {
        $html = view('public.landing.pricing', ['packages' => [$this->package()], 'landingUser' => ['id' => 9]])->render();
        $this->assertStringContainsString('dashboard/billing.php?package=7', $html);
        $this->assertStringNotContainsString('auth/register.php?package=', $html);
    }
}
