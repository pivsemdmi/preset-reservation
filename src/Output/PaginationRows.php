<?php

declare(strict_types=1);

namespace App\Output;

use Phalcon\Contracts\Paginator\Repository;
use Phalcon\Mvc\Model\ResultsetInterface;

final class PaginationRows
{
    /**
     * @return list<array<array-key, mixed>>
     */
    public static function fromRepository(Repository $paginate): array
    {
        $items = $paginate->getItems();

        $items = match (true) {
            $items instanceof ResultsetInterface => $items->toArray(),
            is_array($items)                     => $items,
            default                              => throw new \LogicException(
                'Expected a result set or an empty array.',
            ),
        };

        if (!array_is_list($items)) {
            throw new \LogicException('Expected a list of rows.');
        }

        $rows = [];

        foreach ($items as $row) {
            if (!is_array($row)) {
                throw new \LogicException('Expected a pagination row.');
            }

            $rows[] = $row;
        }

        return $rows;
    }
}
