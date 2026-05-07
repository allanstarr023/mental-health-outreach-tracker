<?php

declare(strict_types=1);

function moht_patient_routes(): array
{
    return [
        [
            'method' => 'GET',
            'path' => '/api/patients',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_patients_list($query);
            },
            'status' => 200,
        ],
        [
            'method' => 'POST',
            'path' => '/api/patients',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_patients_create(is_array($body) ? $body : []);
            },
            'status' => 201,
        ],
        [
            'method' => 'GET',
            'path' => '/api/patients/:id',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_patients_get((int)($params['id'] ?? 0));
            },
            'status' => 200,
        ],
        [
            'method' => 'PUT',
            'path' => '/api/patients/:id',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_patients_update((int)($params['id'] ?? 0), is_array($body) ? $body : []);
            },
            'status' => 200,
        ],
        [
            'method' => 'DELETE',
            'path' => '/api/patients/:id',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_patients_delete((int)($params['id'] ?? 0));
            },
            'status' => 200,
        ],
    ];
}

