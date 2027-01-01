<?php
// Shared by every API file: database connection, reading input, sending answers.

date_default_timezone_set('Asia/Beirut');
ini_set('display_errors', '0');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Lets the Flutter app call this API from a browser (Chrome) too.
// Chrome first asks "am I allowed?" with an OPTIONS request, so answer and stop.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Token');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Any unexpected problem: write details to the private log, tell the app little.
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    fail('Something went wrong on the server. Please try again.', 500);
});

// Send an answer as JSON and stop.
function reply(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Send an error message the app can show to the user.
function fail(string $message, int $status = 400): never
{
    reply(['error' => $message], $status);
}

// Connect once, then reuse the same connection.
function db(): mysqli
{
    static $db = null;
    if ($db === null) {
        $db = mysqli_init();
        $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        $db->real_connect(
            getenv('DB_HOST'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'),
            getenv('DB_NAME'), (int) getenv('DB_PORT'), null,
            MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT
        );
        $db->set_charset('utf8mb4');
        $db->query("SET time_zone = '" . date('P') . "'");   // MySQL uses Beirut time too
    }
    return $db;
}

// Run SQL safely. User input always goes in $values, never inside the SQL text.
function run(string $sql, array $values = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    $stmt->execute($values);
    return $stmt;
}

// First matching row, or null.
function one(string $sql, array $values = []): ?array
{
    return run($sql, $values)->get_result()->fetch_assoc() ?: null;
}

// Allow only the expected request type.
function require_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        fail("This address only accepts $method requests.", 405);
    }
}

// Read the JSON sent by the app.
function input(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

// Read one text field from the input.
function text(array $data, string $name): string
{
    return is_string($data[$name] ?? null) ? trim($data[$name]) : '';
}

// Emails are compared in small letters.
function valid_email(array $data): string
{
    $email = strtolower(text($data, 'email'));
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Please enter a valid email address.');
    }
    return $email;
}
