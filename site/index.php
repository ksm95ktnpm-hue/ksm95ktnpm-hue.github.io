<?php
declare(strict_types=1);
$yol = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (PHP_SAPI === 'cli-server') { // yalnızca bilgisayarda deneme için
    if (preg_match('~^/(inc|veri)(/|$)~', $yol)) { http_response_code(403); exit; }
    if ($yol !== '/' && is_file(__DIR__ . $yol)) return false;
}
require __DIR__ . '/inc/temel.php';
require __DIR__ . '/inc/kalip.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
if ($yol !== '/' && str_ends_with($yol, '/')) git(rtrim($yol, '/') ?: '/');
$p = explode('/', trim($yol, '/'));
$an = date('Y-m-d H:i');

function yok(): never { http_response_code(404); bas('Sayfa bulunamadı | İzmit Gündem', '', ['noindex' => 1]); echo '<div class="dar"><h1>Bu sayfa yok</h1><p>Haber kaldırılmış ya da adres yanlış yazılmış olabilir.</p><a class="dg" href="/">Ana sayfaya dön</a></div>'; son(); exit; }
function liste(string $bas, string $kosul, array $par, string $temel, array $o = []): void {
    global $an; $s = max(1, (int)($_GET['s'] ?? 1)); $n = 12;
    $w = "durum=1 AND tarih<=? AND $kosul"; $par = array_merge([$an], $par);
    $top = (int)sor("SELECT COUNT(*) FROM haber WHERE $w", $par)->fetchColumn();
    $l = sor("SELECT * FROM haber WHERE $w ORDER BY tarih DESC, id DESC LIMIT $n OFFSET " . ($s - 1) * $n, $par)->fetchAll();
    bas("$bas | İzmit Gündem", '', $o);
    echo '<div class="iki-kolon"><div><h1 class="bas">' . e($bas) . '</h1>' . ($temel === '/kategori/turkiye' ? turkiye_kutu() : '');
    if (!$l) echo '<p class="bos">Burada henüz haber yok. Yeni haber girildiğinde bu sayfada görünecek.</p>';
    echo '<div class="izgara iki">'; foreach ($l as $h) echo kart($h, '', true); echo '</div>';
    if ($top > $n) { echo '<nav class="sayfa" aria-label="Sayfalar">'; for ($i = 1; $i <= ceil($top / $n); $i++) echo '<a href="' . e($temel . (str_contains($temel, '?') ? '&' : '?') . 's=' . $i) . '"' . ($i === $s ? ' aria-current="page"' : '') . '>' . $i . '</a>'; echo '</nav>'; }
    echo '</div>'; yan(); echo '</div>'; son();
}

