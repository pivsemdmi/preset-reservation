<?php

declare(strict_types=1);

namespace App\Plugins;

use Phalcon\Events\Event;
use Phalcon\Mvc\Dispatcher;

final class ErrorPlugin
{
    private const string ERROR_ACTION = 'internalError';

    private const string ERROR_CONTROLLER = 'index';

    public function beforeException(
        Event $event,
        Dispatcher $dispatcher,
        \Exception $exception,
    ): bool {
        error_log((string) $exception);

        if ($this->isErrorAction($dispatcher)) {
            return true;
        }

        $dispatcher->forward([
            'namespace'  => $dispatcher->getNamespaceName(),
            'controller' => self::ERROR_CONTROLLER,
            'action'     => self::ERROR_ACTION,
            'params'     => [],
        ]);

        return false;
    }

    public function isErrorAction(Dispatcher $dispatcher): bool
    {
        return $dispatcher->getControllerName() === self::ERROR_CONTROLLER
            && $dispatcher->getActionName() === self::ERROR_ACTION;
    }
}
