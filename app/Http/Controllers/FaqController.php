<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Faq;
use App\Support\OwnerScope;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Inertia\Inertia;

class FaqController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_FAQ, only: ['index', 'show']),
            new Middleware('permission:' . Permissions::CREATE_FAQ, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_FAQ, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_FAQ, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_FAQ);

        $faqs = OwnerScope::apply(Faq::query())
            ->when($request->filled('question'), fn($q) => $q->where('question', 'like', "%{$request->question}%"))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn($item) => $this->formatFaqForForm($item));

        return Inertia::render('Faqs/Index', [
            'faqs'    => $faqs,
            'filters' => [
                'question' => $request->input('question', ''),
                'status'   => $request->input('status', ''),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_FAQ);

        return Inertia::render('Faqs/Create');
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_FAQ);

        $this->normalizeRichInputs($request);

        $request->validate($this->rules());

        $faq = new Faq();
        $faq->user_id          = auth()->id();
        $faq->question         = $request->question;
        $faq->answer           = $request->answer;
        $faq->meta_title       = $request->meta_title;
        $faq->meta_description = $request->meta_description;
        $faq->is_featured      = $request->boolean('is_featured');
        $faq->status           = $request->input('status', 'published');
        $faq->status_checking  = $request->input('status_checking', 'active');
        $faq->published_at     = $faq->status === 'published'
            ? now()
            : ($faq->status === 'scheduled' ? Setting::localDateTime($request->input('published_at')) : null);

        $faq->slug = $this->uniqueSlug(
            $request->filled('slug') ? $request->slug : $request->question
        );

        $faq->save();

        return redirect()->route('faqs.index')->with('success', __('ui.flash.faq_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_FAQ);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_FAQ);
        $this->authorize(Permissions::VIEW_FAQ);

        $faq = OwnerScope::apply(Faq::query())->findOrFail($id);

        return Inertia::render('Faqs/Edit', [
            'faq' => $this->formatFaqForForm($faq),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_FAQ);

        $faq = OwnerScope::apply(Faq::query())->findOrFail($id);

        $this->normalizeRichInputs($request);

        $request->validate($this->rules());

        $questionChanged = $request->question !== $faq->question;

        $faq->question         = $request->question;
        $faq->answer           = $request->answer;
        $faq->meta_title       = $request->meta_title;
        $faq->meta_description = $request->meta_description;
        $faq->is_featured      = $request->boolean('is_featured');

        if ($request->filled('status')) {
            $faq->status = $request->status;
        }

        if ($faq->status === 'published') {
            $faq->published_at = $faq->published_at ?? now();
        } elseif ($faq->status === 'scheduled') {
            $faq->published_at = Setting::localDateTime($request->input('published_at'));
        } else {
            $faq->published_at = null;
        }

        if ($request->has('status_checking')) {
            $faq->status_checking = $request->input('status_checking');
        }

        if ($request->filled('slug') || $questionChanged) {
            $faq->slug = $this->uniqueSlug(
                $request->filled('slug') ? $request->slug : $request->question,
                $faq->id
            );
        }

        $faq->save();

        return redirect()->route('faqs.index')->with('success', __('ui.flash.faq_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_FAQ);

        OwnerScope::apply(Faq::query())->findOrFail($id)->delete();

        return redirect()->route('faqs.index')->with('danger', __('ui.flash.faq_deleted'));
    }

    private function rules(): array
    {
        return [
            'question'         => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255',
            'answer'           => 'required|string',
            'meta_title'       => 'nullable|string',
            'meta_description' => 'nullable|string',
            'status'           => 'nullable|in:draft,scheduled,published',
            'published_at'     => 'nullable|date|required_if:status,scheduled',
            'status_checking'  => 'nullable|in:active,inactive',
            'is_featured'      => 'nullable|boolean',
        ];
    }

    /**
     * Rich text editors send "<p></p>" when empty.
     * Treat those as null so "required" and "nullable" behave correctly.
     */
    private function normalizeRichInputs(Request $request): void
    {
        foreach (['answer', 'meta_title', 'meta_description'] as $key) {
            if (! $request->has($key)) {
                continue;
            }

            $value = $request->input($key);

            if (is_string($value) && trim(strip_tags($value, '<img>')) === '') {
                $request->merge([$key => null]);
            }
        }
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $slugBase = Str::slug(Str::limit(strip_tags($source), 80, '')) ?: 'faq';
        $slug = $slugBase;
        $counter = 1;

        while (Faq::withTrashed()->where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatFaqForForm(Faq $item): array
    {
        return [
            'id'               => $item->id,
            'user_id'          => $item->user_id,
            'question'         => $item->question,
            'slug'             => $item->slug,
            'answer'           => $item->answer,
            'meta_title'       => $item->meta_title,
            'meta_description' => $item->meta_description,
            'is_featured'      => (bool) $item->is_featured,
            'status'           => in_array($item->status, ['draft', 'scheduled', 'published'], true)
                ? $item->status
                : ($item->status === 'archived' ? 'draft' : 'published'),
            'published_at'     => $item->published_at?->timezone(Setting::timezone())->format('Y-m-d\TH:i') ?? '',
            'status_checking'  => $item->status_checking ?? 'active',
            'created_at'       => $item->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at'       => $item->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}
