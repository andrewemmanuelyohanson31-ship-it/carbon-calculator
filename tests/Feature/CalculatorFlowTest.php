<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculatorFlowTest extends TestCase
{
    use RefreshDatabase;

    private function submit(array $extra = [])
    {
        return $this->post('/calculator', $extra + [
            'categories' => ['household', 'transport'],
            'household_size' => 2,
            'country' => 'id',
            'electricity_kwh' => 200,
            'car_km_week' => 100,
            'car_km_per_litre' => 10,
            'car_fuel' => 'petrol',
        ]);
    }

    public function test_full_flow_saves_and_shows_results_recommendations_and_history(): void
    {
        $this->get('/')->assertOk()->assertSee('Start calculating');
        $this->get('/about')->assertOk()->assertSee('Background')->assertSee('Very high');
        $this->get('/calculator')->assertOk();
        $this->get('/calculator/form?categories[]=transport')->assertOk()
            ->assertSee('Distance by car')->assertSee('name="_token"', false)
            ->assertSee('United Kingdom')->assertSee('United States');

        $response = $this->submit();
        $calc = Calculation::sole();
        $response->assertRedirect("/results/{$calc->id}");
        $visitor = $response->getCookie('visitor_id')->getValue();

        $this->withCookie('visitor_id', $visitor)->get("/results/{$calc->id}")
            ->assertOk()->assertSee('Household energy')->assertSee('Transport')
            ->assertSee('Is this fine or bad?')->assertSee('gauge-marker', false)
            ->assertSee('of the Indonesia average (2.6 t)')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->withCookie('visitor_id', $visitor)->get("/results/{$calc->id}/recommendations")
            ->assertOk()->assertSee('Keep your car maintained');
        $this->withCookie('visitor_id', $visitor)->get('/history')
            ->assertOk()->assertSee(number_format($calc->total_kg / 1000, 2));
    }

    public function test_other_visitors_cannot_see_a_result(): void
    {
        $this->submit();
        $calc = Calculation::sole();

        $this->get("/results/{$calc->id}")->assertNotFound();
        $this->withCookie('visitor_id', '00000000-0000-4000-8000-000000000000')
            ->get("/results/{$calc->id}/recommendations")->assertNotFound();
        $this->get('/history')->assertOk()->assertSee('No calculations yet');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->submit(['electricity_kwh' => -5])->assertSessionHasErrors('electricity_kwh');
        $this->submit(['categories' => ['hacking']])->assertSessionHasErrors('categories.0');
        $this->submit(['country' => 'mars'])->assertSessionHasErrors('country');
        $this->get('/calculator/form')->assertSessionHasErrors('categories');
        $this->assertSame(0, Calculation::count());
    }

    public function test_login_is_optional_and_claims_anonymous_results(): void
    {
        $visitor = $this->submit()->getCookie('visitor_id')->getValue();
        $calc = Calculation::sole();
        $this->get('/login')->assertOk()->assertSee('optional');

        $user = User::factory()->create(['password' => 'secret-pass-1']);
        $this->withCookie('visitor_id', $visitor)
            ->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])
            ->assertRedirect('/history');

        $this->assertSame($user->id, $calc->fresh()->user_id);
        $this->get("/results/{$calc->id}")->assertOk();
        $this->get('/history')->assertOk()->assertSee(number_format($calc->total_kg / 1000, 2));

        // logged in: new results belong to the account
        $this->submit();
        $this->assertSame(2, Calculation::where('user_id', $user->id)->count());

        // after logout the cookie alone no longer opens claimed results
        $this->post('/logout')->assertRedirect('/');
        $this->withCookie('visitor_id', $visitor)->get("/results/{$calc->id}")->assertNotFound();
        $this->withCookie('visitor_id', $visitor)->get('/history')->assertSee('No calculations yet');
    }

    public function test_register_and_other_users_cannot_see_results(): void
    {
        $this->post('/register', ['name' => 'Dru', 'email' => 'a@b.test', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertRedirect('/history');
        $this->post('/logout');
        $this->post('/register', ['name' => 'X', 'email' => 'x@b.test', 'password' => 'password123', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors('password');
        $this->post('/login', ['email' => 'a@b.test', 'password' => 'password123']);
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['name' => 'Dru', 'email' => 'a@b.test']);
        $this->assertNotSame('password123', User::firstWhere('email', 'a@b.test')->password); // stored hashed
        $this->submit();
        $calc = Calculation::sole();
        $this->assertSame(User::firstWhere('email', 'a@b.test')->id, $calc->user_id);
        $this->post('/logout');

        $other = User::factory()->create();
        $this->actingAs($other)->get("/results/{$calc->id}")->assertNotFound();
        $this->post('/logout');
        $this->post('/login', ['email' => 'a@b.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
