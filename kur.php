<?php
// Siteyi düz HTML olarak üretir: php kur.php [adres] -> _site/
// Haberler icerik/haberler.json, ayarlar icerik/ayarlar.json dosyasında durur.
$K = __DIR__; $C = "$K/_site"; $T = sys_get_temp_dir() . '/ig-kur-' . getmypid(); $port = 8123;
$url = rtrim($argv[1] ?? getenv('SITE_URL') ?: 'https://www.izmitgundem.com', '/');
exec('rm -rf ' . escapeshellarg($C)); mkdir($C, 0755, true);
exec('cp -r ' . escapeshellarg("$K/site") . ' ' . escapeshellarg($T), $o, $r); if ($r) exit("kopyalanamadı\n");
@mkdir("$T/veri"); array_map('unlink', glob("$T/veri/*.sqlite") ?: []);
define('IG_URL', $url);
require "$T/inc/temel.php";
$H = json_decode(file_get_contents("$K/icerik/haberler.json"), true, 512, JSON_THROW_ON_ERROR); $gor = [];
foreach ($H as $h) {
    foreach (['id', 'baslik', 'ozet', 'icerik', 'kategori', 'tarih'] as $a) if (empty($h[$a])) exit("HATA: haberde $a eksik: " . ($h['baslik'] ?? '?') . "\n");
    if (isset($gor[$h['id']]) || !isset(KATEGORI[$h['kategori']]) || (!empty($h['ilce']) && !isset(ILCE[$h['ilce']])) || (!empty($h['gorsel']) && !is_file("$T/{$h['gorsel']}"))) exit("HATA: numara, kategori, ilçe veya görsel yanlış: {$h['baslik']}\n");
    $gor[$h['id']] = 1;
    sor('INSERT INTO haber(id,baslik,ozet,icerik,kategori,ilce,gorsel,gorsel_not,kaynak,kaynak_url,durum,manset,son_dakika,tarih,guncel) VALUES(?,?,?,?,?,?,?,?,?,?,1,?,?,?,?)', [$h['id'], $h['baslik'], $h['ozet'], $h['icerik'], $h['kategori'], $h['ilce'] ?? '', $h['gorsel'] ?? '', $h['gorsel_not'] ?? '', $h['kaynak'] ?? '', $h['kaynak_url'] ?? '', (int)!empty($h['manset']), (int)!empty($h['son_dakika']), $h['tarih'], $h['guncel'] ?? $h['tarih']]);
}
foreach (['site_url' => $url] + json_decode(file_get_contents("$K/icerik/ayarlar.json"), true) as $a => $d) sor('INSERT INTO ayar VALUES(?,?)', [$a, $d]);
$s = proc_open(['php', '-S', "127.0.0.1:$port", 'index.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $b, $T, ['STATIK' => '1', 'PATH' => getenv('PATH')] + getenv());
$al = function (string $y) use ($port) { $c = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 40, 'follow_location' => 0, 'user_agent' => 'bot']]); $g = @file_get_contents("http://127.0.0.1:$port$y", false, $c); preg_match('/\d{3}/', $http_response_header[0] ?? '', $m); return [(int)($m[0] ?? 0), (string)$g]; };
for ($i = 0; $i < 50 && $al('/robots.txt')[0] !== 200; $i++) usleep(100000);
$sira = ['/']; $bitti = []; $hata = 0;
while ($sira) {
    $y = array_shift($sira); if (isset($bitti[$y])) continue; $bitti[$y] = 1; [$kod, $g] = $al($y);
    if ($kod !== 200) { echo "HATA $kod $y\n"; $hata++; continue; }
    preg_match_all('~href="(/(?:haber|kategori|ilce|sayfa)/[^"#?]*(?:\?s=\d+)?)"~', $g, $m); foreach ($m[1] as $x) if (!isset($bitti[$x])) $sira[] = $x;
    $g = preg_replace('~(href="/(?:kategori|ilce)/[\w-]+)\?s=1"~', '$1"', $g); $g = preg_replace('~(href="/(?:kategori|ilce)/[\w-]+)\?s=(\d+)"~', '$1/s$2"', $g);
    $d = $C . preg_replace('~\?s=(\d+)$~', '/s$1', $y); if ($y === '/') $d = $C; if (!is_dir($d)) mkdir($d, 0755, true); file_put_contents("$d/index.html", $g);
}
foreach (['/robots.txt', '/sitemap.xml', '/rss.xml', '/canli.json', '/turkiye.json'] as $y) { [$kod, $g] = $al($y); if ($kod !== 200) { echo "HATA $kod $y\n"; $hata++; } file_put_contents($C . $y, $g); }
if (($a = $al('/ads.txt'))[0] === 200) file_put_contents("$C/ads.txt", $a[1]);
file_put_contents("$C/404.html", $al('/yok-boyle-sayfa')[1]);
mkdir("$C/ara"); file_put_contents("$C/ara/index.html", $al('/ara')[1]);
file_put_contents("$C/ara.json", json_encode(array_map(fn($h) => ['b' => $h['baslik'], 'o' => $h['ozet'], 'u' => hurl($h), 'm' => str_replace('-', ' ', slug($h['baslik'] . ' ' . $h['ozet'] . ' ' . $h['icerik']))], sor('SELECT * FROM haber WHERE tarih<=? ORDER BY tarih DESC, id DESC', [date('Y-m-d H:i')])->fetchAll()), JSON_UNESCAPED_UNICODE));
exec('cp -r ' . escapeshellarg("$K/site/assets") . ' ' . escapeshellarg("$C/assets")); @unlink("$C/assets/panel.css"); @unlink("$C/assets/panel.js");
file_put_contents("$C/.nojekyll", ''); if (is_file("$K/CNAME")) copy("$K/CNAME", "$C/CNAME");
proc_terminate($s); exec('rm -rf ' . escapeshellarg($T)); echo count($bitti) . " sayfa, hata: $hata\n"; exit($hata ? 1 : 0);
