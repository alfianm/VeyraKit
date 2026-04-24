<?php

namespace App\Http\Controllers;

use App\Http\Requests\Media\StoreMediaAssetRequest;
use App\Models\MediaAsset;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MediaAssetController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $type = trim((string) $request->string('type'));

        $query = MediaAsset::query()
            ->with('uploader')
            ->latest()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('filename', 'like', "%{$search}%")
                        ->orWhere('original_filename', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', fn ($query) => $query->forType($type));

        $assets = $query
            ->paginate(12)
            ->withQueryString()
            ->through(fn (MediaAsset $asset): array => [
                'id' => $asset->id,
                'filename' => $asset->filename,
                'original_filename' => $asset->original_filename,
                'mime_type' => $asset->mime_type,
                'extension' => $asset->extension,
                'size' => $asset->size,
                'kind' => $asset->kind(),
                'url' => $asset->url(),
                'path' => $asset->path,
                'uploader' => $asset->uploader ? [
                    'name' => $asset->uploader->name,
                    'email' => $asset->uploader->email,
                ] : null,
                'created_at' => $asset->created_at?->toISOString(),
            ]);

        return Inertia::render('media/index', [
            'filters' => [
                'search' => $search,
                'type' => $type,
            ],
            'stats' => [
                'total' => MediaAsset::query()->count(),
                'images' => MediaAsset::query()->forType('image')->count(),
                'documents' => MediaAsset::query()->forType('document')->count(),
                'storage_used' => (int) MediaAsset::query()->sum('size'),
            ],
            'assets' => $assets,
        ]);
    }

    public function store(StoreMediaAssetRequest $request): RedirectResponse
    {
        $uploadedFile = $request->file('file');
        $path = $uploadedFile->store('media-library/'.now()->format('Y/m'), 'public');

        $asset = MediaAsset::query()->create([
            'disk' => 'public',
            'path' => $path,
            'filename' => pathinfo($path, PATHINFO_FILENAME),
            'original_filename' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $uploadedFile->getMimeType(),
            'extension' => $uploadedFile->getClientOriginalExtension(),
            'size' => $uploadedFile->getSize(),
            'uploaded_by' => $request->user()?->id,
        ]);

        ActivityLogger::log(
            'media library',
            'uploaded',
            sprintf('Uploaded media asset %s.', $asset->original_filename),
            $asset,
            [
                'disk' => $asset->disk,
                'path' => $asset->path,
                'size' => $asset->size,
            ],
            $request->user(),
            $asset->original_filename,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Asset uploaded.')]);

        return to_route('media.index');
    }

    public function destroy(Request $request, MediaAsset $media): RedirectResponse
    {
        ActivityLogger::log(
            'media library',
            'deleted',
            sprintf('Deleted media asset %s.', $media->original_filename),
            $media,
            [
                'disk' => $media->disk,
                'path' => $media->path,
                'size' => $media->size,
            ],
            $request->user(),
            $media->original_filename,
        );

        $media->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Asset archived.')]);

        return to_route('media.index');
    }
}
