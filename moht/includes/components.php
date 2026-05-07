<?php

declare(strict_types=1);

function moht_status_for_due_date(?string $dueYmd): string
{
    if (!$dueYmd) {
        return 'none';
    }
    $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    $tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');

    if ($dueYmd < $today) {
        return 'overdue';
    }
    if ($dueYmd === $today) {
        return 'due_today';
    }
    if ($dueYmd === $tomorrow) {
        return 'due_tomorrow';
    }
    return 'upcoming';
}

function moht_status_badge_html(string $status): string
{
    $map = [
        'overdue' => ['Overdue', 'badge-status-overdue'],
        'due_today' => ['Due Today', 'badge-status-today'],
        'due_tomorrow' => ['Due Tomorrow', 'badge-status-tomorrow'],
        'upcoming' => ['Upcoming', 'badge-status-upcoming'],
        'completed' => ['Completed', 'badge-status-completed'],
        'none' => ['No Due Date', 'badge-status-none'],
    ];
    $item = $map[$status] ?? ['Status', 'badge-status-none'];
    $label = $item[0];
    $class = $item[1];

    $textClass = $class === 'badge-status-tomorrow' ? 'text-dark' : 'text-white';
    if ($class === 'badge-status-none') {
        $textClass = 'text-dark';
    }
    return '<span class="badge ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . ' ' . $textClass . ' px-2 py-2 rounded-pill">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
}

function moht_render_flash_alerts(): void
{
    $success = moht_flash_get('success');
    $error = moht_flash_get('error');
    if ($success) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">'
            . htmlspecialchars($success, ENT_QUOTES, 'UTF-8')
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
    if ($error) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">'
            . htmlspecialchars($error, ENT_QUOTES, 'UTF-8')
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
}

function moht_patient_card_html(array $p, string $basePath): string
{
    $name = (string)($p['full_name'] ?? '');
    $file = (string)($p['file_number'] ?? '');
    $address = (string)($p['address'] ?? '');
    $due = isset($p['next_due_date']) ? (string)$p['next_due_date'] : null;
    $status = moht_status_for_due_date($due);

    $html = '<div class="card card-soft p-3 h-100">'
        . '<div class="d-flex justify-content-between gap-2">'
        . '<div>'
        . '<div class="fw-semibold">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</div>'
        . '<div class="small text-muted">File: ' . htmlspecialchars($file, ENT_QUOTES, 'UTF-8') . '</div>'
        . '</div>'
        . moht_status_badge_html($status)
        . '</div>';

    if ($address !== '') {
        $html .= '<div class="small text-muted mt-2">' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</div>';
    }

    $html .= '<div class="mt-2 d-flex justify-content-between align-items-center">'
        . '<div class="small"><span class="text-muted">Next Due:</span> ' . htmlspecialchars((string)($due ?? ''), ENT_QUOTES, 'UTF-8') . '</div>'
        . '</div>'
        . '<div class="mt-3 d-flex gap-2">'
        . '<a class="btn btn-sm btn-outline-secondary" href="' . htmlspecialchars($basePath . '/patients/profile.php?id=' . (int)($p['id'] ?? 0), ENT_QUOTES, 'UTF-8') . '">Profile</a>'
        . '<a class="btn btn-sm btn-outline-primary" href="' . htmlspecialchars($basePath . '/patients/edit.php?id=' . (int)($p['id'] ?? 0), ENT_QUOTES, 'UTF-8') . '">Edit</a>'
        . '</div>'
        . '</div>';

    return $html;
}

