<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting shared
PHP functions, access-control logic and configuration code.
AI also helped explain errors and suggest corrections.

My contribution:
I provided the requirements for shared application functions
and security controls. I guided how customer and admin access
should be handled, reviewed the code and tested the functions
to ensure they supported the application correctly.

*/


function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function format_price($price)
{
    return number_format((float)$price, 0, ',', '.') . ' FCFA';
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token)
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function auth_rate_limit($action, $maxAttempts = 5, $windowSeconds = 900)
{
    $key = 'rate_limit_' . $action;
    $now = time();

    if (empty($_SESSION[$key]) || !is_array($_SESSION[$key])) {
        $_SESSION[$key] = ['attempts' => 0, 'reset_at' => $now + $windowSeconds];
    }

    $limit = $_SESSION[$key];

    if ($now >= (int) $limit['reset_at']) {
        $_SESSION[$key] = ['attempts' => 0, 'reset_at' => $now + $windowSeconds];
        $limit = $_SESSION[$key];
    }

    if ((int) $limit['attempts'] >= $maxAttempts) {
        $remaining = max(1, (int) $limit['reset_at'] - $now);
        return [
            'allowed' => false,
            'remaining_seconds' => $remaining
        ];
    }

    return ['allowed' => true, 'remaining_seconds' => 0];
}

function auth_rate_limit_record_failure($action)
{
    $key = 'rate_limit_' . $action;
    $limit = $_SESSION[$key] ?? null;

    if (!is_array($limit)) {
        $limit = ['attempts' => 0, 'reset_at' => time() + 900];
    }

    $limit['attempts'] = (int) $limit['attempts'] + 1;
    $_SESSION[$key] = $limit;
}

function auth_rate_limit_reset($action)
{
    unset($_SESSION['rate_limit_' . $action]);
}

?>
