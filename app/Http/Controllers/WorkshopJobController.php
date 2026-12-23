<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Models\WorkshopJob;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class WorkshopJobController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::VIEW_SERVICE), 403);

        $search = trim((string) $request->input('search'));
        $status = trim((string) $request->input('status'));

        $jobs = WorkshopJob::query()
            ->with(['assignedUser:id,name', 'creator:id,name'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('job_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('vehicle_name', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when($status !== '' && in_array($status, WorkshopJob::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest('job_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (WorkshopJob $job) => $this->formatJob($job));

        return Inertia::render('WorkshopJobs/Index', [
            'jobs' => $jobs,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'users' => User::query()
                ->whereHas('role', fn ($query) => $query->whereRaw('LOWER(name) = ?', ['mechanic']))
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => WorkshopJob::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CREATE_SERVICE), 403);

        $data = $this->validateJob($request);

        DB::transaction(function () use ($request, $data) {
            $job = WorkshopJob::create([
                ...$data,
                'job_number' => $this->generateJobNumber(),
                'user_id' => $request->user()->id,
            ]);

            // Guard against unlikely race on the same second.
            if (WorkshopJob::query()->where('job_number', $job->job_number)->where('id', '!=', $job->id)->exists()) {
                $prefix = trim((string) (Setting::getValue('job_prefix', 'JOB') ?: 'JOB'));
                $job->update([
                    'job_number' => $prefix . '-' . now(Setting::timezone())->format('Ymd-His') . '-' . $job->id,
                ]);
            }
        });

        return redirect()->route('workshop-jobs.index')->with('success', 'Workshop job card created.');
    }

    public function update(Request $request, WorkshopJob $workshopJob)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::EDIT_SERVICE), 403);

        $data = $this->validateJob($request);

        $workshopJob->update($data);

        return redirect()->route('workshop-jobs.index')->with('success', 'Workshop job card updated.');
    }

    public function destroy(Request $request, WorkshopJob $workshopJob)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::DELETE_SERVICE), 403);

        $workshopJob->delete();

        return redirect()->route('workshop-jobs.index')->with('success', 'Workshop job card deleted.');
    }

    private function validateJob(Request $request): array
    {
        $data = $request->validate([
            'job_date' => ['required', 'date'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:5000'],
            'vehicle_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assigned_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'status' => ['required', Rule::in(WorkshopJob::STATUSES)],
            'estimated_cost' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ]);

        $data['estimated_cost'] = $data['estimated_cost'] ?? 0;

        return $data;
    }

    private function generateJobNumber(): string
    {
        $date = now(Setting::timezone())->format('Ymd');
        $prefix = trim((string) (Setting::getValue('job_prefix', 'JOB') ?: 'JOB'));
        $base = $prefix . '-' . $date . '-';

        $last = WorkshopJob::query()
            ->where('job_number', 'like', $base . '%')
            ->orderByDesc('job_number')
            ->value('job_number');

        $sequence = 1;
        if (is_string($last) && preg_match('/(\d+)$/', $last, $matches)) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return $base . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function formatJob(WorkshopJob $job): array
    {
        return [
            'id' => $job->id,
            'job_number' => $job->job_number,
            'job_date' => $job->job_date?->format('Y-m-d'),
            'job_date_display' => $job->job_date?->format('d M - Y'),
            'customer_name' => $job->customer_name,
            'customer_phone' => $job->customer_phone,
            'customer_address' => $job->customer_address,
            'vehicle_name' => $job->vehicle_name,
            'registration_number' => $job->registration_number,
            'description' => $job->description,
            'assigned_user_id' => $job->assigned_user_id,
            'assigned_user' => $job->assignedUser?->name,
            'user_id' => $job->user_id,
            'created_by' => $job->creator?->name,
            'status' => $job->status,
            'estimated_cost' => $job->estimated_cost,
            'created_at' => $job->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'created_at_display' => $job->created_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
        ];
    }
}
