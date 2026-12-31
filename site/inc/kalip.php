<?php
function bas(string $baslik, string $ozet = '', array $o = []): void {
    $u = rtrim(ayar('site_url'), '/'); $yol = $o['yol'] ?? strtok($_SERVER['REQUEST_URI'], '?'); $g = $u . ($o['gorsel'] ?? '/assets/ikon-512.png');
    $ozet = $ozet ?: 'İzmit ve Kocaeli\'den güncel haberler: gündem, asayiş, siyaset, ekonomi, Kocaelispor ve 12 ilçeden gelişmeler.';
    $sd = sor("SELECT * FROM haber WHERE durum=1 AND son_dakika=1 AND tarih<=? ORDER BY tarih DESC, id DESC LIMIT 5", [date('Y-m-d H:i')])->fetchAll();
    $ad = ayar('adsense'); ?>
<!doctype html>
<html lang="tr"<?= STATIK ? ' data-statik="1"' : '' ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($baslik) ?></title><meta name="description" content="<?= e($ozet) ?>">
<?php if (!empty($o['noindex'])): ?><meta name="robots" content="noindex"><?php else: ?><link rel="canonical" href="<?= e($u . $yol) ?>"><?php endif ?>
<meta property="og:site_name" content="İzmit Gündem"><meta property="og:locale" content="tr_TR"><meta property="og:type" content="<?= $o['tur'] ?? 'website' ?>"><meta property="og:title" content="<?= e($baslik) ?>"><meta property="og:description" content="<?= e($ozet) ?>"><meta property="og:url" content="<?= e($u . $yol) ?>"><meta property="og:image" content="<?= e($g) ?>"><meta name="twitter:card" content="summary_large_image">
<script src="/assets/tema.js?v=<?= @filemtime(KOK . '/assets/tema.js') ?>"></script><meta name="theme-color" content="#38393a"><link rel="icon" href="/assets/favicon.png"><link rel="apple-touch-icon" href="/assets/ikon-180.png"><link rel="alternate" type="application/rss+xml" title="İzmit Gündem" href="/rss.xml">
<link rel="preload" href="/assets/figtree-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="/assets/site.css?v=<?= @filemtime(KOK . '/assets/site.css') ?>">
<?php if (preg_match('/^ca-pub-\d{10,20}$/', $ad)): ?><script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= $ad ?>" crossorigin="anonymous"></script><?php endif ?>
<?php if (!empty($o['ld'])): ?><script type="application/ld+json"><?= json_encode($o['ld'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif ?>
</head><body>
<a class="atla" href="#icerik">İçeriğe geç</a>
<div class="ust"><div class="ic"><span><?= tarih(date('Y-m-d'), false) . '<span class="gunad"> ' . gun() . '</span>' ?></span><span id="canli" hidden></span><nav aria-label="Kısa bağlantılar"><a href="/sayfa/haber-gonder">Haber gönder</a><a href="/sayfa/kunye">Künye</a><a href="/sayfa/reklam">Reklam</a><button type="button" class="tema">Görünüm: Otomatik</button></nav></div></div>
<header class="ana"><div class="ic"><a class="logo" href="/" aria-label="İzmit Gündem ana sayfa"><img class="gunduz" src="/assets/logo.png" width="644" height="732" alt="İzmit Gündem"><img class="gece" src="/assets/logo-beyaz.png" width="644" height="732" alt="İzmit Gündem"></a>
<?php reklam('ust') ?>
<form class="ara" action="/ara" role="search"><label class="gizli" for="q">Haberlerde ara</label><input id="q" name="q" type="search" placeholder="Haberlerde ara" value="<?= e($o['q'] ?? '') ?>" maxlength="80"><button>Ara</button></form></div></header>
<nav class="menu" aria-label="Kategoriler"><div class="ic"><a href="/"<?= $yol === '/' ? ' aria-current="page"' : '' ?>>Ana sayfa</a><?php foreach (KATEGORI as $k => $v) echo '<a href="/kategori/' . $k . '"' . (($o['kat'] ?? '') === $k ? ' aria-current="page"' : '') . '>' . $v . '</a>' ?></div></nav>
<?php if ($sd): ?><div class="sondk"><div class="ic"><b>Son dakika</b><div><?php foreach ($sd as $h) echo '<a href="' . hurl($h) . '">' . e($h['baslik']) . '</a>' ?></div></div></div><?php endif ?>
<main id="icerik" class="ic">
<?php }
function reklam(string $y): void {
    $g = ayar("reklam_{$y}_gorsel"); if (!$g) return; $l = weburl(ayar("reklam_{$y}_link"));
    echo '<aside class="rek rek-' . $y . '"><small>Reklam</small>' . ($l ? '<a href="' . e($l) . '" rel="sponsored noopener" target="_blank">' : '') . '<img src="/' . e($g) . '" alt="Reklam">' . ($l ? '</a>' : '') . '</aside>';
}
function kart(array $h, string $s = '', bool $ozet = false): string {
    return '<article class="kart ' . $s . '"><a href="' . hurl($h) . '"><img src="' . e(gorsel($h)) . '" width="1200" height="675" loading="lazy" alt=""><div><span class="et">' . e(KATEGORI[$h['kategori']] ?? '') . ($h['ilce'] ? ' · ' . e(ILCE[$h['ilce']] ?? '') : '') . '</span><h3>' . e($h['baslik']) . '</h3>' . ($ozet ? '<p>' . e($h['ozet']) . '</p>' : '') . '<time datetime="' . e(substr($h['tarih'], 0, 10)) . '">' . tarih($h['tarih'], false) . '</time></div></a></article>';
}
function yan(int $haric = 0): void {
    $n = date('Y-m-d H:i'); $top = (int)sor('SELECT COALESCE(SUM(okunma),0) FROM haber')->fetchColumn();
    $ok = $top >= 100; // yeterli okunma yokken "çok okunan" demiyoruz
    $l = sor('SELECT * FROM haber WHERE durum=1 AND tarih<=? AND id<>? ORDER BY ' . ($ok ? 'okunma DESC, ' : '') . 'tarih DESC, id DESC LIMIT 6', [$n, $haric])->fetchAll();
    echo '<aside class="yan"><section><h2>' . ($ok ? 'Çok okunanlar' : 'Son eklenenler') . '</h2><ol>';
    foreach ($l as $h) echo '<li><a href="' . hurl($h) . '">' . e($h['baslik']) . '</a></li>';
    echo '</ol></section>'; reklam('yan');
    echo '<section class="hizmet"><h2>Kentte lazım olur</h2>';
    foreach (['Nöbetçi eczaneler' => 'https://www.haberturk.com/nobetci-eczaneler/kocaeli', 'Hava durumu' => 'https://www.mgm.gov.tr/tahmin/il-ve-ilceler.aspx?il=Kocaeli', 'Namaz vakitleri' => 'https://namazvakitleri.diyanet.gov.tr', 'Otobüs ve tramvay' => 'https://www.e-komobil.com', 'Su kesintileri' => 'https://www.isu.gov.tr', 'Son depremler' => 'https://deprem.afad.gov.tr/last-earthquakes.html'] as $a => $u) echo '<a href="' . $u . '" target="_blank" rel="noopener">' . $a . '</a>';
    echo '</section><section class="ihbar"><h2>Haberin mi var?</h2><p>Mahallende olanı bize yaz, araştırıp haber yapalım.</p><div class="ikidg"><a class="dg" href="/sayfa/haber-gonder">E-postayla gönder</a>' . instadugme() . '</div></section></aside>';
}
function turkiye_kutu(): string { return '<section class="trson" id="trson" hidden><h2>Türkiye\'den son başlıklar</h2><p></p><ul></ul></section>'; }
function son(): void { ?>
</main>
<footer><div class="ic"><div><img src="/assets/logo-beyaz.png" width="644" height="732" alt="İzmit Gündem" loading="lazy"><p>2016'dan beri İzmit ve Kocaeli'nin gündemi.</p><a class="dg" href="<?= e(ayar('instagram')) ?>" target="_blank" rel="noopener">Instagram'da takip et</a></div>
<nav aria-label="Kategoriler"><h2>Haberler</h2><?php foreach (KATEGORI as $k => $v) echo "<a href=\"/kategori/$k\">$v</a>" ?></nav>
<nav aria-label="İlçeler" class="iki"><h2>İlçeler</h2><?php foreach (ILCE as $k => $v) echo "<a href=\"/ilce/$k\">$v</a>" ?></nav>
<nav aria-label="Kurumsal"><h2>Kurumsal</h2><a href="/sayfa/kunye">Künye ve iletişim</a><a href="/sayfa/reklam">Reklam</a><a href="/sayfa/haber-gonder">Haber gönder</a><a href="/sayfa/yayin-ilkeleri">Yayın ilkeleri</a><a href="/sayfa/fotograflar">Fotoğraf kaynakları</a><a href="/sayfa/gizlilik">Gizlilik</a><a href="/rss.xml">RSS</a></nav></div>
<div class="ic alt">© <?= date('Y') ?> İzmit Gündem. Haberler kaynak gösterilerek ve bağlantı verilerek paylaşılabilir.</div></footer>
<script src="/assets/site.js?v=<?= @filemtime(KOK . '/assets/site.js') ?>" defer></script></body></html>
<?php }