function moht_bottom_nav_html(string $basePath, string $active): string
{
    $items = [
        'calendar' => ['Calendar', $basePath . '/calendar/monthly.php'],
        'patients' => ['Patients', $basePath . '/patients/index.php'],
        'search' => ['Search', $basePath . '/search/index.php'],
    ];

    $html = '<nav class="moht-bottom-nav d-md-none"><div class="container-fluid"><div class="row g-0 text-center">';
    foreach ($items as $key => $it) {
        $isActive = $active === $key;
        $html .= '<div class="col"><a class="moht-bottom-link' . ($isActive ? ' active' : '') . '" href="' . htmlspecialchars($it[1], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($it[0], ENT_QUOTES, 'UTF-8') . '</a></div>';
    }
    $html .= '</div></div></nav>';
    return $html;
}

function moht_modal_html(string $id, string $title, string $bodyHtml, string $footerHtml = ''): string
{
    $safeId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $footer = $footerHtml !== '' ? '<div class="modal-footer">' . $footerHtml . '</div>' : '';

    return
        '<div class="modal fade" id="' . $safeId . '" tabindex="-1" aria-hidden="true">'
        . '<div class="modal-dialog modal-dialog-centered">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<h5 class="modal-title">' . $safeTitle . '</h5>'
        . '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>'
        . '</div>'
        . '<div class="modal-body">' . $bodyHtml . '</div>'
        . $footer
        . '</div></div></div>';
}

function moht_alert_banner_html(string $variant, string $message): string
{
    $variant = in_array($variant, ['success', 'danger', 'warning', 'info'], true) ? $variant : 'info';
    return '<div class="alert alert-' . htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') . ' mb-3" role="alert">'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        . '</div>';
}

function moht_dashboard_card_html(string $label, int $count, string $status, string $href, string $badgeText = ''): string
{
    $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $safeHref = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
    $badge = $badgeText !== '' ? htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8') : $safeLabel;

    return '<div class="card card-soft p-3 h-100 position-relative">'
        . '<div class="d-flex justify-content-between align-items-center">'
        . '<div>'
        . '<div class="text-muted">' . $safeLabel . '</div>'
        . '<div class="display-6 fw-bold">' . (int)$count . '</div>'
        . '</div>'
        . str_replace('px-2 py-2', 'px-3 py-2', moht_status_badge_html($status))
        . '</div>'
        . '<a class="stretched-link" href="' . $safeHref . '" aria-label="' . $badge . '"></a>'
        . '</div>';
}

function moht_patient_list_item_html(array $p, string $basePath, string $rightHtml = ''): string
{
    $name = (string)($p['full_name'] ?? '');
    $file = (string)($p['file_number'] ?? '');
    $due = isset($p['next_due_date']) ? (string)$p['next_due_date'] : null;
    $status = moht_status_for_due_date($due);
    $href = $basePath . '/patients/profile.php?id=' . (int)($p['id'] ?? 0);

    $right = $rightHtml !== '' ? $rightHtml : '<div class="d-flex align-items-center gap-2">'
        . '<span class="calendar-dot ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '"></span>'
        . '<span class="small text-muted">' . htmlspecialchars((string)($due ?? ''), ENT_QUOTES, 'UTF-8') . '</span>'
        . '</div>';

    return '<a class="list-group-item list-group-item-action" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">'
        . '<div class="d-flex justify-content-between align-items-start gap-2">'
        . '<div>'
        . '<div class="fw-semibold">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</div>'
        . '<div class="small text-muted">File: ' . htmlspecialchars($file, ENT_QUOTES, 'UTF-8') . '</div>'
        . '</div>'
        . $right
        . '</div>'
        . '</a>';
}

function moht_visit_card_html(array $v): string
{
    $visitDate = (string)($v['visit_date'] ?? '');
    $med = (string)($v['medication_administered'] ?? '');
    $freq = (string)($v['frequency'] ?? '');
    $nextDue = (string)($v['next_due_date'] ?? '');
    $notes = trim((string)($v['mental_state_notes'] ?? ''));
    $general = trim((string)($v['general_notes'] ?? ''));
    $combined = $notes !== '' && $general !== '' ? ($notes . "\n" . $general) : ($notes !== '' ? $notes : $general);

    $html = '<div class="card card-soft p-3">'
        . '<div class="d-flex justify-content-between gap-2">'
        . '<div class="fw-semibold">' . htmlspecialchars($visitDate, ENT_QUOTES, 'UTF-8') . '</div>'
        . '<div class="small text-muted">Next Due: ' . htmlspecialchars($nextDue, ENT_QUOTES, 'UTF-8') . '</div>'
        . '</div>'
        . '<div class="mt-1">' . htmlspecialchars($med, ENT_QUOTES, 'UTF-8') . '</div>'
        . '<div class="small text-muted">' . htmlspecialchars($freq, ENT_QUOTES, 'UTF-8') . '</div>';

    if ($combined !== '') {
        $html .= '<div class="small text-muted mt-2">' . nl2br(htmlspecialchars($combined, ENT_QUOTES, 'UTF-8')) . '</div>';
    }

    $html .= '</div>';
    return $html;
}

function moht_search_bar_html(string $action, string $query, string $placeholder = 'Search', string $label = 'Search'): string
{
    return '<form class="card card-soft p-3 mb-3" method="get" action="' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . '" role="search">'
        . '<label class="form-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label>'
        . '<div class="input-group">'
        . '<input class="form-control" name="q" value="' . htmlspecialchars($query, ENT_QUOTES, 'UTF-8') . '" placeholder="' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '">'
        . '<button class="btn btn-primary" type="submit">Search</button>'
        . '</div>'
        . '</form>';
}

function moht_filter_dropdown_html(string $name, array $options, string $selected): string
{
    $html = '<select class="form-select" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '">';
    foreach ($options as $value => $label) {
        $v = (string)$value;
        $html .= '<option value="' . htmlspecialchars($v, ENT_QUOTES, 'UTF-8') . '" ' . ($selected === $v ? 'selected' : '') . '>'
            . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8')
            . '</option>';
    }
    $html .= '</select>';
    return $html;
}

function moht_calendar_day_card_html(string $dateYmd, int $dayNumber, int $scheduledCount, string $href): string
{
    $status = $scheduledCount > 0 ? moht_status_for_due_date($dateYmd) : 'none';
    $safeHref = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');

    $html = '<div class="card card-soft p-2 h-100 position-relative">'
        . '<a class="stretched-link" href="' . $safeHref . '" aria-label="' . htmlspecialchars($dateYmd, ENT_QUOTES, 'UTF-8') . '"></a>'
        . '<div class="d-flex justify-content-between align-items-start">'
        . '<div class="fw-semibold">' . (int)$dayNumber . '</div>'
        . ($scheduledCount > 0 ? '<span class="badge rounded-pill text-bg-secondary">' . (int)$scheduledCount . '</span>' : '')
        . '</div>'
        . '<div class="mt-2 d-flex align-items-center gap-2">'
        . ($scheduledCount > 0 ? '<span class="calendar-dot ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '"></span><span class="small text-muted">' . (int)$scheduledCount . ' scheduled</span>' : '<span class="small text-muted">No scheduled</span>')
        . '</div>'
        . '</div>';
    return $html;
}
