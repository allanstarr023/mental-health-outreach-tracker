<?php

declare(strict_types=1);

function moht_visit_routes(): array
{
    return [
        [
            'method' => 'GET',
            'path' => '/api/visits',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_visits_list($query);
            },
            'status' => 200,
        ],
        [
            'method' => 'POST',
            'path' => '/api/visits',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_visits_create(is_array($body) ? $body : []);
            },
            'status' => 201,
        ],
        [
            'method' => 'GET',
            'path' => '/api/visits/:id',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_visits_get((int)($params['id'] ?? 0));
            },
            'status' => 200,
        ],
        [
            'method' => 'GET',
            'path' => '/api/visits/patient/:patientId',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_visits_list_for_patient((int)($params['patientId'] ?? 0), $query);
            },
            'status' => 200,
        ],
    ];
}

