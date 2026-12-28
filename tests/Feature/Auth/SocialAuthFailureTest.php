<?php

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('returns Google failures to login without authenticating or creating users', function (string $failure): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
    config(['view.cache' => false]);
    $exception = $failure === 'connection'
        ? new ConnectException('Connection timed out', new Request('POST', 'https://www.googleapis.com/oauth2/v4/token'))
        : new InvalidStateException;
    $message = $failure === 'connection'
        ? 'Tidak dapat terhubung ke Google. Silakan coba masuk kembali atau gunakan email dan password.'
        : 'Sesi login Google tidak valid atau sudah berakhir. Silakan mulai kembali dari tombol Google.';
    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andThrow($exception);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $this->withSession(['selected_role' => 'investor'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('google_error', $message)
        ->assertSessionHas('selected_role', 'investor');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $this->withSession(['google_error' => $message])
        ->get(route('login'))->assertOk()->assertSeeText($message);
})->with(['connection', 'state']);

it('sends Google an absolute callback even when the host does not expand environment placeholders', function (string $configured, string $expected): void {
    $environment = Env::getRepository();
    $overrides = ['APP_URL' => 'https://umatch.example.test/', 'GOOGLE_REDIRECT_URI' => $configured];
    $previous = [];

    try {
        foreach ($overrides as $key => $value) {
            $previous[$key] = $environment->get($key);
            $environment->clear($key);
            $environment->set($key, $value);
        }
        $services = require config_path('services.php');
        config(['services.google' => array_merge($services['google'], ['client_id' => 'test-id', 'client_secret' => 'test-secret'])]);
        $response = $this->get(route('auth.google'))->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        expect($query['redirect_uri'])->toBe($expected);
    } finally {
        foreach ($previous as $key => $value) {
            $environment->clear($key);
            if ($value !== null) {
                $environment->set($key, $value);
            }
        }
    }
})->with([
    'literal host placeholder' => ['${APP_URL}/auth/google/callback', 'https://umatch.example.test/auth/google/callback'],
    'default' => ['', 'https://umatch.example.test/auth/google/callback'],
    'explicit override' => ['https://accounts.example.test/callback', 'https://accounts.example.test/callback'],
]);
