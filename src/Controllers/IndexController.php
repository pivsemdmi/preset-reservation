<?php

declare(strict_types=1);

namespace App\Controllers;

final class IndexController extends AbstractController
{
    public function indexAction(): void
    {
    }

    public function notFoundAction(): void
    {
        $this->view->disable();
        $this->response->setStatusCode(404);
    }
}
