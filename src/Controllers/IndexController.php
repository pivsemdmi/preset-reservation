<?php

declare(strict_types=1);

namespace App\Controllers;

use Phalcon\Mvc\Controller;

final class IndexController extends Controller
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
