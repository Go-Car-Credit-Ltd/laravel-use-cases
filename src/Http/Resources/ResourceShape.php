<?php

namespace Ylsalame\LaravelUseCases\Http\Resources;

/**
 * How a UseCase's result becomes output. Each UseCase that shapes its result declares one in
 * RESOURCE_SHAPE; nothing is worked out from the result's runtime type.
 */
enum ResourceShape
{
    /** The whole result goes into one RESOURCE instance. */
    case Single;

    /** The result must be iterable (and not a paginator): one RESOURCE per entry. */
    case Collection;

    /**
     * The result must be an Illuminate\Pagination\LengthAwarePaginator: its page data is kept,
     * and each item on the page goes into one RESOURCE instance.
     */
    case Paginated;

    /**
     * No output: the shaped result is null, which the default success handler sends as an empty
     * JSON object ({}). RESOURCE must not be declared.
     */
    case None;
}
