<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PassThroughResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<array-key, mixed>
     */
    public function toArray($request): array
    {
        return is_array($this->resource) ? $this->resource : [];
    }
}
