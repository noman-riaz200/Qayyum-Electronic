<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_by_name(): void
    {
        $customer = Customer::factory()->create(['name' => 'محمد اسلم']);

        $this->getJson(route('search.suggest', ['q' => 'اسلم']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id, 'name' => 'محمد اسلم']);
    }

    public function test_search_by_cnic_with_and_without_dashes(): void
    {
        $customer = Customer::factory()->create(['cnic' => '3630212345671']);

        $this->getJson(route('search.suggest', ['q' => '3630212345671']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);

        $this->getJson(route('search.suggest', ['q' => '36302-1234567-1']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);
    }

    public function test_search_by_phone(): void
    {
        $customer = Customer::factory()->create(['phone' => '03001234501']);

        $this->getJson(route('search.suggest', ['q' => '0300-1234501']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);
    }

    public function test_search_by_khata_number(): void
    {
        $customer = Customer::factory()->create(['khata_number' => '463']);

        $this->getJson(route('search.suggest', ['q' => '463']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id, 'khata_number' => '463']);
    }

    public function test_search_by_guarantor_shows_the_customer(): void
    {
        $customer = Customer::factory()->create(['name' => 'علی رضا']);
        $guarantor = Guarantor::factory()->create([
            'customer_id' => $customer->id,
            'name' => 'طارق محمود',
            'phone' => '03111234501',
        ]);
        $customer->guarantors()->syncWithoutDetaching([$guarantor->id]);

        $this->getJson(route('search.suggest', ['q' => 'طارق']))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $customer->id,
                'via_guarantor' => true,
                'guarantor_name' => 'طارق محمود',
            ]);
    }

    public function test_urdu_name_matches_a_different_spelling_form(): void
    {
        $customer = Customer::factory()->create(['name' => 'علی رضا']);

        // Arabic yeh and kaf forms should still match the Urdu spelling.
        $this->getJson(route('search.suggest', ['q' => 'علي']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);
    }

    public function test_enter_opens_the_full_results_page(): void
    {
        Customer::factory()->create(['name' => 'فاطمہ بی بی', 'khata_number' => '465']);

        $this->get(route('search.index', ['q' => 'فاطمہ']))
            ->assertOk()
            ->assertSee('فاطمہ بی بی')
            ->assertSee('465');
    }
}
