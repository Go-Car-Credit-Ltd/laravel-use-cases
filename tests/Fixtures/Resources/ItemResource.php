<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps whatever it is given under "item", so a test can tell one Resource around a whole list
 * apart from one Resource per list entry.
 */
class ItemResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array{item: mixed}
     */
    public function toArray($request): array
    {
        return ['item' => $this->resource];
    }
}
