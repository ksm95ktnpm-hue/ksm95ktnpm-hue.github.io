<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
define('KOK', dirname(__DIR__));
define('STATIK', getenv('STATIK') === '1'); // düz HTML üretilirken (panel ve sunucu formu yok)

const KATEGORI = ['gundem' => 'Gündem', 'turkiye' => 'Türkiye', 'asayis' => 'Asayiş', 'siyaset' => 'Siyaset', 'ekonomi' => 'Ekonomi', 'spor' => 'Spor', 'egitim' => 'Eğitim', 'yasam' => 'Yaşam', 'kultur-sanat' => 'Kültür Sanat'];
const ILCE = ['izmit' => 'İzmit', 'basiskele' => 'Başiskele', 'cayirova' => 'Çayırova', 'darica' => 'Darıca', 'derince' => 'Derince', 'dilovasi' => 'Dilovası', 'gebze' => 'Gebze', 'golcuk' => 'Gölcük', 'kandira' => 'Kandıra', 'karamursel' => 'Karamürsel', 'kartepe' => 'Kartepe', 'korfez' => 'Körfez'];
const AYAR = [
    'site_url' => 'https://www.izmitgundem.com', 'instagram' => 'https://www.instagram.com/izmitgundem',
    'eposta' => '', 'telefon' => '', 'adres' => '', 'sahibi' => '', 'sorumlu' => '', 'yer_saglayici' => '',
    'reklam_ust_gorsel' => '', 'reklam_ust_link' => '', 'reklam_yan_gorsel' => '', 'reklam_yan_link' => '', 'reklam_ic_gorsel' => '', 'reklam_ic_link' => '', 'adsense' => '',
    'form_eposta' => '', // doluysa form, okurun e-posta uygulamasını bu adrese yazılmış mesajla açar (adres sayfada görünür)
    'form_url' => '', // düz HTML sürümünde mesaj formunun gönderileceği adres
    'bildirim' => '', // okur mesajları buraya gelir, sitede görünmez
];

