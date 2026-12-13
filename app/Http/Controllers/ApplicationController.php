<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    // region applications
    public function index(Request $request)
    {
        // events are loaded too, the frontend shows the timeline straight from this list
        $query = $request->user()->applications()->with('company', 'events');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->query('company_id'));
        }
        if ($request->filled('search')) {
            $search = '%'.$request->query('search').'%';
            // the OR has to be inside its own brackets, otherwise it would skip the user_id check
            $query->where(function ($q) use ($search) {
                $q->where('position', 'like', $search)
                    ->orWhereHas('company', function ($c) use ($search) {
                        $c->where('name', 'like', $search);
                    });
            });
        }

        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $data = $this->validateApplication($request);
        Gate::authorize('view', Company::findOrFail($data['company_id'])); // no adding applications to someone else's company

        $application = $request->user()->applications()->create($data);
        $application->events()->create([
            'type' => 'status',
            'note' => 'Added to tracker as "'.$application->status.'"',
        ]);

        return response()->json($application->load('company', 'events'), 201);
    }

    public function show(Application $application)
    {
        Gate::authorize('view', $application);

        return response()->json($application->load('company', 'events'));
    }

    public function update(Request $request, Application $application)
    {
        Gate::authorize('update', $application);
        $data = $this->validateApplication($request);
        Gate::authorize('view', Company::findOrFail($data['company_id']));

        $oldStatus = $application->status;
        $application->update($data);
        $this->logStatusChange($application, $oldStatus);

        return response()->json($application->load('company', 'events'));
    }

    public function updateStatus(Request $request, Application $application)
    {
        Gate::authorize('update', $application);
        $data = $request->validate([
            'status' => ['required', Rule::in(Application::STATUSES)],
        ]);

        $oldStatus = $application->status;
        $application->update(['status' => $data['status']]);
        $this->logStatusChange($application, $oldStatus);

        return response()->json($application->load('company', 'events'));
    }

    public function destroy(Application $application)
    {
        Gate::authorize('delete', $application);
        $application->delete(); // events go with it (cascadeOnDelete in the migration)

        return response()->json(['deleted' => true]);
    }

    public function stats(Request $request)
    {
        $byStatus = [];
        foreach (Application::STATUSES as $status) {
            $byStatus[$status] = 0; // every status shows up, even with 0 applications
        }
        foreach ($request->user()->applications()->pluck('status') as $status) {
            $byStatus[$status]++;
        }

        return response()->json([
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
        ]);
    }
    // endregion

    // region timeline
    public function addEvent(Request $request, Application $application)
    {
        Gate::authorize('update', $application);
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        $application->events()->create(['type' => 'note', 'note' => $data['note']]);

        return response()->json($application->load('company', 'events'));
    }

    public function updateEvent(Request $request, Application $application, ApplicationEvent $event)
    {
        Gate::authorize('update', $application);
        // the event id comes from the url too, so check it really belongs to this application
        if ($event->application_id !== $application->id) {
            abort(404);
        }
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        $event->update(['note' => $data['note']]);

        return response()->json($application->load('company', 'events'));
    }

    public function deleteEvent(Application $application, ApplicationEvent $event)
    {
        Gate::authorize('update', $application);
        if ($event->application_id !== $application->id) {
            abort(404);
        }

        $event->delete();

        return response()->json($application->load('company', 'events'));
    }
    // endregion

    // region helpers
    private function validateApplication(Request $request): array
    {
        return $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'position' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(Application::STATUSES)],
            'location' => ['nullable', 'string', 'max:255'],
            'salary' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'string', 'max:255'],
            'applied_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function logStatusChange(Application $application, string $oldStatus): void
    {
        if ($oldStatus === $application->status) {
            return; // same status again, nothing to log
        }

        $application->events()->create([
            'type' => 'status',
            'note' => "Status: {$oldStatus} -> {$application->status}",
        ]);
    }
    // endregion
}
