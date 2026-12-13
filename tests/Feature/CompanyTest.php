<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('the owner can rename and delete their own company', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Old Name']);

    Sanctum::actingAs($user);

    $this->putJson("/api/companies/{$company->id}", ['name' => 'New Name'])
        ->assertStatus(200)
        ->assertJsonPath('name', 'New Name');

    $this->deleteJson("/api/companies/{$company->id}")->assertStatus(200);
    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
});
