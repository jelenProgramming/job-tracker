<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('changing status writes a timeline event', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create(['status' => 'wishlist']);

    Sanctum::actingAs($user);

    $response = $this->patchJson("/api/applications/{$application->id}/status", ['status' => 'applied']);

    $response->assertStatus(200)
        ->assertJsonPath('status', 'applied');

    expect($application->fresh()->status)->toBe('applied');

    $this->assertDatabaseHas('application_events', [
        'application_id' => $application->id,
        'type' => 'status',
        'note' => 'Status: wishlist -> applied',
    ]);
});

test('setting the same status again does not write a duplicate timeline event', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create(['status' => 'wishlist']);

    Sanctum::actingAs($user);

    $this->patchJson("/api/applications/{$application->id}/status", ['status' => 'wishlist'])
        ->assertStatus(200);

    expect($application->events()->count())->toBe(0);
});

test('applications can be filtered by status', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    Application::factory()->for($user)->for($company)->create(['status' => 'wishlist']);
    Application::factory()->for($user)->for($company)->create(['status' => 'applied']);
    Application::factory()->for($user)->for($company)->create(['status' => 'applied']);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/applications?status=applied');

    $response->assertStatus(200)->assertJsonCount(2);
    foreach ($response->json() as $app) {
        expect($app['status'])->toBe('applied');
    }
});

test('applications list only includes the authenticated user\'s own records', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $otherCompany = Company::factory()->for($other)->create();

    Application::factory()->for($user)->for($company)->create();
    Application::factory()->for($other)->for($otherCompany)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/applications');

    $response->assertStatus(200)->assertJsonCount(1);
});

test('the stats endpoint returns correct counts per status', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    Application::factory()->for($user)->for($company)->create(['status' => 'wishlist']);
    Application::factory()->for($user)->for($company)->create(['status' => 'wishlist']);
    Application::factory()->for($user)->for($company)->create(['status' => 'applied']);
    Application::factory()->for($user)->for($company)->create(['status' => 'offer']);

    // Another user's applications must never leak into these counts.
    $other = User::factory()->create();
    $otherCompany = Company::factory()->for($other)->create();
    Application::factory()->for($other)->for($otherCompany)->create(['status' => 'wishlist']);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/stats');

    $response->assertStatus(200)->assertJson([
        'total' => 4,
        'by_status' => [
            'wishlist' => 2,
            'applied' => 1,
            'interview' => 0,
            'offer' => 1,
            'rejected' => 0,
            'accepted' => 0,
        ],
    ]);
});

test('the owner can edit and delete a timeline event', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create();
    $event = $application->events()->create(['type' => 'note', 'note' => 'original note']);

    Sanctum::actingAs($user);

    $this->patchJson("/api/applications/{$application->id}/events/{$event->id}", ['note' => 'edited note'])
        ->assertStatus(200);

    $this->assertDatabaseHas('application_events', ['id' => $event->id, 'note' => 'edited note']);

    $this->deleteJson("/api/applications/{$application->id}/events/{$event->id}")
        ->assertStatus(200);

    $this->assertDatabaseMissing('application_events', ['id' => $event->id]);
});

test('creating an application logs an initial timeline event', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/applications', [
        'company_id' => $company->id,
        'position' => 'Backend Engineer',
        'status' => 'wishlist',
    ]);

    $response->assertStatus(201);

    $applicationId = $response->json('id');

    $this->assertDatabaseHas('application_events', [
        'application_id' => $applicationId,
        'type' => 'status',
        'note' => 'Added to tracker as "wishlist"',
    ]);
});

test('the applications list includes each application\'s timeline events', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create();
    $application->events()->create(['type' => 'note', 'note' => 'called HR']);

    Sanctum::actingAs($user);

    $this->getJson('/api/applications')
        ->assertStatus(200)
        ->assertJsonCount(1, '0.events')
        ->assertJsonPath('0.events.0.note', 'called HR');
});

test('applications can be sorted by applied date, minus for descending', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    Application::factory()->for($user)->for($company)->create(['position' => 'middle', 'applied_date' => '2026-03-10']);
    Application::factory()->for($user)->for($company)->create(['position' => 'oldest', 'applied_date' => '2026-01-05']);
    Application::factory()->for($user)->for($company)->create(['position' => 'newest', 'applied_date' => '2026-05-20']);

    Sanctum::actingAs($user);

    expect($this->getJson('/api/applications?sort=applied_date')->json('*.position'))
        ->toBe(['oldest', 'middle', 'newest']);
    expect($this->getJson('/api/applications?sort=-applied_date')->json('*.position'))
        ->toBe(['newest', 'middle', 'oldest']);
});

test('an unknown sort column falls back to newest first instead of erroring', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    Application::factory()->for($user)->for($company)->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/applications?sort=user_id')->assertStatus(200)->assertJsonCount(1);
});

test('export downloads the filtered applications as csv', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Acme']);
    Application::factory()->for($user)->for($company)->create(['position' => 'Backend dev', 'status' => 'applied', 'applied_date' => '2026-04-02']);
    Application::factory()->for($user)->for($company)->create(['position' => 'Wishlist only', 'status' => 'wishlist']);

    Sanctum::actingAs($user);

    $response = $this->get('/api/applications/export?status=applied');
    $response->assertStatus(200)->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    $lines = explode("\n", trim($response->streamedContent()));

    expect($lines)->toHaveCount(2);
    expect(str_getcsv($lines[1]))->toContain('Acme', 'Backend dev', 'applied', '2026-04-02');
});
