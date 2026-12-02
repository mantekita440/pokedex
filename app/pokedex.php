<?php
require __DIR__ . '/config.php';
$pdo = db();

/* =====================================================================
   Utilidades
   ===================================================================== */
const STATS = [
    'hp'               => 'PS',
    'ataque'           => 'Ataque',
    'defensa'          => 'Defensa',
    'ataque_especial'  => 'At. Esp.',
    'defensa_especial' => 'Def. Esp.',
    'velocidad'        => 'Velocidad',
];
const CATEGORIAS = ['bebe' => 'Pokémon bebé', 'legendario' => 'Pokémon legendario', 'singular' => 'Pokémon singular'];

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function pad($n): string { return str_pad((string)(int)$n, 3, '0', STR_PAD_LEFT); }
define('SHINY', ($_COOKIE['shiny'] ?? '') === '1');
function imagen($id, bool $shiny = false): string { return ($shiny ? SPRITE_SHINY_BASE : SPRITE_BASE) . (int)$id . '.png'; }
/* Atributos src y data-i de una imagen: el JS usa data-i para alternar entre normal y shiny */
function srcImg($id): string { return 'src="' . h(imagen($id, SHINY)) . '" data-i="' . (int)$id . '"'; }

function enlace(array $p): string
{
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null && $v !== 0);
    return '?' . http_build_query($p);
}

function param(string $clave): string
{
    $v = $_GET[$clave] ?? '';
    return is_string($v) ? recortar(trim($v), 40) : '';
}

function recortar(string $s, int $n): string { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); }

function escaparLike(string $s): string { return addcslashes($s, '%_\\'); }

function lin(int $c): float
{
    $c /= 255;
    return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
}

/* Elige texto blanco u oscuro según el contraste real con el color de fondo */
function textoSobre(string $hex): string
{
    sscanf($hex, '#%02x%02x%02x', $r, $g, $b);
    $L = 0.2126 * lin($r) + 0.7152 * lin($g) + 0.0722 * lin($b);
    return (1.05 / ($L + 0.05)) >= (($L + 0.05) / 0.066) ? '#ffffff' : '#1b2233';
}

function insignia(array $t): string
{
    return '<span class="tipo" style="--c:' . h($t['color']) . ';--t:' . textoSobre($t['color']) . '">' . h($t['nombre']) . '</span>';
}

function colorStat(int $v): string
{
    if ($v < 50)  return '#e5484d';
    if ($v < 80)  return '#f5a524';
    if ($v < 120) return '#30a46c';
    return '#12a594';
}

function barras(array $d): string
{
    $total = 0;
    $html  = '<div class="stats">';
    foreach (STATS as $k => $etq) {
        $v = (int)$d[$k];
        $total += $v;
        $ancho = min($v / 180 * 100, 100);
        $html .= '<div class="stat"><span class="stat-etq">' . h($etq) . '</span><span class="stat-val">' . $v . '</span>'
               . '<span class="stat-barra"><i style="width:' . round($ancho, 1) . '%;background:' . colorStat($v) . '"></i></span></div>';
    }
    return $html . '<div class="stat-total"><span>Total</span><strong>' . $total . '</strong></div></div>';
}

function radar(array $d, string $color): string
{
    $ejes = ['hp' => 'PS', 'ataque' => 'Ataque', 'defensa' => 'Defensa', 'velocidad' => 'Velocidad',
             'defensa_especial' => 'Def. Esp.', 'ataque_especial' => 'At. Esp.'];
    $cx = 165; $cy = 128; $R = 84; $max = 180; $n = count($ejes);

    $rejilla = '';
    foreach ([60, 120, 180] as $nivel) {
        $pts = [];
        for ($i = 0; $i < $n; $i++) {
            $a = -M_PI / 2 + $i * 2 * M_PI / $n;
            $pts[] = round($cx + cos($a) * $R * $nivel / $max, 1) . ',' . round($cy + sin($a) * $R * $nivel / $max, 1);
        }
        $rejilla .= '<polygon class="rad-rej" points="' . implode(' ', $pts) . '"/>';
    }

    $radios = ''; $datos = []; $textos = ''; $alt = [];
    $i = 0;
    foreach ($ejes as $k => $etq) {
        $a  = -M_PI / 2 + $i * 2 * M_PI / $n;
        $v  = (int)$d[$k];
        $f  = min($v, $max) / $max;
        $radios .= '<line class="rad-eje" x1="' . $cx . '" y1="' . $cy . '" x2="' . round($cx + cos($a) * $R, 1) . '" y2="' . round($cy + sin($a) * $R, 1) . '"/>';
        $datos[] = round($cx + cos($a) * $R * $f, 1) . ',' . round($cy + sin($a) * $R * $f, 1);
        $lx = round($cx + cos($a) * ($R + 14), 1);
        $ly = round($cy + sin($a) * ($R + 14) + (sin($a) > 0.3 ? 12 : (sin($a) < -0.3 ? -4 : 4)), 1);
        $ancla = abs(cos($a)) < 0.2 ? 'middle' : (cos($a) > 0 ? 'start' : 'end');
        $textos .= '<text class="rad-et" x="' . $lx . '" y="' . $ly . '" text-anchor="' . $ancla . '">' . h($etq) . ' <tspan class="rad-val">' . $v . '</tspan></text>';
        $alt[] = $etq . ' ' . $v;
        $i++;
    }

    return '<svg class="radar" viewBox="0 0 330 256" role="img" aria-label="Gráfico radar de estadísticas: ' . h(implode(', ', $alt)) . '">'
         . $rejilla . $radios
         . '<polygon points="' . implode(' ', $datos) . '" fill="' . h($color) . '" fill-opacity="0.28" stroke="' . h($color) . '" stroke-width="2.5" stroke-linejoin="round"/>'
         . $textos . '</svg>';
}

function bloqueHabilidades(array $habs): string
{
    if (!$habs) return '<p class="vacio">Sin habilidades registradas.</p>';
    $html = '<ul class="habs">';
    foreach ($habs as $hb) {
        $html .= '<li class="hab' . ($hb['es_oculta'] ? ' oculta' : '') . '">'
               . '<div class="hab-cab"><a href="' . h(enlace(['vista' => 'habilidad', 'id' => $hb['id']])) . '">' . h($hb['nombre']) . '</a>'
               . ($hb['es_oculta'] ? '<span class="hab-marca">Oculta</span>' : '') . '</div>'
               . '<p>' . h($hb['descripcion']) . '</p></li>';
    }
    return $html . '</ul>';
}

