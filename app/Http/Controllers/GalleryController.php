<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Gallery;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class GalleryController extends Controller implements HasMiddleware
{
    /** Image or video, max 200 MB each (also check php.ini upload_max_filesize / post_max_size). */
    private const MEDIA_RULE = 'file|mimes:jpg,jpeg,png,gif,webp,avif,bmp,mp4,webm,mov,mkv,avi|max:204800';

    private const THUMB_RULE = 'nullable|file|mimes:jpg,jpeg,png,gif,webp,avif|max:10240';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_GALLERY, only: ['index']),
            new Middleware('permission:' . Permissions::CREATE_GALLERY, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_GALLERY, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_GALLERY, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_GALLERY);

        $items = Gallery::query()
            ->when($request->filled('title'), fn($q) => $q->where('title', 'like', "%{$request->title}%"))
            ->when($request->filled('album'), fn($q) => $q->where('album', $request->album))
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->type))
            ->when($request->filled('status'), fn($q) => $q->where('status_checking', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn($item) => $this->format($item));

        return Inertia::render('Galleries/Index', [
            'items'   => $items,
            'albums'  => $this->albums(),
            'filters' => [
                'title'  => $request->input('title', ''),
                'album'  => $request->input('album', ''),
                'type'   => $request->input('type', ''),
                'status' => $request->input('status', ''),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_GALLERY);

        return Inertia::render('Galleries/Create', [
            'albums' => $this->albums(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_GALLERY);

        $request->validate([
            'title'           => 'nullable|string|max:255',
            'album'           => 'nullable|string|max:255',
            'caption'         => 'nullable|string',
            'status_checking' => 'nullable|in:active,inactive',
            'youtube_url'     => ['nullable', 'required_without:files', 'string', 'max:255', 'regex:' . Gallery::YOUTUBE_PATTERN],
            'files'           => 'required_without:youtube_url|array',
            'files.*'         => self::MEDIA_RULE,
            'thumbnail'       => self::THUMB_RULE,
        ], [
            'youtube_url.regex' => __('ui.gallery.invalid_youtube'),
        ]);

        $files = array_values($request->file('files', []) ?? []);
        $youtube = $request->filled('youtube_url') ? trim($request->youtube_url) : null;

        $gallery = new Gallery([
            'title' => $this->resolveTitle($request->title, $files[0] ?? null, $youtube),
            'album' => $request->album ?: null,
            'caption' => $request->caption ?: null,
            'status_checking' => $request->input('status_checking', 'active'),
            'youtube_url' => $youtube,
            'type' => isset($files[0]) ? $this->typeOf($files[0]) : 'video',
        ]);
        $gallery->save();

        foreach ($files as $file) {
            $this->attachFile($gallery, $file);
        }

        $hasVideo = $youtube !== null || collect($files)->contains(
            fn (UploadedFile $file) => $this->typeOf($file) === 'video'
        );
        if ($hasVideo && $request->hasFile('thumbnail')) {
            $this->attachThumbnail($gallery, $request->file('thumbnail'));
        }

        $gallery->saveQuietly();

        return redirect()->route('galleries.index')->with('success', __('ui.flash.gallery_created'));
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_GALLERY);

        return Inertia::render('Galleries/Edit', [
            'gallery' => $this->format(Gallery::findOrFail($id)),
            'albums'  => $this->albums(),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_GALLERY);

        $gallery = Gallery::findOrFail($id);

        $request->validate([
            'title'           => 'nullable|string|max:255',
            'album'           => 'nullable|string|max:255',
            'caption'         => 'nullable|string',
            'status_checking' => 'nullable|in:active,inactive',
            'youtube_url'     => ['nullable', 'string', 'max:255', 'regex:' . Gallery::YOUTUBE_PATTERN],
            'file'            => 'nullable|' . self::MEDIA_RULE,
            'files'           => 'sometimes|array',
            'files.*'         => self::MEDIA_RULE,
            'thumbnail'       => self::THUMB_RULE,
        ], [
            'youtube_url.regex' => __('ui.gallery.invalid_youtube'),
        ]);

        $files = array_values($request->file('files', []) ?? []);
        if ($request->hasFile('file')) {
            $files[] = $request->file('file');
        }

        $hasFile    = $files !== [] || filled($gallery->file);
        $hasYoutube = $request->filled('youtube_url');

        // a record must always keep either a file or a YouTube link
        if (! $hasFile && ! $hasYoutube) {
            throw ValidationException::withMessages([
                'file' => __('ui.gallery.file_or_youtube_required'),
            ]);
        }

        $gallery->title           = trim((string) $request->title) ?: $gallery->title;
        $gallery->album           = $request->album ?: null;
        $gallery->caption         = $request->caption ?: null;
        $gallery->status_checking = $request->input('status_checking', $gallery->status_checking);
        $gallery->youtube_url     = $hasYoutube ? trim($request->youtube_url) : null;

        if ($files !== []) {
            $gallery->clearMediaCollection('file');
            $gallery->file = null;
            foreach ($files as $file) {
                $this->attachFile($gallery, $file);
            }
            $gallery->type = $this->typeOf($files[0]);
        } elseif (! filled($gallery->file)) {
            $gallery->type = 'video'; // YouTube-only record
        }

        if ($request->hasFile('thumbnail')) {
            $gallery->clearMediaCollection('thumbnail');
            $this->attachThumbnail($gallery, $request->file('thumbnail'));
        }

        $gallery->save();

        return redirect()->route('galleries.index')->with('success', __('ui.flash.gallery_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_GALLERY);

        Gallery::findOrFail($id)->delete();

        return redirect()->route('galleries.index')->with('danger', __('ui.flash.gallery_deleted'));
    }

    // ---------------------------------------------------------------

    private function albums()
    {
        return Gallery::query()
            ->whereNotNull('album')
            ->where('album', '!=', '')
            ->distinct()
            ->orderBy('album')
            ->pluck('album');
    }

    private function attachFile(Gallery $gallery, UploadedFile $file): void
    {
        $media = $gallery->addMedia($file)->preservingOriginal()->toMediaCollection('file');
        if (! $gallery->file) {
            $gallery->file = route('media.show', ['media' => $media->id]);
        }
    }

    private function attachThumbnail(Gallery $gallery, UploadedFile $file): void
    {
        $media = $gallery->addMedia($file)->preservingOriginal()->toMediaCollection('thumbnail');
        $gallery->thumbnail = route('media.show', ['media' => $media->id]);
    }

    private function typeOf(UploadedFile $file): string
    {
        return str_starts_with((string) $file->getMimeType(), 'video/') ? 'video' : 'image';
    }

    private function resolveTitle(?string $title, ?UploadedFile $file, ?string $youtube): string
    {
        $base = trim((string) $title);

        if ($base !== '') {
            return $base;
        }

        $fallbackName = $file?->getClientOriginalName() ?? ($youtube ? 'YouTube video' : 'Gallery item');
        $fallbackTitle = pathinfo($fallbackName, PATHINFO_FILENAME) ?: $fallbackName;

        return Str::limit($fallbackTitle, 255, '');
    }

    private function format(Gallery $item): array
    {
        return [
            'id'              => $item->id,
            'type'            => $item->type,
            'title'           => $item->title,
            'album'           => $item->album,
            'file'            => $item->file,
            'files'           => $item->getMedia('file')
                ->map(fn ($media) => [
                    'id'        => $media->id,
                    'url'       => route('media.show', ['media' => $media->id]),
                    'file_name' => $media->file_name,
                    'type'      => str_starts_with((string) $media->mime_type, 'video/') ? 'video' : 'image',
                ])
                ->values()
                ->all(),
            'youtube_url'     => $item->youtube_url,
            'youtube_id'      => $item->youtube_id,
            'thumbnail'       => $item->thumbnail,
            'preview'         => $item->preview_url,
            'caption'         => $item->caption,
            'status_checking' => $item->status_checking ?? 'active',
            'created_at'      => $item->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}