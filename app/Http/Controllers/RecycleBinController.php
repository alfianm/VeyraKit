<?php

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RecycleBinController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('recycle-bin/index', [
            'users' => User::onlyTrashed()
                ->latest('deleted_at')
                ->limit(20)
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'deleted_at' => $user->deleted_at?->toISOString(),
                ])
                ->values(),
            'media' => MediaAsset::onlyTrashed()
                ->latest('deleted_at')
                ->limit(20)
                ->get()
                ->map(fn (MediaAsset $asset): array => [
                    'id' => $asset->id,
                    'original_filename' => $asset->original_filename,
                    'mime_type' => $asset->mime_type,
                    'size' => $asset->size,
                    'kind' => $asset->kind(),
                    'deleted_at' => $asset->deleted_at?->toISOString(),
                ])
                ->values(),
            'stats' => [
                'users' => User::onlyTrashed()->count(),
                'media' => MediaAsset::onlyTrashed()->count(),
            ],
        ]);
    }

    public function restoreUser(Request $request, int $user): RedirectResponse
    {
        $deletedUser = User::onlyTrashed()->findOrFail($user);
        $deletedUser->restore();

        ActivityLogger::log('recycle bin', 'restored', sprintf('Restored user %s.', $deletedUser->email), $deletedUser, [], $request->user(), $deletedUser->email);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('User restored.')]);

        return to_route('recycle-bin.index');
    }

    public function forceDeleteUser(Request $request, int $user): RedirectResponse
    {
        $deletedUser = User::onlyTrashed()->findOrFail($user);
        $label = $deletedUser->email;
        $deletedUser->forceDelete();

        ActivityLogger::log('recycle bin', 'purged', sprintf('Permanently deleted user %s.', $label), $label, [], $request->user(), $label);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('User permanently deleted.')]);

        return to_route('recycle-bin.index');
    }

    public function restoreMedia(Request $request, int $media): RedirectResponse
    {
        $asset = MediaAsset::onlyTrashed()->findOrFail($media);
        $asset->restore();

        ActivityLogger::log('recycle bin', 'restored', sprintf('Restored media asset %s.', $asset->original_filename), $asset, [], $request->user(), $asset->original_filename);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Media asset restored.')]);

        return to_route('recycle-bin.index');
    }

    public function forceDeleteMedia(Request $request, int $media): RedirectResponse
    {
        $asset = MediaAsset::onlyTrashed()->findOrFail($media);
        $label = $asset->original_filename;

        Storage::disk($asset->disk)->delete($asset->path);
        $asset->forceDelete();

        ActivityLogger::log('recycle bin', 'purged', sprintf('Permanently deleted media asset %s.', $label), $label, [], $request->user(), $label);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Media asset permanently deleted.')]);

        return to_route('recycle-bin.index');
    }
}
