<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('a user can add a company', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/companies', ['name' => 'Acme', 'website' => 'https://acme.test'])
        ->assertStatus(201)
        ->assertJsonPath('name', 'Acme');

    $this->assertDatabaseHas('companies', ['user_id' => $user->id, 'name' => 'Acme']);
});

test('a company needs a name', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/companies', ['website' => 'https://acme.test'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

test('the company list only has my companies, sorted by name, with application counts', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $zeta = Company::factory()->for($user)->create(['name' => 'Zeta']);
    Company::factory()->for($user)->create(['name' => 'Alpha']);
    Company::factory()->for($other)->create(['name' => 'Not mine']);
    Application::factory()->for($user)->for($zeta)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/companies');

    $response->assertStatus(200)->assertJsonCount(2);
    expect($response->json('0.name'))->toBe('Alpha');
    expect($response->json('1.name'))->toBe('Zeta');
    expect($response->json('1.applications_count'))->toBe(1);
});

test('the owner can update a company', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Old name']);
    Sanctum::actingAs($user);

    $this->putJson("/api/companies/{$company->id}", ['name' => 'New name'])
        ->assertStatus(200)
        ->assertJsonPath('name', 'New name');
});

test('deleting a company also deletes its applications', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    $application = Application::factory()->for($user)->for($company)->create();
    Sanctum::actingAs($user);

    $this->deleteJson("/api/companies/{$company->id}")->assertStatus(200);

    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    $this->assertDatabaseMissing('applications', ['id' => $application->id]);
});
