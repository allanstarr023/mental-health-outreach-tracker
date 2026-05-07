<?php

declare(strict_types=1);

function moht_auth_routes(): array
{
    return [
        [
            'method' => 'POST',
            'path' => '/api/auth/register',
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_auth_register(is_array($body) ? $body : []);
            },
            'status' => 201,
        ],
        [
            'method' => 'POST',
            'path' => '/api/auth/login',
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_auth_login(is_array($body) ? $body : []);
            },
            'status' => 200,
        ],
        [
            'method' => 'GET',
            'path' => '/api/auth/me',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return ['user' => moht_current_user()];
            },
            'status' => 200,
        ],
    ];
}