function etiquetaEvo(array $e): string
{
    switch ($e['metodo']) {
        case 'nivel':       $t = 'Nivel ' . (int)$e['nivel']; break;
        case 'piedra':      $t = (string)$e['objeto']; break;
        case 'intercambio': $t = 'Intercambio' . ($e['objeto'] ? ' con ' . $e['objeto'] : ''); break;
        case 'amistad':     $t = 'Amistad'; break;
        default:            $t = 'Especial';
    }
    return '<b>' . h($t) . '</b>' . ($e['condicion'] ? '<small>' . h($e['condicion']) . '</small>' : '');
}

function nodoEvo(int $n, array $hijos, array $fam, int $actual): string
{
    $html = '<div class="evo-nodo"><a class="evo-poke' . ($n === $actual ? ' actual' : '') . '" href="' . h(enlace(['vista' => 'ficha', 'n' => $n])) . '"'
          . ($n === $actual ? ' aria-current="page"' : '') . '>'
          . '<img ' . srcImg($n) . ' alt="" width="96" height="96" loading="lazy">'
          . '<span class="evo-num">#' . pad($n) . '</span><span class="evo-nombre">' . h($fam[$n]['nombre']) . '</span></a>';
    if (!empty($hijos[$n])) {
        $html .= '<div class="evo-ramas">';
        foreach ($hijos[$n] as $e) {
            $html .= '<div class="evo-rama"><div class="evo-paso">' . etiquetaEvo($e) . '<span class="evo-flecha" aria-hidden="true">&rarr;</span></div>'
                   . nodoEvo((int)$e['d'], $hijos, $fam, $actual) . '</div>';
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}

/* =====================================================================
   Datos comunes y sugerencias del buscador (AJAX)
   ===================================================================== */
$tipos = $pdo->query('SELECT id, nombre, slug, color FROM tipos ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$tipoPorSlug = [];
foreach ($tipos as $id => $t) { $tipoPorSlug[$t['slug']] = (int)$id; }

if (isset($_GET['sugerir'])) {
    header('Content-Type: application/json; charset=utf-8');
    $q     = param('sugerir');
    $tabla = param('en') === 'habilidades' ? 'habilidades' : 'pokemon';
    $res   = [];
    if ($q !== '') {
        $st = $pdo->prepare("SELECT nombre FROM `$tabla` WHERE nombre LIKE ? ORDER BY (nombre LIKE ?) DESC, nombre LIMIT 6");
        $st->execute(['%' . escaparLike($q) . '%', escaparLike($q) . '%']);
        $res = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

$vista = param('vista');
if (!in_array($vista, ['pokemon', 'ficha', 'habilidades', 'habilidad'], true)) { $vista = 'pokemon'; }
$totalPokemon = (int)$pdo->query('SELECT COUNT(*) FROM pokemon')->fetchColumn();
$rangoGen = $pdo->query('SELECT MIN(generacion_id) AS a, MAX(generacion_id) AS b FROM pokemon')->fetch();
$textoGen = ((int)$rangoGen['a'] === (int)$rangoGen['b']) ? 'Generación ' . (int)$rangoGen['a'] : 'Generaciones ' . (int)$rangoGen['a'] . ' a ' . (int)$rangoGen['b'];
$titulo = 'Pokédex';

/* =====================================================================
   Lógica por vista
   ===================================================================== */
$q = param('q');

if ($vista === 'pokemon') {
    $gen  = (int)param('gen');
    $slug = param('tipo');
    $tipoId = $tipoPorSlug[$slug] ?? 0;
    if (!$tipoId) { $slug = ''; }
    $where = []; $args = [];
    if ($q !== '') {
        $where[] = '(p.nombre LIKE ? OR p.numero = ?)';
        $args[]  = '%' . escaparLike($q) . '%';
        $args[]  = preg_match('/^\d+$/', $q) ? (int)$q : 0;
    }
    if ($gen >= 1 && $gen <= 9) { $where[] = 'p.generacion_id = ?'; $args[] = $gen; } else { $gen = 0; }
    if ($tipoId) { $where[] = '(p.tipo1_id = ? OR p.tipo2_id = ?)'; $args[] = $tipoId; $args[] = $tipoId; }
    $sql = 'SELECT p.numero, p.nombre, p.tipo1_id, p.tipo2_id, '
         . '(SELECT COUNT(*) FROM formas f WHERE f.pokemon_numero = p.numero) AS n_formas '
         . 'FROM pokemon p' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.numero';
    $st = $pdo->prepare($sql);
    $st->execute($args);
    $lista = $st->fetchAll();
    $generaciones = $pdo->query('SELECT DISTINCT g.id, g.nombre, g.region FROM generaciones g JOIN pokemon p ON p.generacion_id = g.id ORDER BY g.id')->fetchAll();

} elseif ($vista === 'ficha') {
    $n  = (int)param('n');
    $st = $pdo->prepare('SELECT p.*, g.nombre AS gen_nombre, g.region FROM pokemon p JOIN generaciones g ON g.id = p.generacion_id WHERE p.numero = ?');
    $st->execute([$n]);
    $poke = $st->fetch();
    if (!$poke) {
        http_response_code(404);
        $vista = 'nofound';
    } else {
        $titulo = $poke['nombre'] . ' · Pokédex';

        $stH = $pdo->prepare('SELECT h.id, h.nombre, h.descripcion, ph.es_oculta FROM pokemon_habilidades ph JOIN habilidades h ON h.id = ph.habilidad_id WHERE ph.pokemon_numero = ? ORDER BY ph.es_oculta, ph.orden');
        $stH->execute([$n]);
        $habsBase = $stH->fetchAll();

        $stF = $pdo->prepare('SELECT f.*, tf.nombre AS tf_nombre, tf.slug AS tf_slug FROM formas f JOIN tipos_forma tf ON tf.id = f.tipo_forma_id WHERE f.pokemon_numero = ? ORDER BY f.tipo_forma_id, f.id');
        $stF->execute([$n]);
        $formas = $stF->fetchAll();

        $habsForma = [];
        if ($formas) {
            $ids = array_column($formas, 'id');
            $marcas = implode(',', array_fill(0, count($ids), '?'));
            $stFH = $pdo->prepare("SELECT fh.forma_id, h.id, h.nombre, h.descripcion, fh.es_oculta FROM formas_habilidades fh JOIN habilidades h ON h.id = fh.habilidad_id WHERE fh.forma_id IN ($marcas) ORDER BY fh.forma_id, fh.es_oculta, fh.orden");
            $stFH->execute($ids);
            foreach ($stFH->fetchAll() as $r) { $habsForma[$r['forma_id']][] = $r; }
        }

        // Grupos: cada forma principal (base, megas, regionales...) es una pestaña.
        // Sus variantes (cambios de forma o de género) se recorren con el botón de cambio de forma.
        $crearPanel = function (string $id, array $datos, string $etiqueta, string $nombre, int $sid, array $habs, ?string $corto) use ($tipos) {
            return [
                'id' => $id, 'etiqueta' => $etiqueta, 'nombre' => $nombre, 'sid' => $sid, 'datos' => $datos, 'habs' => $habs, 'corto' => $corto,
                'tipos' => array_filter([$tipos[$datos['tipo1_id']] ?? null, $datos['tipo2_id'] ? ($tipos[$datos['tipo2_id']] ?? null) : null]),
            ];
        };
        $variantes = []; $principales = [];
        foreach ($formas as $f) {
            if (in_array($f['tf_slug'], ['cambio', 'genero'], true)) {
                $variantes[$f['forma_base_id'] === null ? 'base' : (string)$f['forma_base_id']][] = $f;
            } else {
                $principales[] = $f;
            }
        }
        $pnMiembros = [$crearPanel('base', $poke, 'Forma base', $poke['nombre'], (int)$poke['numero'], $habsBase, $poke['etiqueta_forma'])];
        foreach ($variantes['base'] ?? [] as $v) {
            $pnMiembros[] = $crearPanel('f' . $v['id'], $v, $v['tf_nombre'], $v['nombre'], (int)$v['sprite_id'], $habsForma[$v['id']] ?? [], $v['etiqueta_forma']);
        }
        $grupos = [['id' => 'base', 'tab' => 'Forma base', 'paneles' => $pnMiembros]];
        foreach ($principales as $f) {
            $pnMiembros = [$crearPanel('f' . $f['id'], $f, $f['tf_nombre'], $f['nombre'], (int)$f['sprite_id'], $habsForma[$f['id']] ?? [], $f['etiqueta_forma'])];
            foreach ($variantes[(string)$f['id']] ?? [] as $v) {
                $pnMiembros[] = $crearPanel('f' . $v['id'], $v, $v['tf_nombre'], $v['nombre'], (int)$v['sprite_id'], $habsForma[$v['id']] ?? [], $v['etiqueta_forma']);
            }
            $grupos[] = ['id' => 'f' . $f['id'], 'tab' => $f['nombre'], 'paneles' => $pnMiembros];
        }

        // Línea evolutiva: se sube hasta la raíz y se baja por todas las ramas
        $padre = []; $hijos = [];
        foreach ($pdo->query('SELECT origen_numero AS o, destino_numero AS d, metodo, nivel, objeto, condicion FROM evoluciones ORDER BY destino_numero')->fetchAll() as $e) {
            $padre[(int)$e['d']] = (int)$e['o'];
            $hijos[(int)$e['o']][] = $e;
        }
        $raiz = $n;
        while (isset($padre[$raiz])) { $raiz = $padre[$raiz]; }
        $miembros = [];
        $pila = [$raiz];
        while ($pila) {
            $x = array_pop($pila);
            $miembros[] = $x;
            foreach ($hijos[$x] ?? [] as $e) { $pila[] = (int)$e['d']; }
        }
        $familia = [];
        if (count($miembros) > 1) {
            $marcas = implode(',', array_fill(0, count($miembros), '?'));
            $stN = $pdo->prepare("SELECT numero, nombre FROM pokemon WHERE numero IN ($marcas)");
            $stN->execute($miembros);
            foreach ($stN->fetchAll() as $r) { $familia[(int)$r['numero']] = $r; }
        }

        // Anterior / siguiente
        $stA = $pdo->prepare('SELECT numero, nombre FROM pokemon WHERE numero < ? ORDER BY numero DESC LIMIT 1');
        $stA->execute([$n]);
        $anterior = $stA->fetch();
        $stS = $pdo->prepare('SELECT numero, nombre FROM pokemon WHERE numero > ? ORDER BY numero ASC LIMIT 1');
        $stS->execute([$n]);
        $siguiente = $stS->fetch();
    }

} elseif ($vista === 'habilidades') {
    $titulo = 'Habilidades · Pokédex';
    $args = []; $sql = 'SELECT h.id, h.nombre, h.descripcion, h.generacion_id, '
        . '(SELECT COUNT(*) FROM pokemon_habilidades ph WHERE ph.habilidad_id = h.id) AS n_pokemon '
        . 'FROM habilidades h';
    if ($q !== '') { $sql .= ' WHERE h.nombre LIKE ?'; $args[] = '%' . escaparLike($q) . '%'; }
    $st = $pdo->prepare($sql . ' ORDER BY h.nombre');
    $st->execute($args);
    $lista = $st->fetchAll();

} elseif ($vista === 'habilidad') {
    $id = (int)param('id');
    $st = $pdo->prepare('SELECT h.*, g.nombre AS gen_nombre FROM habilidades h JOIN generaciones g ON g.id = h.generacion_id WHERE h.id = ?');
    $st->execute([$id]);
    $hab = $st->fetch();
    if (!$hab) {
        http_response_code(404);
        $vista = 'nofound';
    } else {
        $titulo = $hab['nombre'] . ' · Pokédex';
        $st = $pdo->prepare('SELECT p.numero, p.nombre, ph.es_oculta FROM pokemon_habilidades ph JOIN pokemon p ON p.numero = ph.pokemon_numero WHERE ph.habilidad_id = ? ORDER BY p.numero');
        $st->execute([$id]);
        $conHab = $st->fetchAll();
        $st = $pdo->prepare('SELECT f.id, f.pokemon_numero, f.nombre, f.sprite_id, fh.es_oculta FROM formas_habilidades fh JOIN formas f ON f.id = fh.forma_id WHERE fh.habilidad_id = ? ORDER BY f.pokemon_numero, f.id');
        $st->execute([$id]);
        $formasHab = $st->fetchAll();
    }
}

$seccion = in_array($vista, ['habilidades', 'habilidad'], true) ? 'habilidades' : 'pokemon';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?></title>
<script>document.documentElement.classList.add('js');</script>
<script>
var SPR = { n: <?= json_encode(SPRITE_BASE) ?>, s: <?= json_encode(SPRITE_SHINY_BASE) ?> };
/* Si falta una imagen (por ejemplo, la shiny), se muestra la normal */
document.addEventListener('error', function (e) {
    var t = e.target;
    if (t && t.tagName === 'IMG' && t.dataset.i && t.src !== SPR.n + t.dataset.i + '.png') { t.src = SPR.n + t.dataset.i + '.png'; }
}, true);
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&amp;family=Figtree:wght@400;600;700&amp;display=swap" rel="stylesheet">
<style>
:root { --ink:#1b2233; --muted:#576074; --paper:#edf0f6; --card:#fff; --line:#d8deea; --focus:#2457ff; --radio:14px; --tipo:#6390F0; }
* { box-sizing:border-box; }
body { margin:0; background:var(--paper); color:var(--ink); font:16px/1.55 'Figtree', system-ui, sans-serif; }
a { color:inherit; }
:focus-visible { outline:3px solid var(--focus); outline-offset:2px; }
img { max-width:100%; }
.wrap { max-width:1180px; margin:0 auto; padding:0 20px 64px; }

.cabecera { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:16px 32px; padding:30px 0 14px; }
.marca { font:800 clamp(2.4rem, 6vw, 3.6rem)/1 'Bricolage Grotesque', system-ui, sans-serif; letter-spacing:-.035em; text-decoration:none; margin:0; }
.marca small { display:block; margin-top:8px; font:600 .95rem/1.3 'Figtree', system-ui, sans-serif; letter-spacing:0; color:var(--muted); }
.acciones { display:flex; flex-wrap:wrap; align-items:center; gap:10px 14px; }
.secciones { display:flex; gap:6px; }
.btn-shiny { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; font:700 1rem 'Figtree', system-ui, sans-serif; color:var(--ink); background:#fff; border:2px solid var(--line); border-radius:999px; cursor:pointer; }
.btn-shiny:hover { border-color:var(--ink); }
.btn-shiny[aria-pressed="true"] { background:#f7d02c; border-color:#1b2233; }
.secciones a { padding:9px 18px; border-radius:999px; text-decoration:none; font-weight:700; color:var(--muted); }
.secciones a[aria-current="page"] { background:var(--ink); color:#fff; }

.buscador { position:relative; max-width:520px; margin:6px 0 18px; }
.buscador form { display:flex; }
.buscador input[type="search"] { flex:1; min-width:0; padding:13px 20px; font:inherit; border:2px solid var(--line); border-right:0; border-radius:999px 0 0 999px; background:#fff; color:var(--ink); }
.buscador button { padding:0 24px; font:700 1rem 'Figtree', system-ui, sans-serif; border:2px solid var(--ink); background:var(--ink); color:#fff; border-radius:0 999px 999px 0; cursor:pointer; }
.sugerencias { position:absolute; z-index:20; top:calc(100% + 4px); left:0; right:0; margin:0; padding:6px; list-style:none; background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:0 12px 28px rgba(27,34,51,.14); display:none; }
.sugerencias li { padding:9px 14px; border-radius:10px; cursor:pointer; }
.sugerencias li.activo, .sugerencias li:hover { background:var(--paper); }
.sugerencias mark { background:none; color:inherit; font-weight:800; }

.filtros { display:flex; flex-wrap:wrap; gap:8px 18px; align-items:center; margin-bottom:14px; }
.grupo { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
.grupo-tit { font-weight:700; color:var(--muted); margin-right:4px; }
.chip { display:inline-flex; align-items:center; gap:6px; padding:5px 12px; border-radius:999px; border:1.5px solid var(--line); background:#fff; text-decoration:none; font-size:.9rem; font-weight:600; }
.chip i { width:10px; height:10px; border-radius:50%; background:var(--c, var(--line)); }
.chip[aria-current="true"] { background:var(--ink); border-color:var(--ink); color:#fff; }
.resumen { color:var(--muted); margin:0 0 16px; }

.tipo { display:inline-block; padding:3px 12px; border-radius:999px; font-size:.82rem; font-weight:700; background:var(--c); color:var(--t); }

.rejilla { display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:14px; }
.tarjeta { display:flex; flex-direction:column; align-items:center; gap:6px; padding:14px 12px 16px; background:var(--card); border:1.5px solid var(--line); border-radius:var(--radio); text-decoration:none; }
.tarjeta:hover { border-color:var(--tipo); }
.tarjeta .foto { width:128px; height:128px; display:grid; place-items:center; border-radius:50%; background:radial-gradient(circle at 50% 55%, color-mix(in srgb, var(--tipo) 30%, #fff), transparent 72%); }
.tarjeta .foto img { width:112px; height:112px; object-fit:contain; }
.tarjeta .num { font-size:.82rem; font-weight:700; color:var(--muted); }
.tarjeta .nombre { font:800 1.15rem/1.15 'Bricolage Grotesque', system-ui, sans-serif; text-align:center; }
.tarjeta .tipos { display:flex; flex-wrap:wrap; justify-content:center; gap:4px; }
.tarjeta .formas { font-size:.8rem; color:var(--muted); font-weight:600; }

.vacio { color:var(--muted); font-style:italic; }
.aviso { background:#fff; border:1.5px dashed var(--line); border-radius:var(--radio); padding:28px; text-align:center; }

/* Ficha */
.nav-ficha { display:flex; justify-content:space-between; gap:12px; margin:8px 0 18px; }
.nav-ficha a { display:flex; align-items:center; gap:10px; padding:8px 16px 8px 10px; background:#fff; border:1.5px solid var(--line); border-radius:999px; text-decoration:none; font-weight:700; font-size:.92rem; }
.nav-ficha a:hover { border-color:var(--ink); }
.nav-ficha img { width:36px; height:36px; object-fit:contain; }
.nav-ficha .sig { margin-left:auto; flex-direction:row-reverse; padding:8px 10px 8px 16px; }
.nav-ficha small { display:block; color:var(--muted); font-weight:600; line-height:1.1; }

.pestanas { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:14px; }
.pestanas button { display:inline-flex; align-items:center; gap:8px; padding:8px 16px; font:700 .95rem 'Figtree', system-ui, sans-serif; border:1.5px solid var(--line); border-radius:999px; background:#fff; color:var(--ink); cursor:pointer; }
.pestanas button i { width:10px; height:10px; border-radius:50%; background:var(--c); }
.pestanas button[aria-selected="true"] { background:var(--ink); border-color:var(--ink); color:#fff; }
.js .fgrupo:not(.activo) { display:none; }
.js .fgrupo > .panel:not(.activo) { display:none; }

.cambio-forma { display:flex; flex-direction:column; align-items:center; gap:4px; margin-top:10px; }
.cambiar { display:inline-flex; align-items:center; gap:8px; padding:9px 18px; font:700 .95rem 'Figtree', system-ui, sans-serif; color:var(--ink); background:#fff; border:2px solid var(--ink); border-radius:999px; cursor:pointer; }
.cambiar:hover { background:var(--ink); color:#fff; }
.cambiar svg { transition:transform .45s ease; }
.cambio-pos { font-size:.85rem; font-weight:600; color:var(--muted); }

.panel { display:grid; grid-template-columns:minmax(260px, 5fr) 7fr; gap:22px; }
.heroe { background:color-mix(in srgb, var(--tipo) 17%, #fff); border-radius:22px; padding:26px 22px 28px; display:flex; flex-direction:column; align-items:center; text-align:center; gap:6px; }
.heroe .etiqueta { font-weight:700; color:color-mix(in srgb, var(--tipo) 40%, var(--ink)); }
.heroe img { width:min(280px, 100%); aspect-ratio:1; object-fit:contain; }
.heroe h1 { margin:0; font:800 clamp(2rem, 5vw, 2.9rem)/1.05 'Bricolage Grotesque', system-ui, sans-serif; letter-spacing:-.03em; }
.heroe .tipos { display:flex; gap:6px; justify-content:center; margin-top:6px; }
.heroe .datos { margin:8px 0 0; color:var(--muted); font-weight:600; font-size:.92rem; }

.cuerpo { display:flex; flex-direction:column; gap:22px; }
.caja { background:#fff; border:1.5px solid var(--line); border-radius:var(--radio); padding:18px 20px 20px; }
.caja h2 { margin:0 0 12px; font:800 1.25rem/1.2 'Bricolage Grotesque', system-ui, sans-serif; letter-spacing:-.015em; }
.stats-radar { display:grid; grid-template-columns:1fr minmax(220px, 300px); gap:12px 20px; align-items:center; }
.stat { display:grid; grid-template-columns:78px 36px 1fr; align-items:center; gap:8px; margin-bottom:8px; font-size:.92rem; }
.stat-etq { font-weight:600; color:var(--muted); }
.stat-val { font-weight:800; text-align:right; }
.stat-barra { height:10px; background:#e6eaf2; border-radius:5px; overflow:hidden; }
.stat-barra i { display:block; height:100%; border-radius:5px; }
.stat-total { display:flex; justify-content:space-between; margin-top:10px; padding-top:8px; border-top:1.5px dashed var(--line); font-weight:700; }
.radar { width:100%; height:auto; }
.rad-rej { fill:none; stroke:var(--line); stroke-width:1; }
.rad-eje { stroke:var(--line); stroke-width:1; }
.rad-et { font:600 11px 'Figtree', system-ui, sans-serif; fill:var(--muted); }
.rad-val { font-weight:800; fill:var(--ink); }

.habs { list-style:none; margin:0; padding:0; display:grid; gap:10px; }
.hab { padding:11px 14px 12px; border:1.5px solid var(--line); border-left:6px solid var(--tipo); border-radius:10px; }
.hab.oculta { border-left-style:double; background:color-mix(in srgb, var(--tipo) 6%, #fff); }
.hab-cab { display:flex; align-items:center; gap:10px; font-weight:800; }
.hab-cab a { text-decoration:none; }
.hab-cab a:hover { text-decoration:underline; }
.hab-marca { font-size:.78rem; font-weight:700; padding:1px 9px; border-radius:999px; border:1.5px solid var(--ink); }
.hab p { margin:3px 0 0; color:#38415a; font-size:.95rem; }

.evolucion { margin-top:22px; overflow-x:auto; }
.evo-nodo { display:flex; align-items:center; gap:6px; }
.evo-ramas { display:flex; flex-direction:column; gap:10px; }
.evo-rama { display:flex; align-items:center; gap:6px; }
.evo-paso { display:flex; flex-direction:column; align-items:center; min-width:96px; text-align:center; font-size:.85rem; line-height:1.25; }
.evo-paso small { color:var(--muted); font-size:.76rem; max-width:120px; }
.evo-flecha { font-size:1.4rem; color:var(--muted); line-height:1; }
.evo-poke { display:flex; flex-direction:column; align-items:center; padding:8px 10px; border-radius:16px; text-decoration:none; border:2px solid transparent; flex-shrink:0; }
.evo-poke:hover { border-color:var(--line); }
.evo-poke.actual { border-color:var(--tipo); background:color-mix(in srgb, var(--tipo) 12%, #fff); }
.evo-num { font-size:.78rem; font-weight:700; color:var(--muted); }
.evo-nombre { font-weight:800; }

.lista-hab { display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:14px; }
.hab-card { display:block; background:#fff; border:1.5px solid var(--line); border-radius:var(--radio); padding:16px 18px; text-decoration:none; }
.hab-card:hover { border-color:var(--ink); }
.hab-card h2 { margin:0 0 4px; font:800 1.2rem/1.2 'Bricolage Grotesque', system-ui, sans-serif; }
.hab-card p { margin:0 0 8px; color:#38415a; font-size:.95rem; }
.hab-card small, .meta { color:var(--muted); font-weight:600; }
.detalle-hab h1 { margin:0 0 6px; font:800 clamp(2rem, 5vw, 2.8rem)/1.1 'Bricolage Grotesque', system-ui, sans-serif; letter-spacing:-.03em; }
.detalle-hab .lead { font-size:1.1rem; max-width:70ch; margin:8px 0 22px; }
.mini-rejilla { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px; }
.mini { display:flex; align-items:center; gap:8px; padding:6px 12px 6px 6px; background:#fff; border:1.5px solid var(--line); border-radius:999px; text-decoration:none; font-weight:700; font-size:.9rem; }
.mini:hover { border-color:var(--ink); }
.mini img { width:44px; height:44px; object-fit:contain; flex-shrink:0; }
.mini small { display:block; color:var(--muted); font-weight:600; line-height:1.1; }
h2.sec { font:800 1.3rem/1.2 'Bricolage Grotesque', system-ui, sans-serif; margin:26px 0 12px; }
.pie { margin-top:40px; color:var(--muted); font-size:.85rem; }

@media (max-width: 820px) {
  .panel { grid-template-columns:1fr; }
  .stats-radar { grid-template-columns:1fr; }
  .radar { max-width:320px; margin:0 auto; }
}
@media (prefers-reduced-motion: reduce) { * { scroll-behavior:auto !important; } .cambiar svg { transition:none; } }
</style>
</head>
<body>
<div class="wrap">

<header class="cabecera">
    <a class="marca" href="<?= h(enlace(['vista' => 'pokemon'])) ?>">Pokédex<small><?= h($textoGen) ?> · <?= $totalPokemon ?> Pokémon</small></a>
    <div class="acciones">
    <nav class="secciones" aria-label="Secciones">
        <a href="<?= h(enlace(['vista' => 'pokemon'])) ?>"<?= $seccion === 'pokemon' ? ' aria-current="page"' : '' ?>>Pokémon</a>
        <a href="<?= h(enlace(['vista' => 'habilidades'])) ?>"<?= $seccion === 'habilidades' ? ' aria-current="page"' : '' ?>>Habilidades</a>
    </nav>
    <button type="button" class="btn-shiny" id="btn-shiny" aria-pressed="<?= SHINY ? 'true' : 'false' ?>" title="Mostrar la versión shiny de las imágenes">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/></svg>
        <span>Shiny</span>
    </button>
    </div>
</header>

<div class="buscador" role="search">
    <form method="get" action="" id="form-busqueda">
        <input type="hidden" name="vista" value="<?= $seccion === 'habilidades' ? 'habilidades' : 'pokemon' ?>">
        <input type="search" name="q" id="q" value="<?= $vista === 'ficha' ? '' : h($q) ?>" maxlength="40" autocomplete="off"
               placeholder="<?= $seccion === 'habilidades' ? 'Buscar habilidad por nombre' : 'Buscar Pokémon por nombre o número' ?>"
               aria-label="Buscar">
        <button type="submit">Buscar</button>
    </form>
    <ul class="sugerencias" id="sugerencias" role="listbox"></ul>
</div>

<?php if ($vista === 'pokemon'): ?>

    <div class="filtros">
        <div class="grupo" aria-label="Generación">
            <span class="grupo-tit">Generación</span>
            <a class="chip" href="<?= h(enlace(['vista' => 'pokemon', 'q' => $q, 'tipo' => $slug])) ?>"<?= $gen === 0 ? ' aria-current="true"' : '' ?>>Todas</a>
            <?php foreach ($generaciones as $g): ?>
                <a class="chip" href="<?= h(enlace(['vista' => 'pokemon', 'q' => $q, 'tipo' => $slug, 'gen' => (int)$g['id']])) ?>"<?= $gen === (int)$g['id'] ? ' aria-current="true"' : '' ?>><?= h($g['region']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="grupo" aria-label="Tipo">
            <span class="grupo-tit">Tipo</span>
            <a class="chip" href="<?= h(enlace(['vista' => 'pokemon', 'q' => $q, 'gen' => $gen])) ?>"<?= $tipoId === 0 ? ' aria-current="true"' : '' ?>>Todos</a>
            <?php foreach ($tipos as $tid => $t): ?>
                <a class="chip" style="--c:<?= h($t['color']) ?>" href="<?= h(enlace(['vista' => 'pokemon', 'q' => $q, 'gen' => $gen, 'tipo' => $t['slug']])) ?>"<?= $tipoId === (int)$tid ? ' aria-current="true"' : '' ?>><i></i><?= h($t['nombre']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <p class="resumen"><?= count($lista) ?> de <?= $totalPokemon ?> Pokémon<?= $q !== '' ? ' para «' . h($q) . '»' : '' ?></p>

    <?php if (!$lista): ?>
        <div class="aviso">
            <p>No hay ningún Pokémon que coincida con estos filtros.</p>
            <p><a href="<?= h(enlace(['vista' => 'pokemon'])) ?>">Quitar todos los filtros</a></p>
        </div>
    <?php else: ?>
        <div class="rejilla">
            <?php foreach ($lista as $pk): ?>
                <?php $t1 = $tipos[$pk['tipo1_id']]; $t2 = $pk['tipo2_id'] ? $tipos[$pk['tipo2_id']] : null; ?>
                <a class="tarjeta" style="--tipo:<?= h($t1['color']) ?>" href="<?= h(enlace(['vista' => 'ficha', 'n' => (int)$pk['numero']])) ?>">
                    <span class="foto"><img <?= srcImg($pk['numero']) ?> alt="" width="112" height="112" loading="lazy"></span>
                    <span class="num">#<?= pad($pk['numero']) ?></span>
                    <span class="nombre"><?= h($pk['nombre']) ?></span>
                    <span class="tipos"><?= insignia($t1) ?><?= $t2 ? insignia($t2) : '' ?></span>
                    <?php if ((int)$pk['n_formas'] > 0): ?>
                        <span class="formas"><?= (int)$pk['n_formas'] ?> <?= (int)$pk['n_formas'] === 1 ? 'forma alternativa' : 'formas alternativas' ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($vista === 'ficha'): ?>

    <nav class="nav-ficha" aria-label="Pokémon anterior y siguiente">
        <?php if ($anterior): ?>
            <a class="ant" href="<?= h(enlace(['vista' => 'ficha', 'n' => (int)$anterior['numero']])) ?>">
                <img <?= srcImg($anterior['numero']) ?> alt="" width="36" height="36" loading="lazy">
                <span><small>Anterior</small>#<?= pad($anterior['numero']) ?> <?= h($anterior['nombre']) ?></span>
            </a>
        <?php endif; ?>
        <?php if ($siguiente): ?>
            <a class="sig" href="<?= h(enlace(['vista' => 'ficha', 'n' => (int)$siguiente['numero']])) ?>">
                <img <?= srcImg($siguiente['numero']) ?> alt="" width="36" height="36" loading="lazy">
                <span><small>Siguiente</small>#<?= pad($siguiente['numero']) ?> <?= h($siguiente['nombre']) ?></span>
            </a>
        <?php endif; ?>
    </nav>

    <?php if (count($grupos) > 1): ?>
        <div class="pestanas" role="tablist" aria-label="Formas de <?= h($poke['nombre']) ?>">
            <?php foreach ($grupos as $gi => $g): ?>
                <?php $c1 = $g['paneles'][0]['tipos'] ? reset($g['paneles'][0]['tipos'])['color'] : '#999999'; ?>
                <button type="button" role="tab" id="tab-<?= h($g['id']) ?>" aria-controls="grupo-<?= h($g['id']) ?>"
                        aria-selected="<?= $gi === 0 ? 'true' : 'false' ?>" style="--c:<?= h($c1) ?>"><i></i><?= h($g['tab']) ?></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($grupos as $gi => $g): ?>
    <div class="fgrupo<?= $gi === 0 ? ' activo' : '' ?>" id="grupo-<?= h($g['id']) ?>"<?= count($grupos) > 1 ? ' role="tabpanel" aria-labelledby="tab-' . h($g['id']) . '"' : '' ?>>
        <?php $nPan = count($g['paneles']); ?>
        <?php foreach ($g['paneles'] as $pi => $pn): ?>
            <?php
                $d   = $pn['datos'];
                $c1  = $pn['tipos'] ? reset($pn['tipos'])['color'] : '#6390F0';
                $sig = $g['paneles'][($pi + 1) % $nPan];
            ?>
            <section class="panel<?= $pi === 0 ? ' activo' : '' ?>" id="panel-<?= h($pn['id']) ?>" style="--tipo:<?= h($c1) ?>">
                <div class="heroe">
                    <span class="etiqueta"><?= h($pn['etiqueta']) ?></span>
                    <img <?= srcImg($pn['sid']) ?> alt="Ilustración de <?= h($pn['nombre']) ?>" width="280" height="280">
                    <h1><?= h($pn['nombre']) ?></h1>
                    <div class="tipos"><?php foreach ($pn['tipos'] as $t) { echo insignia($t); } ?></div>
                    <?php if ($nPan > 1): ?>
                        <div class="cambio-forma">
                            <button type="button" class="cambiar" aria-label="Cambiar forma. Forma actual: <?= h($pn['corto']) ?>. Siguiente: <?= h($sig['corto']) ?>">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                                <span>Cambiar forma</span>
                            </button>
                            <span class="cambio-pos"><?= h($pn['corto']) ?> (<?= $pi + 1 ?> de <?= $nPan ?>)</span>
                        </div>
                    <?php endif; ?>
                    <p class="datos">
                        #<?= pad($poke['numero']) ?> · <?= h($poke['gen_nombre']) ?> (<?= h($poke['region']) ?>)
                        <?php if ($poke['categoria'] !== 'normal'): ?><br><?= h(CATEGORIAS[$poke['categoria']]) ?><?php endif; ?>
                    </p>
                </div>
                <div class="cuerpo">
                    <div class="caja">
                        <h2>Estadísticas base</h2>
                        <div class="stats-radar">
                            <?= barras($d) ?>
                            <?= radar($d, $c1) ?>
                        </div>
                    </div>
                    <div class="caja">
                        <h2>Habilidades</h2>
                        <?= bloqueHabilidades($pn['habs']) ?>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="caja evolucion" style="--tipo:<?= h(reset($grupos[0]['paneles'][0]['tipos'])['color'] ?? '#6390F0') ?>">
        <h2>Línea evolutiva</h2>
        <?php if (count($miembros) > 1): ?>
            <?= nodoEvo($raiz, $hijos, $familia, (int)$poke['numero']) ?>
        <?php else: ?>
            <p class="vacio">Este Pokémon no evoluciona ni procede de otro (dentro de las generaciones incluidas).</p>
        <?php endif; ?>
    </div>

<?php elseif ($vista === 'habilidades'): ?>

    <p class="resumen"><?= count($lista) ?> habilidades<?= $q !== '' ? ' para «' . h($q) . '»' : '' ?></p>
    <?php if (!$lista): ?>
        <div class="aviso"><p>No hay ninguna habilidad con ese nombre.</p><p><a href="<?= h(enlace(['vista' => 'habilidades'])) ?>">Ver todas las habilidades</a></p></div>
    <?php else: ?>
        <div class="lista-hab">
            <?php foreach ($lista as $hb): ?>
                <a class="hab-card" href="<?= h(enlace(['vista' => 'habilidad', 'id' => (int)$hb['id']])) ?>">
                    <h2><?= h($hb['nombre']) ?></h2>
                    <p><?= h($hb['descripcion']) ?></p>
                    <small>Generación <?= (int)$hb['generacion_id'] ?>, presente en <?= (int)$hb['n_pokemon'] ?> Pokémon</small>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($vista === 'habilidad'): ?>

    <article class="detalle-hab">
        <p><a href="<?= h(enlace(['vista' => 'habilidades'])) ?>">&larr; Todas las habilidades</a></p>
        <h1><?= h($hab['nombre']) ?></h1>
        <p class="meta"><?= h($hab['nombre_en']) ?> · Introducida en: <?= h($hab['gen_nombre']) ?> · Habilidad n.º <?= (int)$hab['id'] ?></p>
        <p class="lead"><?= h($hab['descripcion']) ?></p>

        <h2 class="sec">Pokémon que la tienen (<?= count($conHab) ?>)</h2>
        <?php if ($conHab): ?>
            <div class="mini-rejilla">
                <?php foreach ($conHab as $r): ?>
                    <a class="mini" href="<?= h(enlace(['vista' => 'ficha', 'n' => (int)$r['numero']])) ?>">
                        <img <?= srcImg($r['numero']) ?> alt="" width="44" height="44" loading="lazy">
                        <span><?= h($r['nombre']) ?><small>#<?= pad($r['numero']) ?><?= $r['es_oculta'] ? ' · oculta' : '' ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="vacio">Ningún Pokémon base la tiene.</p>
        <?php endif; ?>

        <?php if ($formasHab): ?>
            <h2 class="sec">Formas alternativas que la tienen (<?= count($formasHab) ?>)</h2>
            <div class="mini-rejilla">
                <?php foreach ($formasHab as $r): ?>
                    <a class="mini" href="<?= h(enlace(['vista' => 'ficha', 'n' => (int)$r['pokemon_numero']])) ?>">
                        <img <?= srcImg($r['sprite_id']) ?> alt="" width="44" height="44" loading="lazy">
                        <span><?= h($r['nombre']) ?><small>#<?= pad($r['pokemon_numero']) ?><?= $r['es_oculta'] ? ' · oculta' : '' ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>

<?php else: ?>

    <div class="aviso">
        <p>No se ha encontrado lo que buscabas.</p>
        <p><a href="<?= h(enlace(['vista' => 'pokemon'])) ?>">Volver al listado de Pokémon</a></p>
    </div>

<?php endif; ?>

<p class="pie">Imágenes: PokeAPI. Los datos de los Pokémon pertenecen a sus respectivos propietarios; este proyecto es solo de consulta personal.</p>
</div>

<script>
(function () {
    /* Pestañas de formas (cada pestaña muestra un grupo) */
    var tabs = document.querySelectorAll('.pestanas [role="tab"]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
            document.querySelectorAll('.fgrupo').forEach(function (g) {
                g.classList.toggle('activo', g.id === tab.getAttribute('aria-controls'));
            });
        });
    });

    /* Botón de cambio de forma: recorre las variantes del grupo */
    var reducir = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.cambiar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var panel = btn.closest('.panel'), grupo = btn.closest('.fgrupo');
            var paneles = Array.prototype.filter.call(grupo.children, function (el) { return el.classList.contains('panel'); });
            var sig = paneles[(paneles.indexOf(panel) + 1) % paneles.length];
            panel.classList.remove('activo');
            sig.classList.add('activo');
            var b = sig.querySelector('.cambiar');
            if (b) {
                var ic = b.querySelector('svg');
                if (ic && !reducir) {
                    ic.style.transition = 'none'; ic.style.transform = 'rotate(-180deg)';
                    void ic.getBoundingClientRect();
                    ic.style.transition = ''; ic.style.transform = '';
                }
                b.focus();
            }
        });
    });

    /* Interruptor shiny: se recuerda en una cookie para el resto de páginas */
    var bs = document.getElementById('btn-shiny');
    if (bs) {
        bs.addEventListener('click', function () {
            var on = bs.getAttribute('aria-pressed') !== 'true';
            bs.setAttribute('aria-pressed', on ? 'true' : 'false');
            document.cookie = 'shiny=' + (on ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
            document.querySelectorAll('img[data-i]').forEach(function (img) {
                img.src = (on ? SPR.s : SPR.n) + img.dataset.i + '.png';
            });
        });
    }

    /* Sugerencias del buscador */
    var input = document.getElementById('q'), lista = document.getElementById('sugerencias'), form = document.getElementById('form-busqueda');
    if (!input || !lista) return;
    var en = <?= json_encode($seccion === 'habilidades' ? 'habilidades' : 'pokemon') ?>;
    var temporizador, indice = -1;

    function resaltar(texto, q) {
        var i = texto.toLowerCase().indexOf(q.toLowerCase());
        if (i < 0) return document.createTextNode(texto);
        var f = document.createDocumentFragment(), m = document.createElement('mark');
        f.appendChild(document.createTextNode(texto.slice(0, i)));
        m.textContent = texto.slice(i, i + q.length);
        f.appendChild(m);
        f.appendChild(document.createTextNode(texto.slice(i + q.length)));
        return f;
    }
    function mostrar(items, q) {
        lista.textContent = ''; indice = -1;
        if (!items.length) { lista.style.display = 'none'; return; }
        items.forEach(function (nombre) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.appendChild(resaltar(nombre, q));
            li.addEventListener('mousedown', function (e) {
                e.preventDefault(); input.value = nombre; lista.style.display = 'none'; form.submit();
            });
            lista.appendChild(li);
        });
        lista.style.display = 'block';
    }
    input.addEventListener('input', function () {
        var q = input.value.trim();
        clearTimeout(temporizador);
        if (!q) { lista.style.display = 'none'; return; }
        temporizador = setTimeout(function () {
            fetch('?sugerir=' + encodeURIComponent(q) + '&en=' + en)
                .then(function (r) { return r.json(); })
                .then(function (items) { mostrar(items, q); })
                .catch(function () { lista.style.display = 'none'; });
        }, 180);
    });
    input.addEventListener('keydown', function (e) {
        var items = lista.querySelectorAll('li');
        if (!items.length) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); indice = (indice + 1) % items.length; }
        else if (e.key === 'ArrowUp') { e.preventDefault(); indice = (indice - 1 + items.length) % items.length; }
        else if (e.key === 'Enter' && indice >= 0) { e.preventDefault(); input.value = items[indice].textContent; lista.style.display = 'none'; form.submit(); return; }
        else if (e.key === 'Escape') { lista.style.display = 'none'; return; }
        items.forEach(function (li, i) { li.classList.toggle('activo', i === indice); });
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.buscador')) lista.style.display = 'none'; });
})();
</script>
</body>
</html>
