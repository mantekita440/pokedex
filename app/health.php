<?php
/* Comprobación de estado para Docker y monitorización.
   200 {"status":"ok"} si la base de datos responde y tiene datos; 503 si no. */
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $total = (int)db_connect()->query('SELECT COUNT(*) FROM pokemon')->fetchColumn();
    echo json_encode(['status' => 'ok', 'database' => 'up', 'pokemon' => $total]);
} catch (Throwable $e) {
    error_log('health.php: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['status' => 'error', 'database' => 'down']);
}
