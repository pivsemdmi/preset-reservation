<?php

declare(strict_types=1);

namespace App\Output;

use Phalcon\Contracts\Paginator\Repository;
use Phalcon\Mvc\Model\ResultsetInterface;

final class PaginationRows
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function fromRepository(Repository $paginate): array
    {
        $items = $paginate->getItems();

        /** @var list<array<string, mixed>> */
        return match (true) {
            $items instanceof ResultsetInterface => $items->toArray(),
            is_array($items)                     => $items,
            default                              => throw new \LogicException(
                'Expected a result set or an empty array.',
            ),
        };
    }
}
