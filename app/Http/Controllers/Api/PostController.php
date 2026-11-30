<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PostController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PostResource::collection(
            $request->user()->posts()->latest()->paginate(15)
        );
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $request->user()->posts()->create($request->validated());

        return (new PostResource($post->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, Post $post): PostResource
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        return new PostResource($post);
    }

    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        $post->update($request->validated());

        return new PostResource($post->refresh());
    }

    public function destroy(Request $request, Post $post): Response
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        $post->delete();

        return response()->noContent();
    }
}
