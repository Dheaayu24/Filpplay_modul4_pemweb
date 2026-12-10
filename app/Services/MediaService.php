<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaService
{
    /**
     * Retrieve a paginated list of media with optional title and type filters.
     */
    public function list(Request $request, array $relations = ['users']): LengthAwarePaginator
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        return Media::query()
            ->with($relations)
            ->withCount('users')
            ->search($request->query('title'))
            ->filterType($request->query('type'))
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * Create a media record and optionally store its thumbnail on the public disk.
     */
    public function create(array $data, ?UploadedFile $thumbnail = null, ?int $creatorId = null): Media
    {
        unset($data['thumbnail']);

        if (($data['type'] ?? null) === 'anime') {
            $data['country'] = null;
        }

        if ($creatorId !== null) {
            $data['creator_id'] = $creatorId;
        }

        if ($thumbnail !== null) {
            $data['thumbnail'] = $this->storeThumbnail($thumbnail);
        }

        return Media::create($data);
    }

    /**
     * Update a media record, replacing and deleting any previous thumbnail if a new one is uploaded.
     */
    public function update(Media $media, array $data, ?UploadedFile $thumbnail = null): Media
    {
        unset($data['thumbnail']);

        if (($data['type'] ?? $media->type) === 'anime') {
            $data['country'] = null;
        }

        if ($thumbnail !== null) {
            $oldThumbnail = $media->thumbnail;
            $data['thumbnail'] = $this->storeThumbnail($thumbnail);
            $this->deleteThumbnail($oldThumbnail);
        }

        $media->update($data);

        return $media;
    }

    /**
     * Delete a media record along with its thumbnail file on the public disk.
     */
    public function delete(Media $media): void
    {
        $this->deleteThumbnail($media->thumbnail);
        $media->delete();
    }

    /**
     * Store an uploaded thumbnail in the public disk under thumbnails/.
     */
    private function storeThumbnail(UploadedFile $thumbnail): string
    {
        return $thumbnail->store('thumbnails', 'public');
    }

    /**
     * Remove a stored thumbnail file from the public disk if it exists.
     */
    private function deleteThumbnail(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
