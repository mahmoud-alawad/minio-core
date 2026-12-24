<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Minio\Models\ApiToken;
use Minio\Models\Page;
use Minio\Models\Role;
use Minio\Models\TwoFactorCredential;
use Minio\Support\Totp;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class SecurityAndApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();

        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));

        return $user;
    }

    public function test_totp_matches_the_rfc_6238_reference_vector(): void
    {
        // RFC 6238 appendix B, SHA-1 secret "12345678901234567890", T=59 -> 94287082 (last 6 digits).
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
    }

    public function test_two_factor_setup_challenge_and_recovery_code(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $secret = $this->postJson(route('admin.security.two-factor.start'))->assertOk()->json('setup.secret');

        $this->postJson(route('admin.security.two-factor.confirm'), ['code' => '000000'])->assertStatus(422);

        $recovery = $this->postJson(route('admin.security.two-factor.confirm'), ['code' => Totp::code($secret)])
            ->assertOk()
            ->assertJsonPath('two_factor.enabled', true)
            ->json('recovery_codes');

        $this->assertCount(8, $recovery);

        // A new session has to pass the challenge before anything else works.
        $this->flushSession();
        $this->getJson(route('admin.dashboard'))->assertStatus(423);

        // The code used to enable it cannot be replayed...
        $this->postJson(route('admin.security.verify'), ['code' => Totp::code($secret)])->assertStatus(422);

        // ...but a recovery code works once.
        $this->postJson(route('admin.security.verify'), ['code' => $recovery[0]])->assertOk();
        $this->getJson(route('admin.dashboard'))->assertOk();

        $this->flushSession();
        $this->postJson(route('admin.security.verify'), ['code' => $recovery[0]])->assertStatus(422);
        $this->assertSame(7, TwoFactorCredential::firstOrFail()->recovery_codes ? count(TwoFactorCredential::firstOrFail()->recovery_codes) : 0);
    }

    public function test_two_factor_can_be_disabled_only_with_the_password(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $secret = $this->postJson(route('admin.security.two-factor.start'))->json('setup.secret');
        $this->postJson(route('admin.security.two-factor.confirm'), ['code' => Totp::code($secret)])->assertOk();

        $this->deleteJson(route('admin.security.two-factor.disable'), ['password' => 'wrong'])->assertStatus(422);
        $this->deleteJson(route('admin.security.two-factor.disable'), ['password' => 'password'])
            ->assertOk()
            ->assertJsonPath('two_factor.enabled', false);
    }

    public function test_tokens_are_hashed_and_scoped_to_their_owner(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $plain = $this->postJson(route('admin.security.tokens.store'), ['name' => 'Next.js', 'abilities' => ['read']])
            ->assertCreated()
            ->json('plain_token');

        $token = ApiToken::firstOrFail();
        $this->assertNotSame($plain, $token->token_hash);
        $this->assertSame(hash('sha256', $plain), $token->token_hash);

        $other = ApiToken::issue(User::factory()->create()->id, 'other', ['read'])['token'];
        $this->deleteJson(route('admin.security.tokens.destroy', $other->id))->assertNotFound();
        $this->deleteJson(route('admin.security.tokens.destroy', $token->id))->assertOk();
    }

    public function test_content_api_serves_published_pages_and_drafts_only_with_a_drafts_token(): void
    {
        $live = Page::create(['title' => ['en' => 'Live'], 'slug' => ['en' => 'live'], 'status' => 'published', 'content' => ['mode' => 'builder', 'builder' => ['en' => ['html' => '<p>Hi</p>', 'css' => '']]]]);
        $draft = Page::create(['title' => ['en' => 'Secret'], 'slug' => ['en' => 'secret'], 'status' => 'draft']);

        $this->getJson('/api/cms/v1/pages')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Live');

        $this->getJson('/api/cms/v1/pages/live')->assertOk()->assertJsonPath('data.content.builder.html', '<p>Hi</p>');
        $this->getJson('/api/cms/v1/pages/'.$draft->id)->assertNotFound();
        $this->getJson('/api/cms/v1/pages/secret')->assertNotFound();

        $this->getJson('/api/cms/v1/pages', ['Authorization' => 'Bearer nope'])->assertUnauthorized();

        $user = User::factory()->create();
        $readOnly = ApiToken::issue($user->id, 'ro', ['read'])['plain'];
        $withDrafts = ApiToken::issue($user->id, 'rw', ['read', 'drafts'])['plain'];

        $this->getJson('/api/cms/v1/pages', ['Authorization' => 'Bearer '.$readOnly])->assertJsonCount(1, 'data');
        $this->getJson('/api/cms/v1/pages', ['Authorization' => 'Bearer '.$withDrafts])->assertJsonCount(2, 'data');
        $this->getJson('/api/cms/v1/pages/secret', ['Authorization' => 'Bearer '.$withDrafts])->assertOk();

        $this->assertNotNull(ApiToken::where('name', 'rw')->first()->last_used_at);
        $this->assertTrue($live->isLive());
    }
}
