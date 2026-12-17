<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('services.supabase.url', 'https://example.supabase.co');
    config()->set('services.supabase.key', 'test-anon-key');
});

it('takes old board links to Jelajah Satwa', function (): void {
    $this->get('/supabase')->assertRedirect('/');
});

it('takes old sighting links to Jelajah Satwa', function (): void {
    $this->get('/supabase/animals/7')->assertRedirect('/');
});

it('does not route non-numeric animal ids', function (): void {
    $this->get('/supabase/animals/abc')->assertNotFound();
    $this->getJson('/api/animals/1&id=gt.0')->assertNotFound();
});

it('lists lost animals from supabase with filter and sort parameters', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/animals*' => Http::response([
            ['id' => 1, 'title' => 'Kucing Persia Putih', 'species' => 'Kucing', 'status' => 'lost'],
        ], 200),
    ]);

    $this->getJson('/api/animals?title=Persia&species=Kucing&status=lost&order=id.desc')
        ->assertSuccessful()
        ->assertJsonFragment(['title' => 'Kucing Persia Putih', 'species' => 'Kucing']);

    Http::assertSent(function (Request $request): bool {
        $decodedUrl = urldecode($request->url());

        return str_contains($decodedUrl, 'title=ilike.*Persia*')
            && str_contains($decodedUrl, 'species=ilike.Kucing')
            && str_contains($decodedUrl, 'select=*,sightings(location,seen_at)')
            && str_contains($decodedUrl, 'sightings.order=seen_at.desc')
            && str_contains($decodedUrl, 'status=eq.lost')
            && str_contains($decodedUrl, 'order=id.desc')
            && $request->hasHeader('apikey', 'test-anon-key');
    });
});

it('creates, updates, shows, and deletes a lost animal in supabase', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/animals' => Http::response([
            ['id' => 10, 'title' => 'Anjing Golden Retriever', 'species' => 'Anjing', 'status' => 'lost'],
        ], 201),
        'https://example.supabase.co/rest/v1/animals?select=*&id=eq.10' => Http::response([
            'id' => 10, 'title' => 'Anjing Golden Retriever', 'species' => 'Anjing', 'status' => 'lost',
        ], 200),
        'https://example.supabase.co/rest/v1/animals?id=eq.10' => Http::response([
            ['id' => 10, 'title' => 'Anjing Golden Retriever', 'species' => 'Anjing', 'status' => 'found'],
        ], 200),
    ]);

    $payload = [
        'title' => 'Anjing Golden Retriever',
        'species' => 'Anjing',
        'reporter_name' => 'Budi',
        'city' => 'Surabaya',
        'address_detail' => 'Citraland',
        'contact_phone' => '081234567890',
        'reward_or_fee' => 'Rp 500.000',
        'status' => 'lost',
        'description' => 'Memakai kalung biru',
    ];

    $this->postJson('/api/animals', $payload)
        ->assertCreated()
        ->assertJsonFragment(['title' => 'Anjing Golden Retriever']);

    $this->getJson('/api/animals/10')
        ->assertSuccessful()
        ->assertJsonFragment(['id' => 10]);

    $this->putJson('/api/animals/10', array_merge($payload, ['status' => 'found']))
        ->assertSuccessful()
        ->assertJsonFragment(['status' => 'found']);

    $this->deleteJson('/api/animals/10')->assertNoContent();
});

it('forwards the signed-in user token to supabase', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/animals?id=eq.10' => Http::response([['id' => 10]], 200),
    ]);

    $this->deleteJson('/api/animals/10', [], ['Authorization' => 'Bearer user-jwt'])->assertNoContent();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer user-jwt')
        && $request->hasHeader('apikey', 'test-anon-key'));
});

