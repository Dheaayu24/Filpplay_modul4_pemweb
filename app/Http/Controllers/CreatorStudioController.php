<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CreatorStudioController extends Controller
{
    public function __construct(private readonly MediaService $mediaService)
    {
    }

    /**
     * List media items in Creator Studio.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = $this->mediaService->list($request, ['creator', 'users']);

        return MediaResource::collection($media);
    }

    /**
     * Create a new media item (with optional thumbnail upload) as a creator.
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = $this->mediaService->create(
            $request->validated(),
            $request->file('thumbnail'),
            $request->user()?->id
        );
        $media->load(['creator', 'users'])->loadCount('users');

        return (new MediaResource($media))
            ->additional(['message' => 'Konten berhasil dibuat di Creator Studio'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single media item in Creator Studio.
     */
    public function show(Media $media): MediaResource
    {
        $media->load(['creator', 'users'])->loadCount('users');

        return new MediaResource($media);
    }

    /**
     * Update a media item and replace its thumbnail if a new image is uploaded.
     */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $updated = $this->mediaService->update(
            $media,
            $request->validated(),
            $request->file('thumbnail')
        );
        $updated->load(['creator', 'users'])->loadCount('users');

        return (new MediaResource($updated))
            ->additional(['message' => 'Konten berhasil diperbarui di Creator Studio']);
    }

    /**
     * Delete a media item and clean up its thumbnail from public storage.
     */
    public function destroy(Media $media): JsonResponse
    {
        $this->mediaService->delete($media);

        return response()->json([
            'message' => 'Konten berhasil dihapus dari Creator Studio',
        ]);
    }
}
