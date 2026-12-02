<?php
/* =====================================================================
   Configuración de la Pokédex.
   Todo se lee de variables de entorno (las define docker-compose.yml a
   partir del fichero .env). Aquí no hay contraseñas: ver .env.example.
   ===================================================================== */

define('SPRITE_BASE', getenv('SPRITE_BASE')
    ?: 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/');
define('SPRITE_SHINY_BASE', getenv('SPRITE_SHINY_BASE')
    ?: 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/shiny/');

/* Abre la conexión. Lanza PDOException si falla (la usa health.php). */
function db_connect(): PDO
{
    $dsn = getenv('DB_DSN') ?: sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: 'db',
        getenv('DB_PORT') ?: '3306',
        getenv('DB_NAME') ?: 'pokedex_db'
    );
    return new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/* Conexión única por petición. Si la base de datos no responde, muestra
   una página 503 sin detalles internos y deja el error en el log. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        $pdo = db_connect();
    } catch (PDOException $e) {
        error_log('Pokédex: no se puede conectar con la base de datos: ' . $e->getMessage());
        http_response_code(503);
        header('Retry-After: 10');
        exit('<!DOCTYPE html><html lang="es"><meta charset="utf-8"><title>Pokédex no disponible</title>'
           . '<body style="font-family:system-ui;max-width:40rem;margin:4rem auto">'
           . '<h1>Pokédex no disponible</h1><p>No se puede conectar con la base de datos. '
           . 'Inténtalo de nuevo en unos segundos.</p></body></html>');
    }
    return $pdo;
}
