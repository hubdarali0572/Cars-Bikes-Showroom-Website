<?php

namespace App\Http\Controllers;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    public function show(Media $media, ?string $conversion = null): BinaryFileResponse
    {
        $allowedTypes = [
            'user',
            'brand',
            'category',
            'service',
            'client',
            'team',
            'vehicle_model',
            'vehicle',
            'gallery',
        ];

        abort_unless(in_array($media->model_type, $allowedTypes, true), 404);

        if ($conversion) {
            if ($media->hasGeneratedConversion($conversion) && is_file($media->getPath($conversion))) {
                return response()->file($media->getPath($conversion), [
                    'Cache-Control' => 'private, max-age=604800',
                ]);
            }

            abort(404);
        }

        abort_unless(is_file($media->getPath()), 404);

        return response()->file($media->getPath(), [
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }
}
