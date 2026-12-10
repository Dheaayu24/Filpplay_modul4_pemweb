<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $mediaService)
    {
    }

    /**
     * Display a paginated listing of media, with optional title and type filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = $this->mediaService->list($request, ['creator', 'users']);

        return MediaResource::collection($media);
    }

    /**
     * Store a newly created media item in storage.
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = $this->mediaService->create(
            $request->validated(),
            $request->file('thumbnail'),
            $request->user()?->id
        );

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified media item along with users who saved it.
     */
    public function show(Media $media): MediaResource
    {
        $media->load(['creator', 'users'])->loadCount('users');

        return new MediaResource($media);
    }

    /**
     * Update the specified media item in storage.
     */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $updated = $this->mediaService->update(
            $media,
            $request->validated(),
            $request->file('thumbnail')
        );
        $updated->load(['creator', 'users'])->loadCount('users');

        return new MediaResource($updated);
    }

    /**
     * Remove the specified media item from storage.
     */
    public function destroy(Media $media): JsonResponse
    {
        $this->mediaService->delete($media);

        return response()->json([
            'message' => 'Media berhasil dihapus',
        ]);
    }
}
