<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('does not expose retired verification endpoints to any signed-in role', function (string $role): void {
    $user = makeUmatchUser($role, $role.'@example.test');
    $this->actingAs($user);
    foreach (['/investor/kyc', '/admin/investor-kyc', '/admin/umkm-verification', '/admin/umkm-verification/documents/1', '/admin/investor-kyc/documents/1', '/umkm/store/documents/1'] as $url) {
        $this->get($url)->assertNotFound();
    }
    foreach (['/investor/kyc', '/admin/investor-kyc/1/decide', '/admin/umkm-verification/1/decide'] as $url) {
        $this->post($url)->assertNotFound();
    }
})->with(['admin', 'customer', 'umkm', 'investor']);
