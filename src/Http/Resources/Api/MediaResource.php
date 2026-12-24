<?php

namespace Minio\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Minio\Models\Media;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->altText(),
            'url' => $this->url(),
            'variants' => collect((array) $this->variants)->keys()->mapWithKeys(fn (string $name) => [$name => $this->url($name)])->all(),
            'focal_point' => $this->focal_x !== null ? ['x' => $this->focal_x, 'y' => $this->focal_y] : null,
        ];
    }
}
