<?php

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
