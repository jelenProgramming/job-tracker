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

test('the list includes the company and the timeline of every application', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Acme']);
    $application = Application::factory()->for($user)->for($company)->create();
    $application->events()->create(['type' => 'note', 'note' => 'first contact']);

    Sanctum::actingAs($user);

    $this->getJson('/api/applications')
        ->assertStatus(200)
        ->assertJsonPath('0.company.name', 'Acme')
        ->assertJsonPath('0.events.0.note', 'first contact');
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

test('the owner can see one application with its company and timeline', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Acme']);
    $application = Application::factory()->for($user)->for($company)->create();
    $application->events()->create(['type' => 'note', 'note' => 'phone call']);

    Sanctum::actingAs($user);

    $this->getJson("/api/applications/{$application->id}")
        ->assertStatus(200)
        ->assertJsonPath('company.name', 'Acme')
        ->assertJsonPath('events.0.note', 'phone call');
});

test('creating an application validates the input', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/applications', ['position' => '', 'status' => 'dreaming'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['company_id', 'position', 'status']);
});

test('updating an application with a new status logs it on the timeline', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create(['status' => 'applied']);

    Sanctum::actingAs($user);

    $this->putJson("/api/applications/{$application->id}", [
        'company_id' => $company->id,
        'position' => 'Junior Developer',
        'status' => 'interview',
    ])->assertStatus(200)->assertJsonPath('position', 'Junior Developer');

    $this->assertDatabaseHas('application_events', [
        'application_id' => $application->id,
        'note' => 'Status: applied -> interview',
    ]);
});

test('applications can be searched by position or company name', function () {
    $user = User::factory()->create();
    $acme = Company::factory()->for($user)->create(['name' => 'Acme']);
    $globex = Company::factory()->for($user)->create(['name' => 'Globex']);
    Application::factory()->for($user)->for($acme)->create(['position' => 'Backend Developer']);
    Application::factory()->for($user)->for($globex)->create(['position' => 'Designer']);

    Sanctum::actingAs($user);

    $this->getJson('/api/applications?search=backend')
        ->assertJsonCount(1)
        ->assertJsonPath('0.position', 'Backend Developer');

    $this->getJson('/api/applications?search=globex')
        ->assertJsonCount(1)
        ->assertJsonPath('0.position', 'Designer');
});

test('search never shows another user\'s applications', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $otherCompany = Company::factory()->for($other)->create(['name' => 'Acme']);
    Application::factory()->for($other)->for($otherCompany)->create(['position' => 'Developer']);

    Sanctum::actingAs($user);

    $this->getJson('/api/applications?search=acme')->assertJsonCount(0);
});

test('applications can be filtered by company', function () {
    $user = User::factory()->create();
    $acme = Company::factory()->for($user)->create();
    $globex = Company::factory()->for($user)->create();
    Application::factory()->for($user)->for($acme)->create();
    Application::factory()->for($user)->for($globex)->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/applications?company_id={$acme->id}")
        ->assertJsonCount(1)
        ->assertJsonPath('0.company_id', $acme->id);
});

test('the owner can add a note to the timeline', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/applications/{$application->id}/events", ['note' => 'Sent a follow-up email'])
        ->assertStatus(200)
        ->assertJsonPath('events.0.note', 'Sent a follow-up email');
});

test('an event can only be edited through the application it belongs to', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $first = Application::factory()->for($user)->for($company)->create();
    $second = Application::factory()->for($user)->for($company)->create();
    $event = $first->events()->create(['type' => 'note', 'note' => 'original']);

    Sanctum::actingAs($user);

    $this->patchJson("/api/applications/{$second->id}/events/{$event->id}", ['note' => 'moved'])
        ->assertStatus(404);
    $this->deleteJson("/api/applications/{$second->id}/events/{$event->id}")
        ->assertStatus(404);

    $this->assertDatabaseHas('application_events', ['id' => $event->id, 'note' => 'original']);
});
