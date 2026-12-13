<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $companies = $request->user()->companies()
            ->withCount('applications') // the delete dialog on the frontend says how many applications go with it
            ->orderBy('name')
            ->get();

        return response()->json($companies);
    }

    public function store(Request $request)
    {
        $data = $this->validateCompany($request);
        $company = $request->user()->companies()->create($data);

        return response()->json($company, 201);
    }

    public function update(Request $request, Company $company)
    {
        Gate::authorize('update', $company);
        $data = $this->validateCompany($request);

        $company->update($data);

        return response()->json($company);
    }

    public function destroy(Company $company)
    {
        Gate::authorize('delete', $company);
        $company->delete(); // its applications are deleted by the database (cascadeOnDelete)

        return response()->json(['deleted' => true]);
    }

    private function validateCompany(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
