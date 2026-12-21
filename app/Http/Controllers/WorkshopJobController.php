<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Party;
use App\Models\Vehicle;
use App\Models\WorkshopJob;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class WorkshopJobController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::VIEW_SERVICE), 403);

        $jobs = WorkshopJob::query()
            ->with(['vehicle:id,title,registration_number', 'party:id,name,phone', 'creator:id,name'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (WorkshopJob $job) => [
                'id' => $job->id,
                'job_number' => $job->job_number,
                'title' => $job->title,
                'job_type' => $job->job_type,
                'status' => $job->status,
                'estimated_cost' => $job->estimated_cost,
                'actual_cost' => $job->actual_cost,
                'vehicle' => $job->vehicle?->title,
                'party' => $job->party?->name,
                'description' => $job->description,
                'notes' => $job->notes,
                'created_by' => $job->creator?->name,
                'created_at' => $job->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            ]);

        return Inertia::render('WorkshopJobs/Index', [
            'jobs' => $jobs,
            'vehicles' => Vehicle::query()->orderBy('title')->get(['id', 'title', 'registration_number']),
            'parties' => Party::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'jobTypes' => WorkshopJob::JOB_TYPES,
            'statuses' => WorkshopJob::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CREATE_SERVICE), 403);

        $data = $request->validate([
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->whereNull('deleted_at')],
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'job_type' => ['required', Rule::in(WorkshopJob::JOB_TYPES)],
            'estimated_cost' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $job = WorkshopJob::create([
            'job_number' => null,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'party_id' => $data['party_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'job_type' => $data['job_type'],
            'status' => 'pending',
            'estimated_cost' => $data['estimated_cost'] ?? 0,
            'actual_cost' => 0,
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $job->job_number = 'JOB-' . now(Setting::timezone())->format('Ymd') . '-' . str_pad((string) $job->id, 6, '0', STR_PAD_LEFT);
        $job->save();

        return redirect()->route('workshop-jobs.index')->with('success', 'Workshop job card created.');
    }

    public function updateStatus(Request $request, WorkshopJob $workshopJob)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::EDIT_SERVICE), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(WorkshopJob::STATUSES)],
            'actual_cost' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ]);

        $updates = ['status' => $data['status']];
        if (array_key_exists('actual_cost', $data) && $data['actual_cost'] !== null) {
            $updates['actual_cost'] = $data['actual_cost'];
        }
        if ($data['status'] === 'in_progress' && ! $workshopJob->started_at) {
            $updates['started_at'] = now();
        }
        if ($data['status'] === 'completed' && ! $workshopJob->completed_at) {
            $updates['completed_at'] = now();
        }

        $workshopJob->update($updates);

        return redirect()->route('workshop-jobs.index')->with('success', 'Workshop job card updated.');
    }
}
