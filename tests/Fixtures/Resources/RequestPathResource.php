<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Reports the path of the request it was shaped with, so a test can tell which request that was.
 */
class RequestPathResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array{path: string}
     */
    public function toArray($request): array
    {
        return ['path' => $request->path()];
    }
}
