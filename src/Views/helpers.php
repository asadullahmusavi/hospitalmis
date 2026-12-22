<?php
declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|string $value): string
{
    return number_format((float) $value) . ' AFN';
}

function action(string $name, int $id = 0): void
{
    echo '<input type="hidden" name="token" value="' . h($_SESSION['token']) . '">';
    echo '<input type="hidden" name="action" value="' . h($name) . '">';
    echo '<input type="hidden" name="id" value="' . $id . '">';
}

function avatar(string $name, int $id): string
{
    $initials = '';
    foreach (array_slice(explode(' ', $name),0,2) as $word) {
        if (preg_match('/^./u', $word, $match)) {
            $initials .= $match[0];
        }
    }
    return '<span class="avatar color-' . ($id % 5) . '" aria-hidden="true">' . h(strtoupper($initials)) . '</span>';
}

function brand(): string
{
    return '<div class="brand"><span>' . icon('tooth') . '</span>Denta<b>MIS</b></div>';
}

function icon(string $name): string
{
    static $paths = [
        'studio'=>'M12 2 2 7v10l10 5 10-5V7zM2 7l10 5 10-5M12 12v10M7 4.5l10 5',
        'purchases'=>'M3 4h12v13H3zM15 8h4l3 5v4h-7M8 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0M21 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0',
        'payroll'=>'M2 5h20v14H2zM2 9l5-4m10 0 5 4M2 15l5 4m10 0 5-4M15 12a3 3 0 11-6 0 3 3 0 016 0',
        'inventory'=>'M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5m-9 5v10M8 4l9 5v4',
        'pos'=>'M2 3h3l3 13h11l3-10H6M10 20a1 1 0 11-2 0 1 1 0 012 0M20 20a1 1 0 11-2 0 1 1 0 012 0',
        'settings'=>'M3 6h8m5 0h5M3 12h3m5 0h10M3 18h10m5 0h3M11 4h5v4h-5zM6 10h5v4H6zM13 16h5v4h-5z',
        'staff'=>'M4 3h16v18H4zM9 10a3 3 0 106 0 3 3 0 10-6 0M7 18q5-7 10 0M10 3V1m4 2V1',
        'roles'=>'M12 2l9 4v6c0 4-4 8-9 10-5-2-9-6-9-10V6zM8 12l3 3 5-6',
        'attendance'=>'M21 12a9 9 0 11-9-9M12 7v5l3 2m0-10 2 2 4-4',
        'backups'=>'M3 6a9 3 0 1018 0 9 3 0 10-18 0M3 6v12a9 3 0 0018 0V6M3 12a9 3 0 0018 0',
        'admin'=>'M12 2l9 4v6c0 4-4 8-9 10-5-2-9-6-9-10V6zM12 8v5m0 3h.01',
        'dentist'=>'M3 4v5a5 5 0 0010 0V4m-10 0h2m8 0h-2M8 14v2a5 5 0 0010 0v-4m3-3a3 3 0 11-6 0 3 3 0 016 0',
        'receptionist'=>'M2 19h20M4 16h16a8 8 0 0 0-16 0M12 8V5m-2 0h4',
        'accountant'=>'M5 2h14v20H5zM8 6h8M8 10h1m3 0h1m3 0h.1M8 14h1m3 0h1m3 0h.1M8 18h1m3 0h4',
        'key'=>'M14 14a6 6 0 116-10 6 6 0 01-6 10l-3 3h-3v3H3v-4l7-7M17 7h.1',
        'down'=>'M6 9l6 6 6-6',
        'tooth'=>'M12 4C6 0 1 4 4 12c1 3 1 9 4 9 2 0 1-8 4-8s2 8 4 8c3 0 3-6 4-9C23 4 18 0 12 4Zm0 0 2 1',
        'home'=>'M3 4h7v7H3z M14 4h7v4h-7z M3 15h7v6H3z M14 12h7v9h-7z',
        'schedule'=>'M3 7q0-2 2-2h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2z M7 3v4m10-4v4M3 10h18M7 14h2m3 0h1m3 0h1M7 17h2m3 0h1',
        'patients'=>'M2 20v-2a5 5 0 015-5h4a5 5 0 015 5v2M13 7a4 4 0 11-8 0 4 4 0 018 0M17 4q5 3 0 6m1 3q4 1 4 6',
        'admission'=>'M2 20v-2a5 5 0 015-5h4a5 5 0 015 5v2M13 7a4 4 0 11-8 0 4 4 0 018 0M19 8v6m-3-3h6',
        'followups'=>'M5 17h14l-1-3V9a6 6 0 0 0-12 0v5l-1 3M10 20q2 3 4 0M12 2v1',
        'rx'=>'M5 21V3h6a5 5 0 0 1 0 10H5m5 0 9 9m-8 0 8-9',
        'xrays'=>'M3 8V3h5m8 0h5v5M3 16v5h5m8 0h5v-5M12 7c-4-3-6 0-4 4l2 6 2-4 2 4 2-6c2-4 0-7-4-4Z',
        'expenses'=>'M3 6h18v14H3zM3 10h18m-14 5h4m5 0h1M6 6V3h12v3',
        'reports'=>'M3 3v18h18M8 16v-5m5 5V6m5 10V9',
        'print'=>'M6 9V3h12v6M6 17H3V9h18v8h-3M6 14h12v7H6zm10-2h1',
        'download'=>'M12 3v12m-5-5 5 5 5-5M4 15v6h16v-6',
        'upload'=>'M12 16V3M7 8l5-5 5 5M4 15v6h16v-6',
        'history'=>'M3 11a9 9 0 1 1 2 7M3 5v6h6m3-4v5l4 2',
        'fullscreen'=>'M3 9V3h6M15 3h6v6M21 15v6h-6M9 21H3v-6',
        'billing'=>'M5 2h14v20l-3-2-4 2-4-2-3 2zM9 7h6M9 11h6M9 15h3',
        'clinic'=>'M4 21V4h16v17M2 21h20M12 7v6m-3-3h6m-5 11v-5h4v5',
        'user'=>'M4 21v-1a7 6 0 017-6h2a7 6 0 017 6v1M16 7a4 4 0 11-8 0 4 4 0 018 0',
        'logout'=>'M10 4H4v16h6m6-13 5 5-5 5m5-5H9',
        'panel'=>'M3 4h18v16H3z M9 4v16',
        'search'=>'M17 10a7 7 0 11-14 0 7 7 0 0114 0m-2 5 6 6',
        'clock'=>'M21 12a9 9 0 11-18 0 9 9 0 0118 0M12 7v5l3 2',
        'arrow'=>'M9 6l6 6-6 6',
        'back'=>'M15 6l-6 6 6 6',
        'check'=>'M4 12l5 5 11-11',
        'plus'=>'M5 12h14M12 5v14',
        'minus'=>'M5 12h14',
        'close'=>'M6 6l12 12M6 18 18 6',
        'reset'=>'M4 5v6h6M4 11a8 8 0 11 2 7',
        'expand'=>'M3 9V3h6M15 3h6v6M3 15v6h6m6 0h6v-6',
        'cube'=>'M12 2l9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10',
        'grid'=>'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'rotate'=>'M5 17C-4 14 3 8 12 8s16 6 6 9m0-3-1 4 4 1M12 4v16',
        'note'=>'M9 5H5v16h14V5h-4M9 3h6v4H9zM9 12h6m-6 4h4',
        'wallet'=>'M20 8H5a2 2 0 010-4h13v4M3 6v12q0 2 2 2h15V8m0 4h-5v4h5',
        'pin'=>'M19 10c0 5-7 12-7 12S5 15 5 10a7 7 0 0114 0M14 10a2 2 0 11-4 0 2 2 0 014 0',
        'phone'=>'M6 3h3l2 5-3 2q2 4 6 6l2-3 5 2v3c0 7-18-1-18-12q0-3 3-3',
        'edit'=>'M4 16 16 4q2-2 4 0t0 4L8 20l-5 1zM14 6l4 4',
        'save'=>'M4 3h12l5 5v13H4zM8 3v6h8V3M8 21v-7h9v7',
        'lock'=>'M5 10h14v11H5zM8 10V7a4 4 0 018 0v3m-4 4v3',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}