function db(): PDO {
    static $d;
    if ($d) return $d;
    // Dosya adı rastgele: .htaccess okumayan sunucuda bile adresi tahmin edilemez
    $f = glob(KOK . '/veri/site-*.sqlite')[0] ?? KOK . '/veri/site-' . bin2hex(random_bytes(12)) . '.sqlite';
    $d = new PDO('sqlite:' . $f, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $d->exec('PRAGMA busy_timeout=4000; PRAGMA foreign_keys=ON');
    $d->exec("CREATE TABLE IF NOT EXISTS haber(id INTEGER PRIMARY KEY AUTOINCREMENT, baslik TEXT NOT NULL, ozet TEXT NOT NULL, icerik TEXT NOT NULL, kategori TEXT NOT NULL, ilce TEXT NOT NULL DEFAULT '', gorsel TEXT NOT NULL DEFAULT '', gorsel_not TEXT NOT NULL DEFAULT '', kaynak TEXT NOT NULL DEFAULT '', kaynak_url TEXT NOT NULL DEFAULT '', durum INTEGER NOT NULL DEFAULT 1, manset INTEGER NOT NULL DEFAULT 0, son_dakika INTEGER NOT NULL DEFAULT 0, okunma INTEGER NOT NULL DEFAULT 0, tarih TEXT NOT NULL, guncel TEXT NOT NULL);
    CREATE INDEX IF NOT EXISTS haber_tarih ON haber(durum, tarih);
    CREATE TABLE IF NOT EXISTS kullanici(id INTEGER PRIMARY KEY, ad TEXT UNIQUE NOT NULL, parola TEXT NOT NULL, degistir INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS ayar(ad TEXT PRIMARY KEY, deger TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS mesaj(id INTEGER PRIMARY KEY AUTOINCREMENT, ad TEXT, iletisim TEXT, metin TEXT NOT NULL, tarih TEXT NOT NULL, okundu INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS deneme(tur TEXT NOT NULL, kim TEXT NOT NULL, zaman INTEGER NOT NULL)");
    return $d;
}
function sor(string $q, array $p = []): PDOStatement { $s = db()->prepare($q); $s->execute($p); return $s; }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ayar(string $k): string {
    static $a;
    $a ??= sor('SELECT ad, deger FROM ayar')->fetchAll(PDO::FETCH_KEY_PAIR) + AYAR;
    return $a[$k] ?? '';
}
function slug(string $s): string {
    $s = strtr($s, ['İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u', "'" => '', '’' => '']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'haber';
}
function hurl(array $h): string { return '/haber/' . slug($h['baslik']) . '-' . $h['id']; }
function gorsel(array $h): string { return $h['gorsel'] !== '' ? '/' . $h['gorsel'] : '/assets/foto/yil.jpg'; }
/** Arşiv fotoğraflarının lisans bilgisi: dosya yolu => [açıklama, çeken, lisans, lisans adresi, kaynak sayfa] */
function kunye_foto(): array { static $k; return $k ??= json_decode((string)@file_get_contents(KOK . '/assets/foto/kunye.json'), true) ?: []; }
function foto_not(array $h): string {
    $k = kunye_foto()[$h['gorsel']] ?? null; if (!$k) return e($h['gorsel_not']);
    return e(($h['gorsel_not'] ?: $k[0]) . ' ') . 'Fotoğraf: <a href="' . e($k[4]) . '" target="_blank" rel="noopener">' . e($k[1]) . '</a> / <a href="' . e($k[3]) . '" target="_blank" rel="noopener">' . e($k[2]) . '</a>';
}
function tarih(string $t, bool $saat = true): string {
    $ay = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $d = new DateTime($t);
    return $d->format('j ') . $ay[(int)$d->format('n')] . $d->format(' Y') . ($saat && $d->format('H:i') !== '00:00' ? $d->format(', H:i') : '');
}
function gun(): string { return ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'][(int)date('w')]; }
/** Instagram'da doğrudan mesaj penceresini açan bağlantı */
function instamesaj(): string { return preg_match('~instagram\.com/([\w.]+)~', ayar('instagram'), $m) ? 'https://ig.me/m/' . $m[1] : ayar('instagram'); }
function instadugme(): string { return '<a class="dg insta" href="' . e(instamesaj()) . '" target="_blank" rel="noopener">Instagram\'dan haber yolla</a>'; }
function weburl(string $u): string { return preg_match('~^https?://[^\s"<>]+$~i', $u) ? $u : ''; }
/** Düz metni güvenli HTML'e çevirir: boş satır = paragraf, "## " = ara başlık, "- " = madde. */
function metin(string $s): string {
    $o = '';
    foreach (preg_split('/\R\s*\R/', trim($s)) as $p) {
        $p = trim($p);
        if ($p === '') continue;
        if (str_starts_with($p, '## ')) $o .= '<h2>' . e(substr($p, 3)) . '</h2>';
        elseif (str_starts_with($p, '- ')) $o .= '<ul>' . implode('', array_map(fn($x) => '<li>' . e(preg_replace('/^-\s*/', '', trim($x))) . '</li>', preg_split('/\R/', $p))) . '</ul>';
        else $o .= '<p>' . nl2br(e($p)) . '</p>';
    }
    return $o;
}
function sinir(string $tur, int $en, int $sn): bool {
    $kim = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ig');
    sor('DELETE FROM deneme WHERE zaman < ?', [time() - 86400]);
    return (int)sor('SELECT COUNT(*) FROM deneme WHERE tur=? AND kim=? AND zaman>?', [$tur, $kim, time() - $sn])->fetchColumn() < $en;
}
function say(string $tur): void { sor('INSERT INTO deneme VALUES(?,?,?)', [$tur, hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ig'), time()]); }
function oturum(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('igoturum');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
function csrf(): string { oturum(); $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }
function csrf_kontrol(): void { oturum(); if (!hash_equals($_SESSION['csrf'] ?? '-', (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Oturum süresi doldu. Geri dönüp sayfayı yenileyin.'); } }
function git(string $u): never { header('Location: ' . $u, true, 303); exit; }
function al(string $u): string {
    if (!function_exists('curl_init')) return '';
    $c = curl_init($u); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_USERAGENT => 'YerelHaberSitesi/1.0 ' . ayar('site_url')]);
    $r = curl_exec($c); return is_string($r) && strlen($r) < 3e6 && curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200 ? $r : '';
}

/** Okurun mesajını sayfa sahibinin e-postasına yollar. Gitmezse mesaj yine panelde durur. */
function bildir(string $ad, string $iletisim, string $metin): bool {
    $kime = filter_var(ayar('bildirim'), FILTER_VALIDATE_EMAIL); if (!$kime || !function_exists('mail')) return false;
    $alan = preg_replace('/^www\./', '', (string)parse_url(ayar('site_url'), PHP_URL_HOST)) ?: 'localhost'; $kimden = "haber@$alan";
    $b = ['From' => mb_encode_mimeheader('İzmit Gündem', 'UTF-8') . " <$kimden>", 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
    if ($r = filter_var($iletisim, FILTER_VALIDATE_EMAIL)) $b['Reply-To'] = $r;
    $g = "Siteden yeni haber geldi.\n\nAd: " . ($ad ?: 'Yazılmamış') . "\nİletişim: " . ($iletisim ?: 'Yazılmamış') . "\n\n$metin\n\nPanelde gör: " . rtrim(ayar('site_url'), '/') . '/panel/mesajlar';
    return @mail($kime, mb_encode_mimeheader('Siteden haber: ' . mb_substr(preg_replace('/\s+/', ' ', $metin), 0, 50), 'UTF-8'), chunk_split(base64_encode($g)), $b, '-f' . $kimden);
}
