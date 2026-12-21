<?php

namespace App\Http\Controllers;

use App\Models\NotFoundLog;
use App\Models\User;
use App\Models\Setting;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class NotFoundLogController extends Controller implements HasMiddleware
{
    /**
     * HTTP methods shown in the admin filter.
     *
     * @var list<string>
     */
    private const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    /**
     * Columns that can be sorted from the listing.
     *
     * @var list<string>
     */
    private const SORTABLE = ['requested_url', 'request_method', 'ip_address', 'status_code', 'created_at'];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_NOT_FOUND_LOG, only: ['index', 'show']),
            new Middleware('permission:'.Permissions::DELETE_NOT_FOUND_LOG, only: ['destroy', 'clearAll']),
        ];
    }

   public function index(Request $request): Response
{
    $user = $request->user();
    $canViewAll = $this->canViewAll($user);

    $search = $this->stringInput($request, 'search');
    $method = strtoupper($this->stringInput($request, 'method'));
    $dateFrom = $this->parseDate($request->input('date_from'));
    $dateTo = $this->parseDate($request->input('date_to'));

    $sort = $this->stringInput($request, 'sort', 'created_at');
    if ($sort !== 'user' && ! in_array($sort, self::SORTABLE, true)) {
        $sort = 'created_at';
    }

    $direction = strtolower($this->stringInput($request, 'direction', 'desc')) === 'asc' ? 'asc' : 'desc';

    $query = NotFoundLog::query()->with('user:id,name,email');

    // Sirf superadmin sab ke logs dekh sakta hai, baqi sirf apne
    if (! $canViewAll) {
        $query->where('user_id', $user->id);
    }

    if ($search !== '') {
        $query->where(function ($query) use ($search) {
            $query->where('requested_url', 'like', "%{$search}%")
                ->orWhere('request_method', 'like', "%{$search}%")
                ->orWhere('ip_address', 'like', "%{$search}%")
                ->orWhere('user_agent', 'like', "%{$search}%")
                ->orWhere('referrer_url', 'like', "%{$search}%")
                ->orWhereHas('user', function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
        });
    }

    if (in_array($method, self::METHODS, true)) {
        $query->where('request_method', $method);
    }

    if ($dateFrom) {
        $query->where('created_at', '>=', $dateFrom->copy()->startOfDay()->utc());
    }

    if ($dateTo) {
        $query->where('created_at', '<=', $dateTo->copy()->endOfDay()->utc());
    }

    if ($sort === 'user') {
        $query->orderBy(
            User::query()->select('name')->whereColumn('users.id', 'not_found_logs.user_id'),
            $direction
        );
    } else {
        $query->orderBy($sort, $direction);
    }

    return Inertia::render('NotFoundLog/Index', [
        'logs' => $query->paginate(10)->withQueryString(),
        'filters' => [
            'search' => $search,
            'method' => $method,
            'date_from' => $dateFrom?->format('Y-m-d'),
            'date_to' => $dateTo?->format('Y-m-d'),
        ],
        'sort' => [
            'field' => $sort,
            'direction' => $direction,
        ],
        'methods' => self::METHODS,
        'canViewAll' => $canViewAll, // frontend par "User" column/filter hide karne ke liye
    ]);
}

private function canViewAll(?User $user): bool
{
    // Apne project ke hisaab se badal lein
    return $user?->hasRole('superadmin') ?? false;
}
    public function show(NotFoundLog $notFoundLog): Response
    {
        $notFoundLog->load('user:id,name,email');

        return Inertia::render('NotFoundLog/Show', [
            'log' => $notFoundLog,
        ]);
    }

    public function destroy(NotFoundLog $notFoundLog)
    {
        $notFoundLog->delete();

        return back()->with('danger', __('ui.flash.not_found_log_deleted'));
    }

    public function clearAll()
    {
        NotFoundLog::query()->delete();

        return back()->with('danger', __('ui.flash.not_found_logs_cleared'));
    }

    /**
     * Catch unmatched URLs and return the custom 404 page.
     *
     * The response is recorded by the RequestHandled listener, which stores
     * the real status code of every failed request.
     */
    public function fallback(Request $request)
    {
        // Inertia visits cannot render a Blade error page directly, so ask the
        // client to perform a full-page visit that will receive the 404 view.
        if ($request->header('X-Inertia')) {
            return response('', 409)->header('X-Inertia-Location', $request->fullUrl());
        }

        return response()->view('errors.404', [], 404);
    }

    private function stringInput(Request $request, string $key, string $default = ''): string
    {
        $value = $request->input($key, $default);

        return is_string($value) ? trim($value) : $default;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, Setting::timezone());
        } catch (\Throwable) {
            return null;
        }
    }
}
