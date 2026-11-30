<?php

declare(strict_types=1);

namespace App\Controllers;

final class IndexController extends AbstractController
{
    public function indexAction(): void
    {
    }

    public function internalErrorAction(): void
    {
        $this->view->disable();
        $this->response->setStatusCode(500);
    }

    public function notFoundAction(): void
    {
        $this->view->disable();
        $this->response->setStatusCode(404);
    }

    public function productsAction(): void
    {
    }
}
