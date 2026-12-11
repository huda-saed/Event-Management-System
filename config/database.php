<?php
/** Returns a shared PDO connection (prepared statements only, exceptions on error). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Keep MySQL's clock in the same time zone as PHP
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            $detail = APP_DEBUG ? htmlspecialchars($e->getMessage()) : '';
            exit('<div style="font-family:Arial;max-width:560px;margin:80px auto;padding:24px;border:1px solid #ddd;border-radius:10px">'
                . '<h2 style="color:#7c3aed">Database connection failed</h2>'
                . '<p>Make sure MySQL is running in XAMPP and that you imported <code>database/event_management_system.sql</code> '
                . 'using phpMyAdmin. Check the credentials in <code>config/config.php</code>.</p>'
                . '<p style="color:#888;font-size:13px">' . $detail . '</p></div>');
        }
    }
    return $pdo;
}

/** Prepare + execute helper. Returns the executed statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
