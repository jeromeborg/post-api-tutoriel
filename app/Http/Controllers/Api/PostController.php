<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PostStoreRequest;
use App\Http\Requests\PostUpdateRequest;
use App\Http\Resources\PostResource;
use App\Models\Author;
use App\Models\Post;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $posts = Post::with('author')->paginate();

        return $posts->toResourceCollection();
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id)
    {
        $post = Post::with('author')->findOrFail($id);

        return $post
            ->toResource()
            ->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PostStoreRequest $request)
    {
        $inputs = $request->safe()->except('picture');
        $post = Post::create($inputs);

        // => service
        if ($request->hasFile('picture')) {
            $file = $request->file('picture');

            $name = $post->id;
            $extension = $file->getClientOriginalExtension();
            $fileName = $name . '.' . $extension;
            $request->file('picture')->storeAs(
                '',
                $fileName,
                'public'
            );

            $post->picture = $fileName;
            $post->save();
        }

        return $post
            ->toResource()
            ->response();
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(PostUpdateRequest $request, int $id)
    {
        $post = Post::findOrFail($id);

        $inputs = $request->safe()->except('picture');
        $post->update($inputs);

        // => service
        if ($request->hasFile('picture')) {
            if ($post->picture && Storage::exists($post->picture)) {
                Storage::delete($post->picture);
            }
            $file = $request->file('picture');

            $name = $post->id;
            $extension = $file->getClientOriginalExtension();
            $fileName = $name . '.' . $extension;
            $request->file('picture')->storeAs(
                '',
                $fileName,
                'public'
            );

            $post->picture = $fileName;
            $post->save();
        }

        return $post
            ->toResource()
            ->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        $post = Post::findOrFail($id);
        if ($post->picture && Storage::exists($post->picture)) {
            Storage::delete($post->picture);
        }
        $post->delete();

         return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'Post deleted successfully',
        ]);
    }

    /**
     * Display a listing of the authorsresource.
     */
    public function authors()
    {
        $authors = Author::select(['id', 'name'])->get();

        return $authors;
    }
}
