<?php
declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function require_login(): void {
    if (!current_user()) redirect('/LifeConnect/auth/login.php');
}
function require_role(string ...$roles): void {
    require_login();
    if (!in_array($_SESSION['user']['role_name'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('Invalid security token. Refresh the page and try again.');
        }
    }
}
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}
function log_action(PDO $pdo, string $action, string $entity, ?int $entityId = null): void {
    $u = current_user();
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action_name, entity_name, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$u['user_id'] ?? null, $action, $entity, $entityId, $_SERVER['REMOTE_ADDR'] ?? null]);
}
function page_start(string $title): void {
    $u = current_user();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' | LifeConnect</title><link rel="stylesheet" href="/LifeConnect/assets/css/style.css"></head><body>';
    echo '<header class="topbar"><a class="brand" href="/LifeConnect/index.php">♥ LifeConnect</a><nav>';
    if ($u) {
        echo '<span class="nav-user">' . e($u['full_name']) . ' · ' . e(ucfirst($u['role_name'])) . '</span>';
        echo '<a href="/LifeConnect/auth/logout.php">Logout</a>';
    } else {
        echo '<a href="/LifeConnect/auth/login.php">Login</a><a href="/LifeConnect/auth/register.php">Register</a>';
    }
    echo '</nav></header><main class="container"><h1>' . e($title) . '</h1>';
    show_flash();
}
function page_end(): void {
    echo '</main><footer>LifeConnect · Academic demonstration system · Clinical decisions require qualified professionals.</footer><script src="/LifeConnect/assets/js/app.js"></script></body></html>';
}
function input(string $name, string $label, string $type='text', string $required='required', string $value=''): void {
    echo '<label>' . e($label) . '<input name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '" ' . $required . '></label>';
}
