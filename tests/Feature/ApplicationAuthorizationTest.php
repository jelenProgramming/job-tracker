<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('a user gets a 403 viewing another user\'s application', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();

    Sanctum::actingAs($intruder);

    $this->getJson("/api/applications/{$application->id}")->assertStatus(403);
});

test('a user gets a 403 updating another user\'s application', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();

    Sanctum::actingAs($intruder);

    $this->putJson("/api/applications/{$application->id}", [
        'company_id' => $company->id,
        'position' => 'Hacked Position',
        'status' => 'applied',
    ])->assertStatus(403);

    $this->assertDatabaseMissing('applications', ['position' => 'Hacked Position']);
});

test('a user gets a 403 changing another user\'s application status', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create(['status' => 'wishlist']);

    Sanctum::actingAs($intruder);

    $this->patchJson("/api/applications/{$application->id}/status", ['status' => 'applied'])
        ->assertStatus(403);

    expect($application->fresh()->status)->toBe('wishlist');
});

test('a user gets a 403 adding an event to another user\'s application', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();

    Sanctum::actingAs($intruder);

    $this->postJson("/api/applications/{$application->id}/events", ['note' => 'snooping'])
        ->assertStatus(403);
});

test('a user gets a 403 deleting another user\'s application', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();

    Sanctum::actingAs($intruder);

    $this->deleteJson("/api/applications/{$application->id}")->assertStatus(403);

    $this->assertDatabaseHas('applications', ['id' => $application->id]);
});

test('a user gets a 403 editing a timeline event on another user\'s application', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();
    $event = $application->events()->create(['type' => 'note', 'note' => 'original']);

    Sanctum::actingAs($intruder);

    $this->patchJson("/api/applications/{$application->id}/events/{$event->id}", ['note' => 'hacked'])
        ->assertStatus(403);

    $this->assertDatabaseHas('application_events', ['id' => $event->id, 'note' => 'original']);
});

test('a user gets a 403 deleting a timeline event on another user\'s application', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();
    $event = $application->events()->create(['type' => 'note', 'note' => 'original']);

    Sanctum::actingAs($intruder);

    $this->deleteJson("/api/applications/{$application->id}/events/{$event->id}")
        ->assertStatus(403);

    $this->assertDatabaseHas('application_events', ['id' => $event->id]);
});

test('a user gets a 403 creating an application under a company they do not own', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();

    Sanctum::actingAs($intruder);

    $this->postJson('/api/applications', [
        'company_id' => $company->id,
        'position' => 'Sneaky Role',
        'status' => 'wishlist',
    ])->assertStatus(403);

    $this->assertDatabaseMissing('applications', ['position' => 'Sneaky Role']);
});

test('a user gets a 403 updating another user\'s company', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();

    Sanctum::actingAs($intruder);

    $this->putJson("/api/companies/{$company->id}", ['name' => 'Hijacked Inc'])
        ->assertStatus(403);
});

test('a user gets a 403 deleting another user\'s company', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $company = Company::factory()->for($owner)->create();

    Sanctum::actingAs($intruder);

    $this->deleteJson("/api/companies/{$company->id}")->assertStatus(403);

    $this->assertDatabaseHas('companies', ['id' => $company->id]);
});

test('the owner can still view, update, and delete their own application', function () {
    $owner = User::factory()->create();
    $company = Company::factory()->for($owner)->create();
    $application = Application::factory()->for($owner)->for($company)->create();

    Sanctum::actingAs($owner);

    $this->getJson("/api/applications/{$application->id}")->assertStatus(200);

    $this->putJson("/api/applications/{$application->id}", [
        'company_id' => $company->id,
        'position' => 'Updated Position',
        'status' => 'applied',
    ])->assertStatus(200);

    $this->deleteJson("/api/applications/{$application->id}")->assertStatus(200);
    $this->assertDatabaseMissing('applications', ['id' => $application->id]);
});
