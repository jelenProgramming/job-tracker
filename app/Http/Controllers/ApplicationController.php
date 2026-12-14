<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    private const SORTABLE = ['applied_date', 'position', 'created_at']; // status is a string, it would sort alphabetically, not by pipeline

    public function index(Request $request)
    {
        $apps = $this->filtered_applications($request)
            ->with('company', 'events') // the frontend shows the timeline straight from this list
            ->withCount('events')
            ->get();

        return response()->json($apps);
    }

    public function export(Request $request)
    {
        $apps = $this->filtered_applications($request)->with('company')->get();

        return response()->streamDownload(fn () => $this->write_CSV($apps), 'applications.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request)
    {
        $data = $this->validateApp($request);
        $this->authorize('view', Company::findOrFail($data['company_id']));

        $app = $request->user()->applications()->create($data);
        $app->events()->create([
            'type' => 'status',
            'note' => 'Added to tracker as "'.$app->status.'"',
        ]);

        return response()->json($app->load('company', 'events'), 201);
    }

    public function show(Request $request, Application $application)
    {
        $this->authorize('view', $application);

        return response()->json($application->load('company', 'events'));
    }

    public function update(Request $request, Application $application)
    {
        $this->authorize('update', $application);
        $data = $this->validateApp($request);
        $this->authorize('view', Company::findOrFail($data['company_id']));

        $oldStatus = $application->status;
        $application->update($data);

        if ($oldStatus !== $application->status) {
            $this->log_status_change($application, $oldStatus, $application->status);
        }

        return $this->timeline_response($application);
    }

    public function updateStatus(Request $request, Application $application)
    {
        $this->authorize('update', $application);

        $data = $request->validate([
            'status' => ['required', Rule::in(Application::STATUSES)],
        ]);

        $old = $application->status;
        if ($old !== $data['status']) {
            $application->update(['status' => $data['status']]);
            $this->log_status_change($application, $old, $data['status']);
        }

        return $this->timeline_response($application);
    }

    public function addEvent(Request $request, Application $application)
    {
        $this->authorize('update', $application);

        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);
        $application->events()->create(['type' => 'note', 'note' => $data['note']]);

        return $this->timeline_response($application);
    }

    public function updateEvent(Request $request, Application $application, ApplicationEvent $event)
    {
        $this->authorize('update', $application);
        abort_unless($event->application_id === $application->id, 404);

        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);
        $event->update(['note' => $data['note']]);

        return $this->timeline_response($application);
    }

    public function deleteEvent(Request $request, Application $application, ApplicationEvent $event)
    {
        $this->authorize('update', $application);
        abort_unless($event->application_id === $application->id, 404);

        $event->delete();

        return $this->timeline_response($application);
    }

    public function destroy(Request $request, Application $application)
    {
        $this->authorize('delete', $application);
        $application->delete();

        return response()->json(['deleted' => true]);
    }

    public function stats(Request $request)
    {
        $counts = $request->user()->applications()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $byStatus = [];
        foreach (Application::STATUSES as $s) { // statuses with 0 applications still show up as 0
            $byStatus[$s] = (int) ($counts[$s] ?? 0);
        }

        return response()->json([
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
        ]);
    }

    private function log_status_change(Application $application, string $oldStatus, string $newStatus): void
    {
        $application->events()->create([
            'type' => 'status',
            'note' => "Status: {$oldStatus} -> {$newStatus}",
        ]);
    }

    private function filtered_applications(Request $request)
    {
        $status = $request->query('status');
        $companyId = $request->query('company_id');
        $search = $request->query('search');

        $query = $request->user()->applications()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($search, fn ($q) => $q->where(function ($qq) use ($search) {
                $qq->where('position', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            }));

        return $this->sort_applications($query, $request->query('sort'));
    }

    private function write_CSV($apps): void
    {
        $csv = fopen('php://output', 'w');
        fputcsv($csv, ['company', 'position', 'status', 'location', 'salary', 'link', 'applied_date', 'notes']);
        foreach ($apps as $app) {
            fputcsv($csv, [
                $app->company->name, $app->position, $app->status, $app->location,
                $app->salary, $app->link, $app->applied_date?->toDateString(), $app->notes,
            ]);
        }
        fclose($csv);
    }

    private function sort_applications($query, ?string $sort)
    {
        $column = ltrim((string) $sort, '-');
        if (! in_array($column, self::SORTABLE)) {
            return $query->latest(); // no or unknown sort keeps newest first
        }

        return $query->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc');
    }

    private function timeline_response(Application $application)
    {
        return response()->json($application->fresh()->load('company', 'events'));
    }

    private function validateApp(Request $request): array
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
}
