<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
        ];
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'in:created,updated,deleted'],
        ]);
        $search = trim($filters['search'] ?? '');
        $action = $filters['action'] ?? '';

        $query = Activity::with('causer')->latest();

        if ($search !== '') {
            $query->whereHasMorph('causer', [User::class], function (Builder $query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($action !== '') {
            $query->where('description', $action);
        }

        return Inertia::render('ActivityLog/Index', [
            'activities' => $query->paginate(10)->withQueryString(),
            'filters' => [
                'search' => $search,
                'action' => $action,
            ],
        ]);
    }

    public function show($id)
    {
        $this->ensureSuperAdmin();

        $activity = Activity::with('causer')->findOrFail($id);

        return Inertia::render('ActivityLog/Show', [
            'activity' => $activity,
        ]);
    }

    public function getLogs($module, $id)
    {
        $this->ensureSuperAdmin();

        $modelClass = Relation::getMorphedModel($module);
        if (! $modelClass) {
            return response()->json(['error' => 'Not found'], 404);
        }

        return response()->json(
            Activity::with('causer')
                ->where('subject_type', $modelClass)
                ->where('subject_id', $id)
                ->latest()
                ->get()
        );
    }

    public function destroy($id)
    {
        $this->ensureSuperAdmin();

        $activity = Activity::findOrFail($id);
        $activity->delete();

        return back()->with('danger', __('ui.flash.activity_deleted'));
    }

    public function clearAll()
    {
        $this->ensureSuperAdmin();

        Activity::query()->delete();

        return back()->with('danger', __('ui.flash.activity_cleared'));
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }
}
