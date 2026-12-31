<?php
// Türkiye başlıkları: yalnızca başlık ve kaynağa bağlantı. 20 dk önbellek; ulaşılamazsa kutu görünmez.
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=600');
$f = KOK . '/veri/turkiye.json';
if (is_file($f) && time() - filemtime($f) < 1200) { readfile($f); exit; }
$o = ['k' => '', 'l' => []];
foreach (['Anadolu Ajansı' => 'https://www.aa.com.tr/tr/rss/default?cat=guncel', 'TRT Haber' => 'https://www.trthaber.com/manset_articles.rss'] as $ad => $u) {
    $x = @simplexml_load_string(al($u), 'SimpleXMLElement', LIBXML_NONET); if (!$x || !isset($x->channel->item)) continue;
    foreach ($x->channel->item as $i) { $t = trim(html_entity_decode(strip_tags((string)$i->title), ENT_QUOTES, 'UTF-8')); $l = weburl(trim((string)$i->link)); if ($t !== '' && $l) $o['l'][] = ['t' => mb_substr($t, 0, 160), 'u' => $l]; if (count($o['l']) >= 10) break; }
    if ($o['l']) { $o['k'] = $ad; break; }
}
// Kaynak cevap vermezse eldeki başlıkları en fazla 6 saat daha göster
if (!$o['l'] && is_file($f) && ($e = json_decode((string)file_get_contents($f), true)) && !empty($e['l']) && time() - ($e['z'] ?? 0) < 21600) $o = $e; elseif ($o['l']) $o['z'] = time();
$s = json_encode($o, JSON_UNESCAPED_UNICODE); @file_put_contents($f, $s, LOCK_EX); echo $s;
