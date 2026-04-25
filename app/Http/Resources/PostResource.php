<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'title' => $this->title,
        'body' => $this->body,
        'picture' => $this->picture ? config('app.url') . '/storage/'. $this->picture : null,
        'author' => new AuthorResource($this->author),
        'created_at' => $this->created_at->format('d-m-Y')
    ];
}
}
