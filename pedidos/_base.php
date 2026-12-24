<?php
// Codigo de un solo uso para crear la clave (aca solo esta la huella, no el codigo).
define('SALVA_ALTA', '01c9a71165bb0cde03576723d5f3023fc093d71deaa495323dc14687c2e84db6');
if (basename(isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : '') === '_base.php') { http_response_code(404); exit; }
date_default_timezone_set('America/Argentina/Buenos_Aires');
ini_set('display_errors', '0');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

const GUARDA = "<?php http_response_code(404); exit; ?>\n";

// Los datos van fuera de la carpeta publica; si el hosting no deja, adentro y protegidos.
function carpeta() {
    static $d = null;
    if ($d !== null) return $d;
    $dentro = __DIR__ . '/datos';
    if (!is_dir($dentro)) {
        $fuera = dirname(dirname(__DIR__)) . '/salvastore_datos';
        if ((@is_dir($fuera) || @mkdir($fuera, 0700)) && @is_writable($fuera)) return $d = $fuera;
        @mkdir($dentro, 0700);
        @file_put_contents($dentro . '/index.php', GUARDA);
    }
    return $d = $dentro;
}
// Abre un archivo con candado, le pasa el contenido a $f y, si $f devuelve texto, lo guarda.
function conCandado($nombre, $f) {
    $h = @fopen(carpeta() . '/' . $nombre . '.php', 'c+');
    if (!$h) return false;
    flock($h, LOCK_EX);
    $t = stream_get_contents($h);
    $t = strpos($t, GUARDA) === 0 ? substr($t, strlen(GUARDA)) : '';
    $r = $f($t);
    $ok = true;
    if (is_string($r)) {
        $n = GUARDA . $r;
        rewind($h);
        $ok = fwrite($h, $n) === strlen($n) && ftruncate($h, strlen($n)) && fflush($h);
    }
    flock($h, LOCK_UN);
    fclose($h);
    return $ok;
}
function leer($nombre) {
    $o = array();
    conCandado($nombre, function ($t) use (&$o) { $j = json_decode($t, true); if (is_array($j)) $o = $j; return null; });
    return $o;
}
// $f recibe los datos por referencia; si devuelve false no se guarda nada.
function cambiar($nombre, $f) {
    return conCandado($nombre, function ($t) use ($f) {
        $j = json_decode($t, true);
        if (!is_array($j)) {
            if ($t !== '') { @file_put_contents(carpeta() . '/roto-' . $nombre . '-' . time() . '.php', GUARDA . $t); }
            $j = array();
        }
        if ($f($j) === false) return null;
        $s = json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($s) ? $s : null;
    });
}
function quien() { return substr(hash('sha256', 'salva|' . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '')), 0, 16); }
// Cuenta intentos por visitante; devuelve true si se paso del maximo.
function frenar($que, $max, $seg) {
    $pasado = false;
    cambiar('frenos', function (&$d) use ($que, $max, $seg, &$pasado) {
        $a = time();
        foreach ($d as $k => $v) if ($v[1] < $a) unset($d[$k]);
        $k = $que . quien();
        if (!isset($d[$k])) $d[$k] = array(0, $a + $seg);
        $d[$k][0]++;
        $pasado = $d[$k][0] > $max;
    });
    return $pasado;
}
function mismoSitio() {
    if (empty($_SERVER['HTTP_ORIGIN'])) return true;
    $o = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $h = preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    return strtolower((string)$o) === strtolower($h);
}
function responder($o, $c = 200) {
    http_response_code($c);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function texto($v, $max) {
    $v = is_scalar($v) ? (string)$v : '';
    if (!preg_match('//u', $v)) return '';
    $v = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v));
    return preg_match('/^.{0,' . (int)$max . '}/us', $v, $m) ? $m[0] : '';
}