it('asks guests to sign in when row level security blocks a change', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/animals?id=eq.10' => Http::response([], 200),
        'https://example.supabase.co/rest/v1/animals' => Http::response([
            'message' => 'new row violates row-level security policy for table "animals"',
        ], 401),
    ]);

    $payload = [
        'title' => 'Kucing Persia Putih',
        'species' => 'Kucing',
        'reporter_name' => 'Andi',
        'city' => 'Surabaya',
        'address_detail' => 'Citraland',
        'contact_phone' => '081234567890',
        'status' => 'lost',
    ];

    $this->postJson('/api/animals', $payload)->assertUnauthorized();
    $this->putJson('/api/animals/10', $payload)->assertUnauthorized();
    $this->deleteJson('/api/animals/10')->assertUnauthorized();
});

it('forbids a signed-in user from changing someone else\'s report', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/animals?id=eq.99' => Http::response([], 200),
    ]);

    $this->deleteJson('/api/animals/99', [], ['Authorization' => 'Bearer user-jwt'])
        ->assertForbidden()
        ->assertJsonPath('error', 'Hanya pelapor yang bisa mengubah atau menghapus laporan ini.');
});

it('ignores unknown sort orders', function (): void {
    Http::fake(['https://example.supabase.co/rest/v1/animals*' => Http::response([], 200)]);

    $this->getJson('/api/animals?order=user_id.desc')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => str_contains(urldecode($request->url()), 'order=id.desc'));
});

it('lists the sightings of one animal newest first', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/sightings*' => Http::response([
            ['id' => 3, 'animal_id' => 7, 'location' => 'Taman Bungkul'],
        ], 200),
    ]);

    $this->getJson('/api/animals/7/sightings')
        ->assertSuccessful()
        ->assertJsonFragment(['location' => 'Taman Bungkul']);

    Http::assertSent(function (Request $request): bool {
        $decodedUrl = urldecode($request->url());

        return str_contains($decodedUrl, 'animal_id=eq.7') && str_contains($decodedUrl, 'order=seen_at.desc');
    });
});

it('sends a sighting to supabase with the signed-in user token', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/sightings' => Http::response([
            ['id' => 4, 'animal_id' => 7, 'location' => 'Jl. Darmo 45'],
        ], 201),
    ]);

    $this->postJson('/api/animals/7/sightings', [
        'reporter_name' => 'Sinta',
        'location' => 'Jl. Darmo 45',
        'note' => 'Lari ke arah taman',
        'seen_at' => now()->subMinutes(10)->toIso8601String(),
    ], ['Authorization' => 'Bearer user-jwt'])
        ->assertCreated()
        ->assertJsonFragment(['location' => 'Jl. Darmo 45']);

    Http::assertSent(fn (Request $request): bool => $request['animal_id'] === 7
        && $request['location'] === 'Jl. Darmo 45'
        && $request->hasHeader('Authorization', 'Bearer user-jwt'));
});

it('asks guests to sign in before sending a sighting', function (): void {
    Http::fake([
        'https://example.supabase.co/rest/v1/sightings' => Http::response([
            'message' => 'new row violates row-level security policy for table "sightings"',
        ], 401),
    ]);

    $this->postJson('/api/animals/7/sightings', [
        'reporter_name' => 'Sinta',
        'location' => 'Jl. Darmo 45',
    ])->assertUnauthorized()
        ->assertJsonPath('error', 'Silakan login terlebih dahulu untuk mengirim penampakan.');
});

it('rejects sightings without a location or seen in the future', function (): void {
    Http::fake();

    $this->postJson('/api/animals/7/sightings', [
        'reporter_name' => 'Sinta',
        'seen_at' => now()->addDay()->toIso8601String(),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['location', 'seen_at']);

    Http::assertNothingSent();
});

it('validates lost-animal payload before calling supabase', function (): void {
    Http::fake();

    $this->postJson('/api/animals', [
        'title' => '',
        'species' => '',
        'status' => 'invalid-status',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'species', 'reporter_name', 'city', 'address_detail', 'contact_phone', 'status']);

    Http::assertNothingSent();
});
