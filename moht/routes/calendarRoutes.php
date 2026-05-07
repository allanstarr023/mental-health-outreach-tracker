<?php

declare(strict_types=1);

function moht_calendar_routes(): array
{
    return [
        [
            'method' => 'GET',
            'path' => '/api/calendar/month',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_calendar_month($query);
            },
            'status' => 200,
        ],
        [
            'method' => 'GET',
            'path' => '/api/calendar/day',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_calendar_day($query);
            },
            'status' => 200,
        ],
        [
            'method' => 'GET',
            'path' => '/api/calendar/upcoming',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_calendar_upcoming($query);
            },
            'status' => 200,
        ],
        [
            'method' => 'GET',
            'path' => '/api/calendar/overdue',
            'auth' => true,
            'handler' => function (array $params, array $query, ?array $body): array {
                return moht_calendar_overdue();
            },
            'status' => 200,
        ],
    ];
}

