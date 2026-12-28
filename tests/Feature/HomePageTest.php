<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $authenticateShopkeeper = false;

    public function test_guest_sees_the_home_page_with_a_login_link(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('href="'.route('login').'"', false);
        $response->assertDontSee('href="'.route('dashboard').'"', false);
    }

    public function test_logged_in_shopkeeper_sees_the_home_page_with_a_dashboard_link(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/');

        $response->assertOk();
        $response->assertSee('href="'.route('dashboard').'"', false);
        $response->assertDontSee('href="'.route('login').'"', false);
    }

    public function test_guest_opening_the_dashboard_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_logout_redirects_to_the_home_page(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_home_page_shows_the_shop_details_from_settings(): void
    {
        Setting::setValue('shop_name', 'Test Shop Name');
        Setting::setValue('shop_address', 'Shop 5, Test Bazaar, Multan');
        Setting::setValue('shop_phones', '0301-2345678, 061-4512345');
        Setting::setValue('shop_logo', 'logos/test.png');

        $response = $this->get('/');

        $response->assertSee('Test Shop Name');
        $response->assertSee('Shop 5, Test Bazaar, Multan');
        $response->assertSee('class="contact-address"', false);
        $response->assertSee('href="tel:+923012345678"', false);
        $response->assertSee('href="tel:+92614512345"', false);
        $response->assertDontSee('wa.me', false);
        $response->assertSee('https://www.google.com/maps/search/', false);
        $response->assertSee('storage/logos/test.png', false);
    }

    public function test_every_phone_number_has_its_own_link_in_the_contact_section_and_footer(): void
    {
        Setting::setValue('shop_phones', '03012345671, 03012345672, 03012345673');

        $content = (string) $this->get('/')->getContent();
        [$page, $footer] = explode('<footer', $content);
        $contact = explode('id="contact"', $page)[1];

        foreach (['3012345671', '3012345672', '3012345673'] as $number) {
            $this->assertStringContainsString('href="tel:+92'.$number.'"', $contact);
            $this->assertStringContainsString('>0'.$number.'<', $contact);
            $this->assertStringContainsString('href="tel:+92'.$number.'"', $footer);
            $this->assertStringContainsString('>0'.$number.'<', $footer);
        }
    }

    public function test_whatsapp_button_opens_the_saved_number_with_the_welcome_message(): void
    {
        Setting::setValue('shop_name', 'Al Qayyum Electronics');
        Setting::setValue('shop_phones', '03012345671');
        Setting::setValue('shop_whatsapp', '03030394000');
        $message = 'السلام علیکم! میں Al Qayyum Electronics سے الیکٹرونکس اور اقساط کی سہولت کے بارے میں معلومات حاصل کرنا چاہتا ہوں۔';

        $response = $this->get('/');

        $response->assertSee('class="whatsapp-float" href="https://wa.me/923030394000?text='.rawurlencode($message).'"', false);
        $response->assertSee('Chat with us on WhatsApp');
        $response->assertDontSee('wa.me/923012345671', false);
    }

    #[TestWith([''])]
    #[TestWith(['12345'])]
    #[TestWith(['061-4512345'])]
    public function test_whatsapp_button_is_hidden_without_a_valid_number(string $number): void
    {
        Setting::setValue('shop_whatsapp', $number);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('whatsapp-float', false);
        $response->assertDontSee('wa.me', false);
    }

    public function test_sample_phone_and_city_only_address_give_no_contact_links(): void
    {
        Setting::setValue('shop_address', 'Multan, Pakistan');
        Setting::setValue('shop_phones', '0300-0000000');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('0300-0000000');
        $response->assertDontSee('tel:', false);
        $response->assertDontSee('wa.me', false);
        $response->assertDontSee('google.com/maps', false);
    }

    public function test_home_page_opens_when_no_settings_are_saved(): void
    {
        Setting::query()->delete();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Al Qayyum Electronics');
        $response->assertDontSee('tel:', false);
    }

    public function test_home_page_does_not_expose_private_data(): void
    {
        Setting::setValue('agreement_terms', 'PRIVATE-TERMS');
        Setting::setValue('whatsapp_message', 'PRIVATE-MESSAGE');
        $customer = Customer::factory()->create(['name' => 'PRIVATE-CUSTOMER']);

        $response = $this->get('/');

        $response->assertViewMissing('settings');
        $response->assertDontSee('PRIVATE-');
        $response->assertDontSee($customer->phone);
        $response->assertDontSee($customer->cnic);
    }
}
