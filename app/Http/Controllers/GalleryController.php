<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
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

    /**
     * Every uploaded file becomes its own gallery row, so images and
     * videos can be mixed and uploaded in one go. A YouTube link adds
     * one more (video) row.
     */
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

        $files   = array_values($request->file('files', []) ?? []);
        $youtube = $request->filled('youtube_url') ? trim($request->youtube_url) : null;
        $total   = count($files) + ($youtube ? 1 : 0);
        $n       = 0;

        foreach ($files as $file) {
            $this->makeEntry($request, $this->resolveTitle($request->title, $file->getClientOriginalName(), $n++, $total), $file, null);
        }

        if ($youtube) {
            $this->makeEntry($request, $this->resolveTitle($request->title, 'YouTube video', $n++, $total), null, $youtube);
        }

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
            'thumbnail'       => self::THUMB_RULE,
        ], [
            'youtube_url.regex' => __('ui.gallery.invalid_youtube'),
        ]);

        $hasFile    = $request->hasFile('file') || filled($gallery->file);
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

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $gallery->clearMediaCollection('file');
            $this->attachFile($gallery, $file);
            $gallery->type = $this->typeOf($file);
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

    private function makeEntry(Request $request, string $title, ?UploadedFile $file, ?string $youtube): void
    {
        $gallery = new Gallery([
            'title'           => $title,
            'album'           => $request->album ?: null,
            'caption'         => $request->caption ?: null,
            'status_checking' => $request->input('status_checking', 'active'),
            'youtube_url'     => $youtube,
        ]);
        $gallery->type = $file ? $this->typeOf($file) : 'video';
        $gallery->save();

        if ($file) {
            $this->attachFile($gallery, $file);
        }

        if ($gallery->type === 'video' && $request->hasFile('thumbnail')) {
            $this->attachThumbnail($gallery, $request->file('thumbnail'));
        }

        $gallery->saveQuietly();
    }

    private function attachFile(Gallery $gallery, UploadedFile $file): void
    {
        // preservingOriginal: the same request file may be reused for several rows
        $media = $gallery->addMedia($file)->preservingOriginal()->toMediaCollection('file');
        $gallery->file = route('media.show', ['media' => $media->id]);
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

    private function resolveTitle(?string $title, string $fallbackName, int $index, int $total): string
    {
        $base = trim((string) $title);

        if ($base === '') {
            return pathinfo($fallbackName, PATHINFO_FILENAME) ?: $fallbackName;
        }

        return $total > 1 ? "{$base} " . ($index + 1) : $base;
    }

    private function format(Gallery $item): array
    {
        return [
            'id'              => $item->id,
            'type'            => $item->type,
            'title'           => $item->title,
            'album'           => $item->album,
            'file'            => $item->file,
            'youtube_url'     => $item->youtube_url,
            'youtube_id'      => $item->youtube_id,
            'thumbnail'       => $item->thumbnail,
            'preview'         => $item->preview_url,
            'caption'         => $item->caption,
            'status_checking' => $item->status_checking ?? 'active',
            'created_at'      => $item->created_at?->format('Y-m-d H:i') ?? '',
        ];
    }
}