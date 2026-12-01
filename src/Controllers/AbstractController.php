<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\Controllers\PageOutOfRange;
use App\Plugins\AuthenticationPlugin;
use CuyZ\Valinor\Mapper\TreeMapper;
use Phalcon\Contracts\Paginator\Repository;
use Phalcon\Mvc\Controller;
use Phalcon\Mvc\Model\ResultsetInterface;
use Phalcon\Mvc\ModelInterface;
use Phalcon\Paginator\Adapter\Model as ModelPaginator;

/**
 * @property AuthenticationPlugin $authentication
 * @property TreeMapper           $mapper
 */
abstract class AbstractController extends Controller
{
    /**
     * @return list<array<string, mixed>>
     */
    protected function extractPaginateItems(Repository $paginate): array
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

    /**
     * @return false|positive-int
     */
    protected function filterModelId(mixed $value): false | int
    {
        if (!is_int($value) && !is_string($value)) {
            return false;
        }

        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }

    /**
     * @template T of ModelInterface
     * @param  (array<string, mixed>&array{
     *     model: class-string<T>,
     *     page:  positive-int,
     *     limit: positive-int,
     * }) $config
     * @throws PageOutOfRange
     */
    protected function paginateModel(array $config): Repository
    {
        // The offset and the next page number must be in the PHP integer range.
        // If page * limit >= PHP_INT_MAX, throw PageOutOfRange.
        if ($config['page'] > intdiv(PHP_INT_MAX - 1, $config['limit'])) {
            throw PageOutOfRange::forPage($config['page']);
        }

        $paginator = new ModelPaginator($config);

        // Use one transaction so the count and page queries see the same snapshot.
        $paginate = $this->transaction(fn () => $paginator->paginate());

        // Reject requests beyond the last page, except for page 1.
        if ($config['page'] > 1 && $config['page'] > $paginate->getLast()) {
            throw PageOutOfRange::forPage($config['page']);
        }

        return $paginate;
    }

    /**
     * @template T of mixed
     * @param-immediately-invoked-callable $callback
     * @param  (callable(): T) $callback
     * @return T
     */
    protected function transaction(callable $callback): mixed
    {
        $this->db->begin();

        try {
            $result = $callback();

            $this->db->commit();
        } finally {
            if ($this->db->isUnderTransaction()) {
                $this->db->rollback();
            }
        }

        return $result;
    }
}
