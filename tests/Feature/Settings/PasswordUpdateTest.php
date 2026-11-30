<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Covers the password settings screen. Passwords live in the external RSBE
 * system, so the controller forwards the change to RSBE (`PATCH users`) and
 * surfaces RSBE's validation messages on the matching form field.
 */
class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://rsbe.test/api/v0';

    private const NEW_PASSWORD = 'a sufficiently long new password';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rs.v1.endpoint' => self::ENDPOINT.'/',
            'services.rs.v1.password_min_length' => 15,
        ]);
    }

    private function actingAsAuthenticatedUser(): self
    {
        $this->actingAs(User::factory()->create())
            ->withSession([
                'external_auth_cookie' => 'test-cookie',
                'external_auth_expires' => now()->addHour()->timestamp,
            ]);

        return $this;
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function submitPasswordUpdate(array $overrides = []): TestResponse
    {
        return $this->actingAsAuthenticatedUser()
            ->from('/settings/password')
            ->patch('/settings/password', array_merge([
                'current_password' => 'my current password',
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ], $overrides));
    }

    private function fakeRsbeRejection(string ...$errors): void
    {
        Http::fake([
            self::ENDPOINT.'/users' => Http::response(['message' => 'validation failed', 'error' => $errors], 400),
        ]);
    }

    public function test_password_page_is_displayed_with_the_minimum_length(): void
    {
        $this->actingAsAuthenticatedUser()
            ->get('/settings/password')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/password')
                ->where('passwordMinLength', 15));
    }

    public function test_password_can_be_updated(): void
    {
        Http::fake([
            self::ENDPOINT.'/users' => Http::response(['message' => 'user updated successfully'], 200),
        ]);

        $this->submitPasswordUpdate()
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/password')
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
            && $request->url() === self::ENDPOINT.'/users'
            && $request->data() === [
                'current_password' => 'my current password',
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ]);
    }

    public function test_an_external_api_error_is_surfaced_on_the_current_password_field(): void
    {
        $this->fakeRsbeRejection('current password validation error: passwords do not match');

        $this->submitPasswordUpdate(['current_password' => 'wrong-password'])
            ->assertSessionHasErrors([
                'current_password' => 'The provided password does not match your current password.',
            ])
            ->assertSessionDoesntHaveErrors('password')
            ->assertRedirect('/settings/password');
    }

    public function test_an_upstream_length_rule_is_surfaced_on_the_new_password_field(): void
    {
        $this->fakeRsbeRejection('password must be at least 40 characters long');

        $this->submitPasswordUpdate()
            ->assertSessionHasErrors(['password' => 'Password must be at least 40 characters long.'])
            ->assertSessionDoesntHaveErrors('current_password');
    }

    public function test_an_unrecognized_upstream_error_is_surfaced_as_a_form_error(): void
    {
        $this->fakeRsbeRejection('username is required');

        $this->submitPasswordUpdate()
            ->assertSessionHasErrors(['password_update' => 'Username is required.'])
            ->assertSessionDoesntHaveErrors('current_password');
    }

    public function test_an_unreachable_external_api_is_not_reported_as_a_wrong_password(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->submitPasswordUpdate()
            ->assertSessionHasErrors('password_update')
            ->assertSessionDoesntHaveErrors('current_password');
    }

    public function test_new_password_must_meet_the_minimum_length_before_calling_the_api(): void
    {
        Http::fake();

        $this->submitPasswordUpdate(['password' => 'short-pass', 'password_confirmation' => 'short-pass'])
            ->assertSessionHasErrors('password')
            ->assertRedirect('/settings/password');

        Http::assertNothingSent();
    }

    public function test_new_password_must_be_confirmed(): void
    {
        Http::fake();

        $this->submitPasswordUpdate(['password_confirmation' => 'does-not-match-the-new-password'])
            ->assertSessionHasErrors('password')
            ->assertRedirect('/settings/password');

        Http::assertNothingSent();
    }

    public function test_all_password_fields_are_required(): void
    {
        $response = $this->actingAsAuthenticatedUser()
            ->from('/settings/password')
            ->patch('/settings/password', []);

        $response->assertSessionHasErrors(['current_password', 'password', 'password_confirmation']);
    }
}
