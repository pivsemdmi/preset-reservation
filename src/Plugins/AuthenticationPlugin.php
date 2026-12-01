<?php

declare(strict_types=1);

namespace App\Plugins;

use Phalcon\Di\Injectable;

final class AuthenticationPlugin extends Injectable
{
    public function __construct(
        private readonly string $clientToken,
        private readonly string $managerToken,
    ) {
    }

    public function hasManagerRole(): bool
    {
        $token = $this->getBearerToken();

        return $token !== null
            && hash_equals($this->managerToken, $token);
    }

    public function isAuthenticated(): bool
    {
        $token = $this->getBearerToken();

        if ($token === null) {
            return false;
        }

        return hash_equals($this->clientToken, $token)
            || hash_equals($this->managerToken, $token);
    }

    /**
     * @return non-empty-string|null
     */
    private function getBearerToken(): ?string
    {
        $authorization = $this->request->getHeader('Authorization');

        if (strncasecmp($authorization, 'Bearer ', 7) !== 0) {
            return null;
        }

        $token = ltrim(substr($authorization, 7), ' ');

        if ($token === '') {
            return null;
        }

        return $token;
    }
}
