<?php
// Pagina privada con los pedidos. Se entra con clave.
require __DIR__ . '/_base.php';
header("X-Frame-Options: DENY");
const DIAS = 30;
function galleta($v, $seg) {
    header('Set-Cookie: salva_ped=' . $v . '; Max-Age=' . $seg . '; Path=/pedidos; Secure; HttpOnly; SameSite=Strict', false);
}
function entrar() {
    $t = bin2hex(random_bytes(32));
    cambiar('entradas', function (&$d) use ($t) {
        foreach ($d as $k => $v) if ($v < time()) unset($d[$k]);
        $d[hash('sha256', $t)] = time() + DIAS * 86400;
    });
    galleta($t, DIAS * 86400);
}
$tk = isset($_COOKIE['salva_ped']) && is_string($_COOKIE['salva_ped']) ? $_COOKIE['salva_ped'] : '';
$adentro = false;
if (preg_match('/^[a-f0-9]{64}$/', $tk)) { $e = leer('entradas'); $k = hash('sha256', $tk); $adentro = isset($e[$k]) && $e[$k] > time(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!mismoSitio()) responder(array('error' => 'No se pudo.'), 403);
    $o = json_decode(file_get_contents('php://input', false, null, 0, 5000), true);
    if (!is_array($o)) responder(array('error' => 'No se pudo.'), 400);
    $q = isset($o['q']) ? $o['q'] : '';
    $clave = isset($o['clave']) && is_string($o['clave']) ? $o['clave'] : '';
    if ($q === 'crear') {
        if (frenar('alta', 20, 900)) responder(array('error' => 'Muchos intentos. Esperá 15 minutos.'), 429);
        $cod = isset($o['cod']) && is_string($o['cod']) ? $o['cod'] : '';
        if (!hash_equals(SALVA_ALTA, hash('sha256', $cod))) responder(array('error' => 'Este link no sirve.'), 403);
        if (strlen($clave) < 8 || strlen($clave) > 72) responder(array('error' => 'La clave tiene que tener 8 letras o números, o más.'), 400);
        $usado = false;
        $ok = cambiar('clave', function (&$d) use ($clave, &$usado) {
            if (isset($d['alta']) && $d['alta'] === SALVA_ALTA) { $usado = true; return false; }
            $d = array('alta' => SALVA_ALTA, 'h' => password_hash($clave, PASSWORD_DEFAULT));
        });
        if ($usado) responder(array('error' => 'La clave ya fue creada. Entrá con tu clave.'), 403);
        if (!$ok) responder(array('error' => 'No se pudo guardar.'), 500);
        cambiar('entradas', function (&$d) { $d = array(); });
        entrar(); responder(array('ok' => true));
    }
    if ($q === 'entrar') {
        if (frenar('clave', 10, 900)) responder(array('error' => 'Muchos intentos. Esperá 15 minutos.'), 429);
        $d = leer('clave');
        if (empty($d['h']) || !password_verify($clave, $d['h'])) responder(array('error' => 'Esa clave no es.'), 403);
        entrar(); responder(array('ok' => true));
    }
    if (!$adentro) responder(array('error' => 'Entrá de nuevo.'), 401);
    if ($q === 'salir') {
        cambiar('entradas', function (&$d) use ($tk) { unset($d[hash('sha256', $tk)]); });
        galleta('', 0); responder(array('ok' => true));
    }
    if ($q === 'lista') {
        $r = array();
        foreach (array_reverse(leer('pedidos')) as $p) { unset($p['h']); $r[] = $p; }
        responder(array('ok' => true, 'p' => $r));
    }
    $id = isset($o['id']) && is_string($o['id']) ? $o['id'] : '';
    if ($q === 'estado' && isset($o['e']) && in_array($o['e'], array('nuevo', 'preparado', 'entregado'), true)) {
        $ok = cambiar('pedidos', function (&$d) use ($id, $o) { foreach ($d as $i => $p) if ($p['id'] === $id) { $d[$i]['e'] = $o['e']; return; } return false; });
        responder(array('ok' => $ok), $ok ? 200 : 500);
    }
    if ($q === 'borrar') {
        $ok = cambiar('pedidos', function (&$d) use ($id) { $d = array_values(array_filter($d, function ($p) use ($id) { return $p['id'] !== $id; })); });
        responder(array('ok' => $ok), $ok ? 200 : 500);
    }
    responder(array('error' => 'No se pudo.'), 400);
}
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Mis pedidos · SALVASTORE</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@300;700&family=Barlow:wght@400;500;600&display=swap">
<style>
:root{--paper:#f3f4f2;--card:#fff;--ink:#14181f;--muted:#5a6068;--line:#d9dcd6;--sage:#b9d0a3;--sage-ink:#2f4a1f;--photo:#3a3a3c;--red:#a3271d;
--fd:'Barlow Condensed','Arial Narrow',Arial,sans-serif;--fb:'Barlow',Arial,sans-serif}
*{box-sizing:border-box}[hidden]{display:none!important}
body{margin:0;background:var(--paper);color:var(--ink);font:400 16px/1.45 var(--fb)}
button,input{font:inherit;color:inherit}
button{cursor:pointer;background:var(--card);border:1px solid var(--line);border-radius:8px;padding:10px 14px;min-height:44px}
button:focus-visible,input:focus-visible,summary:focus-visible{outline:3px solid var(--sage);outline-offset:2px}
.logo{font:700 30px/1 var(--fd);letter-spacing:.02em}.logo span{font-weight:300}
.puerta{max-width:380px;margin:12vh auto 0;padding:0 16px}
.puerta form{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:20px;margin-top:18px}
h1{font:700 30px/1.1 var(--fd);margin:0 0 6px}
label{display:block;font-weight:600;margin:14px 0 6px}
input{width:100%;border:1px solid #8b9098;border-radius:8px;padding:11px 12px;background:#fff}
.pri{background:var(--ink);color:#fff;border-color:var(--ink);font-weight:600}
.puerta .pri{width:100%;margin-top:18px}
.err{color:var(--red);font-weight:600;margin:12px 0 0;min-height:1.4em}
.top{background:var(--ink);color:#fff}.top>div{max-width:1100px;margin:auto;padding:14px 16px;display:flex;justify-content:space-between;align-items:center}
.top button{background:transparent;border-color:#5a6068}
.wrap{max-width:1100px;margin:0 auto;padding:18px 16px 60px}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 12px}
.tabs button[aria-pressed=true]{background:var(--ink);color:#fff;border-color:var(--ink)}
#aviso{color:var(--muted);margin:10px 0 16px}
.ped{background:var(--card);border:1px solid var(--line);border-radius:10px;margin-bottom:12px}
.ped.nuevo{border-left:6px solid #6f9a4a}
summary{list-style:none;cursor:pointer;padding:14px 16px;display:grid;grid-template-columns:1fr auto;gap:2px 14px}
summary::-webkit-details-marker{display:none}
.nom{font:700 24px/1.15 var(--fd);overflow-wrap:anywhere}.tot{font:700 24px/1.15 var(--fd);text-align:right;white-space:nowrap}
.sub{color:var(--muted)}.der{text-align:right}
.tag{display:inline-block;border-radius:999px;padding:1px 10px;font-size:14px;font-weight:600;background:#e6e8e4;color:var(--ink)}
.tag.may{background:var(--sage);color:var(--sage-ink)}
.det{border-top:1px solid var(--line);padding:14px 16px}
.lns{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px}
.ln{display:grid;grid-template-columns:72px 1fr;gap:12px;align-items:center}
.ln img{width:72px;height:84px;object-fit:cover;border-radius:6px;background:var(--photo)}
.ln b{display:block}
.desc{margin:12px 0 0}
.acc{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}
.acc button[aria-pressed=true]{background:var(--sage);border-color:var(--sage);color:var(--sage-ink);font-weight:600}
.acc .bor{margin-left:auto;color:var(--red)}
.vacio{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:28px 18px;text-align:center;color:var(--muted)}
</style>
</head>
<body>
<?php if (!$adentro): ?>
<div class="puerta">
  <div class="logo">SALVA<span>STORE.</span></div>
  <form id="f">
    <h1 id="tit">Mis pedidos</h1>
    <div id="exp" hidden>Inventá una clave de 8 letras o números, o más. No se la pases a nadie.</div>
    <input type="text" name="username" value="salvastore" autocomplete="username" hidden>
    <label for="c1">Clave</label><input id="c1" type="password" autocomplete="current-password" required>
    <div id="dos" hidden><label for="c2">Repetí la clave</label><input id="c2" type="password" autocomplete="new-password"></div>
    <div class="err" id="err" role="alert"></div>
    <button class="pri" id="ir">Entrar</button>
  </form>
</div>
<script>
if(location.protocol==="http:"&&location.hostname!=="localhost"&&location.hostname!=="127.0.0.1")location.replace("https:"+location.href.slice(5));
const $=s=>document.querySelector(s),m=location.hash.match(/^#crear-([a-f0-9]+)$/);
if(m){$("#tit").textContent="Creá tu clave";$("#exp").hidden=$("#dos").hidden=false;$("#c1").autocomplete="new-password";$("#ir").textContent="Guardar y entrar"}
$("#c1").focus();
$("#f").onsubmit=async e=>{e.preventDefault();const er=$("#err");er.textContent="";
  if(m&&$("#c1").value!==$("#c2").value){er.textContent="Las dos claves no son iguales.";return}
  $("#ir").disabled=true;
  try{const r=await fetch("./",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(m?{q:"crear",cod:m[1],clave:$("#c1").value}:{q:"entrar",clave:$("#c1").value})});
    const j=await r.json();if(j.ok){location.replace(location.pathname);return}er.textContent=j.error||"No se pudo."}
  catch(x){er.textContent="No hay conexión. Probá de nuevo."}
  $("#ir").disabled=false};
</script>
<?php else: ?>
<div class="top"><div><div class="logo">SALVA<span>STORE.</span></div><button id="salir">Salir</button></div></div>
<div class="wrap">
  <h1>Mis pedidos</h1>
  <div id="aviso" role="status">Cargando…</div>
  <div class="tabs" id="tabs"></div>
  <input id="bus" type="search" placeholder="Buscar por nombre, lugar o prenda" aria-label="Buscar pedidos">
  <div id="lista" style="margin-top:14px"></div>
</div>
<script>
const $=s=>document.querySelector(s),money=n=>"$ "+Math.round(n).toLocaleString("es-AR");
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const EST={nuevo:"Nuevo",preparado:"Preparado",entregado:"Entregado"},TABS={todos:"Todos",nuevo:"Nuevos",preparado:"Preparados",entregado:"Entregados"};
let P=[],tab="todos",abiertos=new Set(),ult="";
const norm=s=>s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"");
const TZ="America/Argentina/Buenos_Aires",dia=d=>d.toLocaleDateString("es-AR",{timeZone:TZ});
const cuando=f=>{const d=new Date(f*1000),h=d.toLocaleTimeString("es-AR",{timeZone:TZ,hour:"2-digit",minute:"2-digit",hour12:false}),x=dia(d);
  return (x===dia(new Date())?"Hoy":x===dia(new Date(Date.now()-864e5))?"Ayer":x)+" · "+h};
async function api(o){const r=await fetch("./",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(o)});
  if(r.status===401){location.reload();throw 0}const j=await r.json();if(!j.ok)throw 0;return j}
function pintar(){
  const c={todos:P.length};for(const k in EST)c[k]=P.filter(p=>p.e===k).length;
  document.title=(c.nuevo?"("+c.nuevo+") ":"")+"Mis pedidos · SALVASTORE";
  $("#tabs").innerHTML=Object.keys(TABS).map(k=>`<button data-tab="${k}" aria-pressed="${k===tab}">${TABS[k]} (${c[k]})</button>`).join("");
  const q=norm($("#bus").value.trim());
  const v=P.filter(p=>(tab==="todos"||p.e===tab)&&(!q||norm([p.c,p.u,...p.l.map(l=>l[4]+" "+l[3])].join(" ")).includes(q)));
  $("#lista").innerHTML=v.length?v.map(p=>`<details class="ped ${esc(p.e)}" data-id="${esc(p.id)}"${abiertos.has(p.id)?" open":""}>
  <summary><span class="nom">${esc(p.c)}</span><span class="tot">${money(p.s-p.d)}</span>
  <span class="sub">${esc(p.u)} · ${p.n} ${p.n===1?"prenda":"prendas"}</span><span class="sub der">${cuando(p.f)}</span>
  <span><span class="tag${p.t==="may"?" may":""}">${p.t==="may"?"Mayorista":"Tienda"}</span> <span class="tag">${EST[p.e]||""}</span></span></summary>
  <div class="det"><div class="lns">${p.l.map(l=>`<div class="ln"><img loading="lazy" src="../img/${encodeURIComponent(l[0])}.webp" alt=""><div><b>${esc(l[4])}</b>${[l[2]&&"Talle "+esc(l[2]),esc(l[3])].filter(Boolean).join(" · ")}<br>${l[1]} u. × ${money(l[5])}</div></div>`).join("")}</div>
  ${p.d?`<p class="desc">Subtotal ${money(p.s)} · Descuento -${money(p.d)}</p>`:""}
  <div class="acc">${Object.keys(EST).map(k=>`<button data-e="${k}" aria-pressed="${p.e===k}">${EST[k]}</button>`).join("")}<button class="bor" data-b>Borrar</button></div></div></details>`).join("")
  :`<div class="vacio">${P.length?"No hay pedidos acá.":"Todavía no hay pedidos. Cuando un cliente toque «Enviar», aparece acá solo."}</div>`;
}
async function traer(){try{const j=await api({q:"lista"}),s=JSON.stringify(j.p);if(s!==ult){ult=s;P=j.p;pintar()}
  $("#aviso").textContent="Se actualiza solo. Última vez: "+new Date().toLocaleTimeString("es-AR",{timeZone:TZ,hour:"2-digit",minute:"2-digit",hour12:false})}
  catch(e){$("#aviso").textContent="No se pudo actualizar. Pruebo de nuevo en un ratito."}}
$("#tabs").onclick=e=>{const b=e.target.closest("[data-tab]");if(b){tab=b.dataset.tab;pintar()}};
$("#bus").oninput=pintar;
$("#lista").addEventListener("toggle",e=>{const d=e.target;if(d.dataset&&d.dataset.id){d.open?abiertos.add(d.dataset.id):abiertos.delete(d.dataset.id)}},true);
$("#lista").addEventListener("error",e=>{if(e.target.tagName==="IMG")e.target.style.visibility="hidden"},true);
$("#lista").onclick=async e=>{const b=e.target.closest("[data-e],[data-b]");if(!b)return;const id=b.closest(".ped").dataset.id;
  try{if("b" in b.dataset){if(!confirm("¿Borrar este pedido? No se puede recuperar."))return;await api({q:"borrar",id})}else await api({q:"estado",id,e:b.dataset.e});await traer()}
  catch(x){alert("No se pudo guardar. Probá de nuevo.")}};
$("#salir").onclick=async()=>{try{await api({q:"salir"})}catch(e){}location.reload()};
traer();setInterval(()=>{if(!document.hidden)traer()},30000);document.addEventListener("visibilitychange",()=>{if(!document.hidden)traer()});
</script>
<?php endif; ?>
</body>
</html>
