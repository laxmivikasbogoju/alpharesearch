<?php

use App\Enums\LoginEvent;
use App\Filament\Pages\Auth\EditProfile;
use App\Http\Middleware\LogoutIdleSessions;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed([CmsPageSeeder::class, PlanSeeder::class]);
});

it('sends security headers with a nonce-based CSP on public pages', function () {
    $response = $this->get('/')->assertOk();

    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+' 'unsafe-eval'/")
        ->not->toContain("script-src 'self' 'unsafe-inline'");

    preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $m);
    // Every <script> on the page carries the nonce (Vite tags get it automatically).
    preg_match_all('/<script\b[^>]*>/i', $response->getContent(), $tags);
    foreach ($tags[0] as $tag) {
        expect($tag)->toContain('nonce="'.$m[1].'"');
    }

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy')
        ->assertHeaderMissing('Strict-Transport-Security'); // plain http in tests
});

it('relaxes script-src only for the admin console, never allowing third-party hosts', function () {
    $csp = $this->get('/ra-console/login')->assertOk()->headers->get('Content-Security-Policy');

    preg_match('/script-src ([^;]+)/', $csp, $m);
    expect(trim($m[1]))->toBe("'self' 'unsafe-inline' 'unsafe-eval'");
});

it('adds HSTS on https and redirects http to https when forced', function () {
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');

    config(['ra.security.force_https' => true]);
    $this->get('http://localhost/terms?x=1')->assertStatus(301)->assertRedirect('https://localhost/terms?x=1');
});

it('signs clients out after 30 idle minutes and logs the reason', function () {
    $client = readyClient(['email' => 'idle@example.com', 'password' => Hash::make('Secret-Pass-123')]);

    $this->post('/login', ['email' => 'idle@example.com', 'password' => 'Secret-Pass-123'])->assertRedirect();
    $this->get('/dashboard')->assertOk();

    $this->travel(29)->minutes();
    $this->get('/dashboard')->assertOk(); // activity resets the clock

    $this->travel(31)->minutes();
    $this->get('/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', fn ($s) => str_contains($s, '30 minutes of inactivity'));

    $this->assertGuest('web');
    expect(LoginLog::where('user_id', $client->id)->where('event', LoginEvent::Logout)->value('reason'))->toBe('idle_timeout');
});

it('signs admins out after 30 idle minutes', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'admin')
        ->withSession([
            TwoFactorService::SESSION_KEY => $admin->id,
            LogoutIdleSessions::SESSION_KEY => now()->subMinutes(31)->getTimestamp(),
        ])
        ->get('/ra-console')
        ->assertRedirect('/ra-console/login');

    $this->assertGuest('admin');
    expect(LoginLog::where('user_id', $admin->id)->where('guard', 'admin')->value('reason'))->toBe('idle_timeout');
});

it('answers idle Livewire requests with 419 so the page reloads to the login screen', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'admin')
        ->withSession([LogoutIdleSessions::SESSION_KEY => now()->subHour()->getTimestamp()])
        ->withHeader('X-Livewire', 'true')
        ->postJson('/livewire/update', [])
        ->assertStatus(419);
});

it('ignores "remember me" so the idle timeout cannot be bypassed', function () {
    $client = readyClient(['email' => 'rem@example.com', 'password' => Hash::make('Secret-Pass-123'), 'remember_token' => null]);

    $response = $this->post('/login', ['email' => 'rem@example.com', 'password' => 'Secret-Pass-123', 'remember' => 'on']);

    $response->assertRedirect();
    foreach ($response->headers->getCookies() as $cookie) {
        expect($cookie->getName())->not->toStartWith('remember_');
    }
    expect($client->fresh()->remember_token)->toBeNull();
});

it('logs out a client\'s other devices after confirming the password', function () {
    $client = readyClient(['password' => Hash::make('Secret-Pass-123')]);
    $oldHash = $client->password;

    DB::table('sessions')->insert([
        ['id' => 'other-phone', 'user_id' => $client->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'Mozilla/5.0 (iPhone)', 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ['id' => 'someone-else', 'user_id' => User::factory()->create()->id, 'ip_address' => '10.0.0.3', 'user_agent' => null, 'payload' => '', 'last_activity' => now()->getTimestamp()],
    ]);

    $this->actingAs($client)->get('/profile')->assertOk()->assertSee('Signed-in devices')->assertSee('10.0.0.2');

    $this->actingAs($client)->from('/profile')->delete('/profile/other-sessions', ['password' => 'wrong-password'])
        ->assertSessionHasErrorsIn('otherSessions', 'password');
    expect(DB::table('sessions')->where('id', 'other-phone')->exists())->toBeTrue();

    $this->actingAs($client)->from('/profile')->delete('/profile/other-sessions', ['password' => 'Secret-Pass-123'])
        ->assertRedirect('/profile')->assertSessionHas('status', 'other-sessions-logged-out');

    expect(DB::table('sessions')->where('id', 'other-phone')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'someone-else')->exists())->toBeTrue()
        ->and($client->fresh()->password)->not->toBe($oldHash)
        ->and(Hash::check('Secret-Pass-123', $client->fresh()->password))->toBeTrue()
        ->and(Activity::where('description', 'Logged out other devices')->where('causer_id', $client->id)->exists())->toBeTrue();
});

it('rejects a session whose stored password hash is stale (another device after logout-others or a password change)', function () {
    $client = readyClient();

    $this->actingAs($client)
        ->withSession(['password_hash_web' => 'stale-hash'])
        ->get('/dashboard')
        ->assertRedirect(route('login'));

    $this->assertGuest('web');
});

it('lets admins log out their other devices from the profile page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::factory()->admin()->create(['password' => Hash::make('Admin-Pass-123')]);
    $oldHash = $admin->password;

    $this->actingAs($admin, 'admin');

    Livewire::test(EditProfile::class)
        ->callAction('logoutOtherDevices', ['password' => 'nope'])
        ->assertHasActionErrors(['password']);
    expect($admin->fresh()->password)->toBe($oldHash);

    Livewire::test(EditProfile::class)
        ->callAction('logoutOtherDevices', ['password' => 'Admin-Pass-123'])
        ->assertHasNoActionErrors()
        ->assertNotified('Other devices logged out');

    expect($admin->fresh()->password)->not->toBe($oldHash)
        ->and(Activity::where('description', 'Logged out other devices')->where('causer_id', $admin->id)->exists())->toBeTrue();
});

it('keeps secure session cookie settings for production', function () {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and(config('session.encrypt'))->toBeTrue();
});
