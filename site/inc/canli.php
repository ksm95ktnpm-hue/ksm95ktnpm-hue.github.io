<?php
// Üst çubuk: hava (MET Norway) ve kur (TCMB). 30 dk önbellek; ulaşılamazsa çubukta gösterilmez.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');
$f = KOK . '/veri/canli.json';
if (is_file($f) && time() - filemtime($f) < 1800) { readfile($f); exit; }
$o = [];
$j = json_decode(al('https://api.met.no/weatherapi/locationforecast/2.0/compact?lat=40.77&lon=29.94'), true);
$t = $j['properties']['timeseries'][0]['data']['instant']['details']['air_temperature'] ?? null;
if (is_numeric($t)) $o[] = 'İzmit ' . round((float)$t) . '°';
$x = @simplexml_load_string(al('https://www.tcmb.gov.tr/kurlar/today.xml'), 'SimpleXMLElement', LIBXML_NONET);
if ($x) foreach (['USD' => 'Dolar', 'EUR' => 'Euro'] as $k => $v) { $r = $x->xpath("//Currency[@Kod='$k']/ForexSelling"); if ($r && (float)$r[0] > 0) $o[] = $v . ' ' . number_format((float)$r[0], 2, ',', '.'); }
$s = json_encode($o, JSON_UNESCAPED_UNICODE);
// Sonuç boşsa da kısa süre sakla ki her ziyarette yeniden denenmesin
@file_put_contents($f, $s, LOCK_EX); if (!$o) @touch($f, time() - 1500);
echo $s;
