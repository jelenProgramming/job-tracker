<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

// same rule as ApplicationPolicy: a company belongs to the user who added it
class CompanyPolicy
{
    public function view(User $user, Company $company): bool
    {
        return $company->user_id === $user->id;
    }

    public function update(User $user, Company $company): bool
    {
        return $company->user_id === $user->id;
    }

    public function delete(User $user, Company $company): bool
    {
        return $company->user_id === $user->id;
    }
}
