<?php
// Recibe un pedido desde la tienda o el mayorista y lo guarda.
require __DIR__ . '/_base.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ok = cambiar('prueba', function (&$d) { $d = array('t' => time()); });
    responder(array('ok' => $ok && !empty(leer('prueba')['t'])), $ok ? 200 : 500);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mismoSitio()) responder(array('ok' => false), 403);
$b = file_get_contents('php://input', false, null, 0, 60001);
$o = strlen($b) <= 60000 ? json_decode($b, true) : null;
if (!is_array($o) || empty($o['l']) || !is_array($o['l']) || count($o['l']) > 300) responder(array('ok' => false), 400);
$l = array(); $sub = 0; $n = 0;
foreach ($o['l'] as $x) {
    if (!is_array($x) || count($x) < 6) responder(array('ok' => false), 400);
    $x = array_values($x);
    $k = preg_replace('/[^a-z0-9_]/i', '', texto($x[0], 40));
    $q = (int)$x[1]; $p = (int)$x[5];
    if ($q < 1 || $q > 9999 || $p < 0 || $p > 100000000) responder(array('ok' => false), 400);
    $l[] = array($k, $q, texto($x[2], 12), texto($x[3], 60), texto($x[4], 80), $p);
    $sub += $q * $p; $n += $q;
}
$t = isset($o['t']) && $o['t'] === 'may' ? 'may' : 'min';
$c = texto(isset($o['c']) ? $o['c'] : '', 80); $u = texto(isset($o['u']) ? $o['u'] : '', 80);
$d = max(0, min($sub, (int)(isset($o['d']) ? $o['d'] : 0)));
if ($c === '' || $u === '') responder(array('ok' => false), 400);
if (frenar('ped', 60, 3600)) responder(array('ok' => false), 429);
// Copia de seguridad de los pedidos, una por dia de la semana.
$cop = carpeta() . '/copia-' . date('N') . '.php'; $act = carpeta() . '/pedidos.php';
if (is_file($act) && (!is_file($cop) || date('Ymd', filemtime($cop)) !== date('Ymd'))) @copy($act, $cop);
$huella = sha1(json_encode(array($t, $c, $u, $l)));
$ok = cambiar('pedidos', function (&$todos) use ($t, $c, $u, $l, $d, $sub, $n, $huella) {
    $a = time();
    // Si tocan "Enviar" dos veces con lo mismo, no se repite.
    for ($i = count($todos) - 1; $i >= 0 && $todos[$i]['f'] > $a - 21600; $i--)
        if ($todos[$i]['h'] === $huella) return false;
    $todos[] = array('id' => bin2hex(random_bytes(8)), 'f' => $a, 'h' => $huella, 't' => $t, 'c' => $c, 'u' => $u,
        'l' => $l, 'n' => $n, 's' => $sub, 'd' => $d, 'e' => 'nuevo');
    if (count($todos) > 5000) $todos = array_slice($todos, -5000);
});
responder(array('ok' => $ok), $ok ? 200 : 500);
