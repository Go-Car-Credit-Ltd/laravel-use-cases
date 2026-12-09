<?php

namespace Ylsalame\LaravelUseCases\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use LogicException;

/**
 * Turns a UseCase result into output exactly as the UseCase's RESOURCE_SHAPE declares. Used by
 * BaseController for endpoints and by BaseUseCase::handle() for direct calls, so both give the
 * same output for the same UseCase.
 */
final class ResourceShaper
{
    /** The key under which LengthAwarePaginator::toArray() puts the page's items. */
    private const string PAGINATOR_ITEMS_KEY = 'data';

    /**
     * Checks that RESOURCE_SHAPE is declared and agrees with RESOURCE, and returns it. Call it
     * before the UseCase executes, so a declaration mistake can't surface after a commit.
     *
     * @param  class-string  $useCaseClass
     * @param  class-string<JsonResource>|null  $resourceClass
     */
    public static function declaredShape(string $useCaseClass, ?ResourceShape $shape, ?string $resourceClass): ResourceShape
    {
        if ($shape === null) {
            throw new LogicException($useCaseClass . ' declares no RESOURCE_SHAPE.');
        }

        if ($shape === ResourceShape::None && $resourceClass !== null) {
            throw new LogicException($useCaseClass . ' declares RESOURCE_SHAPE None, so it must not declare a RESOURCE.');
        }

        if ($shape !== ResourceShape::None && $resourceClass === null) {
            throw new LogicException($useCaseClass . ' declares RESOURCE_SHAPE ' . $shape->name . ' but no RESOURCE.');
        }

        return $shape;
    }

    /**
     * Shapes the result into its array form, or null for ResourceShape::None. Checks the
     * declarations again first, so it is safe to call on its own.
     *
     * @param  class-string  $useCaseClass
     * @param  class-string<JsonResource>|null  $resourceClass
     * @return array<array-key, mixed>|null
     */
    public static function shape(
        string $useCaseClass,
        ?ResourceShape $declaredShape,
        ?string $resourceClass,
        mixed $result,
        Request $request,
    ): ?array {
        $shape = self::declaredShape($useCaseClass, $declaredShape, $resourceClass);

        if ($shape === ResourceShape::None || $resourceClass === null) {
            return null;
        }

        return match ($shape) {
            ResourceShape::Single => (new $resourceClass($result))->resolve($request),
            ResourceShape::Collection => self::collection($useCaseClass, $resourceClass, $result, $request),
            ResourceShape::Paginated => self::paginated($useCaseClass, $resourceClass, $result, $request),
        };
    }

    /**
     * @param  class-string  $useCaseClass
     * @param  class-string<JsonResource>  $resourceClass
     * @return array<array-key, mixed>
     */
    private static function collection(string $useCaseClass, string $resourceClass, mixed $result, Request $request): array
    {
        if ($result instanceof AbstractPaginator) {
            throw new LogicException(
                $useCaseClass . ' declares RESOURCE_SHAPE Collection but returned a paginator; declare Paginated.'
            );
        }

        if (! is_iterable($result)) {
            throw new LogicException(
                $useCaseClass . ' declares RESOURCE_SHAPE Collection but returned ' . get_debug_type($result) . '.'
            );
        }

        return $resourceClass::collection($result)->resolve($request);
    }

    /**
     * @param  class-string  $useCaseClass
     * @param  class-string<JsonResource>  $resourceClass
     * @return array<array-key, mixed>
     */
    private static function paginated(string $useCaseClass, string $resourceClass, mixed $result, Request $request): array
    {
        if (! $result instanceof LengthAwarePaginator) {
            throw new LogicException(
                $useCaseClass . ' declares RESOURCE_SHAPE Paginated but returned ' . get_debug_type($result) . '.'
            );
        }

        $page = $result->toArray();

        $items = [];
        foreach ($result->items() as $item) {
            $items[] = (new $resourceClass($item))->resolve($request);
        }
        $page[self::PAGINATOR_ITEMS_KEY] = $items;

        return $page;
    }
}
