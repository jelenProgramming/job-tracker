<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            $request->user()->companies()->withCount('applications')->orderBy('name')->get()
        );
    }

    public function store(Request $request)
    {
        $data = $this->validate_company($request);

        return response()->json($request->user()->companies()->create($data), 201);
    }

    public function update(Request $request, Company $company)
    {
        $this->authorize('update', $company);

        $data = $this->validate_company($request);

        $company->update($data);

        return response()->json($company);
    }

    public function destroy(Request $request, Company $company)
    {
        $this->authorize('delete', $company);
        $company->delete();

        return response()->json(['deleted' => true]);
    }

    private function validate_company(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