switch ($p[0]) {
case '':
    $man = sor('SELECT * FROM haber WHERE durum=1 AND manset=1 AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 6', [$an])->fetchAll();
    $id = array_column($man, 'id'); $in = $id ? implode(',', array_map('intval', $id)) : '0';
    $sonl = sor("SELECT * FROM haber WHERE durum=1 AND kategori<>'turkiye' AND tarih<=? AND id NOT IN ($in) ORDER BY tarih DESC, id DESC LIMIT 8", [$an])->fetchAll();
    bas('İzmit Gündem | İzmit ve Kocaeli haberleri');
    echo '<h1 class="gizli">İzmit ve Kocaeli haberleri</h1><div class="iki-kolon ilk">';
    if ($man) {
        echo '<section class="manset" aria-label="Manşet haberler"><div class="ray" tabindex="0">';
        foreach ($man as $i => $h) echo '<a class="kare" id="m' . ($i + 1) . '" href="' . hurl($h) . '"><img src="' . e(gorsel($h)) . '" width="1200" height="675" alt=""' . ($i ? ' loading="lazy"' : ' fetchpriority="high"') . '><div><span class="et">' . e(KATEGORI[$h['kategori']]) . '</span><h2>' . e($h['baslik']) . '</h2><p>' . e($h['ozet']) . '</p></div></a>';
        echo '</div><div class="nokta">'; foreach ($man as $i => $h) echo '<button type="button" data-i="' . $i . '" aria-label="' . ($i + 1) . '. manşet"' . ($i ? '' : ' aria-current="true"') . '>' . ($i + 1) . '</button>'; echo '</div></section>';
    }
    echo '<section class="hizli"><h2>Son haberler</h2>'; foreach (array_slice($sonl, 0, 4) as $h) echo kart($h, 'yatay'); echo '</section></div>';
    echo '<nav class="ilceler" aria-label="İlçeler">'; foreach (ILCE as $k => $v) echo "<a href=\"/ilce/$k\">$v</a>"; echo '</nav>';
    echo '<section class="izgara dort">'; foreach (array_slice($sonl, 4, 4) as $h) echo kart($h); echo '</section>';
    $spor = sor("SELECT * FROM haber WHERE durum=1 AND kategori='spor' AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 4", [$an])->fetchAll();
    if ($spor) { echo '</main><section class="spor"><div class="ic"><h2><a href="/kategori/spor">Spor</a></h2><div class="izgara dort">'; foreach ($spor as $h) echo kart($h); echo '</div></div></section><main class="ic">'; }
    $tr = sor("SELECT * FROM haber WHERE durum=1 AND kategori='turkiye' AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 4", [$an])->fetchAll();
    echo '<section class="tr"><h2><a href="/kategori/turkiye">Türkiye gündemi</a></h2><div class="izgara dort">'; foreach ($tr as $h) echo kart($h); echo '</div></section>' . turkiye_kutu();
    echo '<div class="iki-kolon"><div class="bloklar">';
    foreach (array_diff_key(KATEGORI, ['spor' => 1, 'turkiye' => 1]) as $k => $v) {
        $l = sor('SELECT * FROM haber WHERE durum=1 AND kategori=? AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 4', [$k, $an])->fetchAll(); if (!$l) continue;
        echo "<section><h2><a href=\"/kategori/$k\">$v</a></h2>" . kart($l[0]) . '<ul>'; foreach (array_slice($l, 1) as $h) echo '<li><a href="' . hurl($h) . '">' . e($h['baslik']) . '</a></li>'; echo '</ul></section>';
    }
    echo '</div>'; yan(); echo '</div>'; son(); break;

case 'haber':
    if (!preg_match('/-(\d+)$/', $p[1] ?? '', $m)) yok();
    $h = sor('SELECT * FROM haber WHERE id=? AND durum=1 AND tarih<=?', [$m[1], $an])->fetch() ?: yok();
    if ($yol !== hurl($h)) { header('Location: ' . hurl($h), true, 301); exit; }
    if (!preg_match('/bot|crawl|spider|preview|facebookexternal/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) sor('UPDATE haber SET okunma=okunma+1 WHERE id=?', [$h['id']]);
    $u = rtrim(ayar('site_url'), '/'); $iso = fn($t) => (new DateTime($t))->format('c');
    bas($h['baslik'] . ' | İzmit Gündem', $h['ozet'], ['tur' => 'article', 'gorsel' => gorsel($h), 'kat' => $h['kategori'], 'ld' => ['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $h['baslik'], 'description' => $h['ozet'], 'image' => [$u . gorsel($h)], 'datePublished' => $iso($h['tarih']), 'dateModified' => $iso(max($h['guncel'], $h['tarih'])), 'mainEntityOfPage' => $u . hurl($h), 'author' => ['@type' => 'Organization', 'name' => 'İzmit Gündem', 'url' => $u], 'publisher' => ['@type' => 'Organization', 'name' => 'İzmit Gündem', 'logo' => ['@type' => 'ImageObject', 'url' => $u . '/assets/ikon-512.png']]]]);
    echo '<div class="iki-kolon"><article class="haber"><p class="et"><a href="/kategori/' . $h['kategori'] . '">' . e(KATEGORI[$h['kategori']]) . '</a>' . ($h['ilce'] ? ' · <a href="/ilce/' . $h['ilce'] . '">' . e(ILCE[$h['ilce']]) . '</a>' : '') . '</p><h1>' . e($h['baslik']) . '</h1><p class="ozet">' . e($h['ozet']) . '</p><p class="zaman"><time datetime="' . e($iso($h['tarih'])) . '">' . tarih($h['tarih']) . '</time>' . ($h['guncel'] > $h['tarih'] ? ' · Güncellendi: <time datetime="' . e($iso($h['guncel'])) . '">' . tarih($h['guncel']) . '</time>' : '') . '</p>';
    echo '<figure><img src="' . e(gorsel($h)) . '" width="1200" height="675" alt="">' . (($n = foto_not($h)) !== '' ? '<figcaption>' . $n . '</figcaption>' : '') . '</figure><div class="govde">' . metin($h['icerik']) . '</div>'; reklam('ic');
    if ($h['kaynak']) { $ku = weburl($h['kaynak_url']); echo '<p class="kaynak">Kaynak: ' . ($ku ? '<a href="' . e($ku) . '" target="_blank" rel="noopener">' . e($h['kaynak']) . '</a>' : e($h['kaynak'])) . '</p>'; }
    $tam = rawurlencode($u . hurl($h)); $bt = rawurlencode($h['baslik']);
    echo '<div class="paylas"><span>Paylaş</span><a href="https://wa.me/?text=' . $bt . '%20' . $tam . '" target="_blank" rel="noopener">WhatsApp</a><a href="https://www.facebook.com/sharer/sharer.php?u=' . $tam . '" target="_blank" rel="noopener">Facebook</a><a href="https://twitter.com/intent/tweet?text=' . $bt . '&amp;url=' . $tam . '" target="_blank" rel="noopener">X</a><button type="button" id="kopya" data-u="' . e($u . hurl($h)) . '">Bağlantıyı kopyala</button></div>';
    $b = sor('SELECT * FROM haber WHERE durum=1 AND tarih<=? AND id<>? ORDER BY (kategori=?)+(ilce<>\'\' AND ilce=?) DESC, tarih DESC, id DESC LIMIT 4', [$an, $h['id'], $h['kategori'], $h['ilce']])->fetchAll();
    if ($b) { echo '<section class="benzer"><h2>İlgili haberler</h2><div class="izgara iki">'; foreach ($b as $x) echo kart($x); echo '</div></section>'; }
    echo '</article>'; yan((int)$h['id']); echo '</div>'; son(); break;

case 'kategori': $k = $p[1] ?? ''; if (!isset(KATEGORI[$k])) yok(); liste(KATEGORI[$k] . ' haberleri', 'kategori=?', [$k], "/kategori/$k", ['kat' => $k]); break;
case 'ilce': $k = $p[1] ?? ''; if (!isset(ILCE[$k])) yok(); liste(ILCE[$k] . ' haberleri', 'ilce=?', [$k], "/ilce/$k"); break;
case 'ara':
    $q = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 80);
    // SQLite Türkçe büyük/küçük harfi bilmediği için aramayı PHP'de sadeleştirilmiş metinle yapıyoruz
    db()->sqliteCreateFunction('sade', fn($s) => str_replace('-', ' ', slug((string)$s)), 1);
    $a = $q === '' ? '' : str_replace('-', ' ', slug($q));
    liste($q === '' ? 'Haberlerde ara' : "“{$q}” için sonuçlar", $q === '' ? '0' : "instr(sade(baslik||' '||ozet||' '||icerik), ?) > 0", $q === '' ? [] : [$a], '/ara?q=' . rawurlencode($q), ['noindex' => 1, 'q' => $q]); break;
case 'sayfa': require __DIR__ . '/inc/sayfalar.php'; break;
case 'panel': if (STATIK) yok(); require __DIR__ . '/inc/panel.php'; break;
case 'turkiye.json': require __DIR__ . '/inc/turkiye.php'; break;
case 'canli.json': require __DIR__ . '/inc/canli.php'; break;
case 'robots.txt': header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: /panel\nDisallow: /ara\nSitemap: " . rtrim(ayar('site_url'), '/') . "/sitemap.xml\n"; break;
case 'ads.txt': $ad = ayar('adsense'); if (!preg_match('/^ca-(pub-\d{10,20})$/', $ad, $m)) yok(); header('Content-Type: text/plain'); echo "google.com, {$m[1]}, DIRECT, f08c47fec0942fa0\n"; break;
case 'sitemap.xml':
    header('Content-Type: application/xml; charset=utf-8'); $u = e(rtrim(ayar('site_url'), '/')); echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . $u . '/</loc></url>';
    foreach (KATEGORI as $k => $v) echo "<url><loc>$u/kategori/$k</loc></url>"; foreach (ILCE as $k => $v) echo "<url><loc>$u/ilce/$k</loc></url>";
    foreach (sor('SELECT * FROM haber WHERE durum=1 AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 5000', [$an]) as $h) echo '<url><loc>' . $u . hurl($h) . '</loc><lastmod>' . substr(max($h['guncel'], $h['tarih']), 0, 10) . '</lastmod></url>'; echo '</urlset>'; break;
case 'rss.xml':
    header('Content-Type: application/rss+xml; charset=utf-8'); $u = e(rtrim(ayar('site_url'), '/')); echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>İzmit Gündem</title><link>' . $u . '</link><description>İzmit ve Kocaeli haberleri</description><language>tr</language>';
    foreach (sor('SELECT * FROM haber WHERE durum=1 AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 30', [$an]) as $h) echo '<item><title>' . e($h['baslik']) . '</title><link>' . $u . hurl($h) . '</link><guid>' . $u . hurl($h) . '</guid><description>' . e($h['ozet']) . '</description><pubDate>' . (new DateTime($h['tarih']))->format(DATE_RSS) . '</pubDate></item>'; echo '</channel></rss>'; break;
default: yok();
}
