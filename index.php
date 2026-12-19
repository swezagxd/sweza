<?php
declare(strict_types=1);

/*
 * COPY API — tüm kaynak API'leri tek çatı altında toplar.
 * Botlar/siteler kaynaklara değil, buraya bağlanır. Kaynak URL'leri dışarı sızmaz.
 *
 * Render ortam değişkenleri:
 *   API_KEY          (zorunlu)  yönetici anahtarı
 *   CLIENT_KEYS      (opsiyonel) botlara verilecek anahtarlar, virgülle: key1,key2
 *   CACHE_TTL        (opsiyonel) saniye, varsayılan 3
 *   UPSTREAM_TIMEOUT (opsiyonel) saniye, varsayılan 10
 *   EXTRA_SOURCES    (opsiyonel) JSON: [{"name":"X","url":"https://..."}]  (yeniden başlatmada kalıcı)
 *   DATA_DIR         (opsiyonel) Render Disk bağlarsan kalıcı klasör yolu
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Istanbul');
set_time_limit(40);

/* ═══════════════ SABİTLER ═══════════════ */

const APP_LABELS = [
    'whatsapp'  => 'WhatsApp',
    'telegram'  => 'Telegram',
    'imo'       => 'IMO',
    'facebook'  => 'Facebook',
    'bip'       => 'BiP',
    'instagram' => 'Instagram',
    'tiktok'    => 'TikTok',
    'google'    => 'Google',
    'diger'     => 'Diğer',
];

const PREFIX_MAP = [
    '1' => ['US', 'ABD / Kanada', '🇺🇸'],
    '77' => ['KZ', 'Kazakistan', '🇰🇿'],
    '7' => ['RU', 'Rusya', '🇷🇺'],
    '20' => ['EG', 'Mısır', '🇪🇬'],
    '212' => ['MA', 'Fas', '🇲🇦'],
    '213' => ['DZ', 'Cezayir', '🇩🇿'],
    '216' => ['TN', 'Tunus', '🇹🇳'],
    '218' => ['LY', 'Libya', '🇱🇾'],
    '220' => ['GM', 'Gambiya', '🇬🇲'],
    '221' => ['SN', 'Senegal', '🇸🇳'],
    '222' => ['MR', 'Moritanya', '🇲🇷'],
    '223' => ['ML', 'Mali', '🇲🇱'],
    '224' => ['GN', 'Gine', '🇬🇳'],
    '225' => ['CI', 'Fildişi Sahili', '🇨🇮'],
    '226' => ['BF', 'Burkina Faso', '🇧🇫'],
    '227' => ['NE', 'Nijer', '🇳🇪'],
    '228' => ['TG', 'Togo', '🇹🇬'],
    '229' => ['BJ', 'Benin', '🇧🇯'],
    '231' => ['LR', 'Liberya', '🇱🇷'],
    '232' => ['SL', 'Sierra Leone', '🇸🇱'],
    '233' => ['GH', 'Gana', '🇬🇭'],
    '234' => ['NG', 'Nijerya', '🇳🇬'],
    '235' => ['TD', 'Çad', '🇹🇩'],
    '237' => ['CM', 'Kamerun', '🇨🇲'],
    '243' => ['CD', 'Kongo', '🇨🇩'],
    '244' => ['AO', 'Angola', '🇦🇴'],
    '249' => ['SD', 'Sudan', '🇸🇩'],
    '251' => ['ET', 'Etiyopya', '🇪🇹'],
    '252' => ['SO', 'Somali', '🇸🇴'],
    '254' => ['KE', 'Kenya', '🇰🇪'],
    '255' => ['TZ', 'Tanzanya', '🇹🇿'],
    '256' => ['UG', 'Uganda', '🇺🇬'],
    '260' => ['ZM', 'Zambiya', '🇿🇲'],
    '263' => ['ZW', 'Zimbabve', '🇿🇼'],
    '27' => ['ZA', 'Güney Afrika', '🇿🇦'],
    '30' => ['GR', 'Yunanistan', '🇬🇷'],
    '31' => ['NL', 'Hollanda', '🇳🇱'],
    '32' => ['BE', 'Belçika', '🇧🇪'],
    '33' => ['FR', 'Fransa', '🇫🇷'],
    '34' => ['ES', 'İspanya', '🇪🇸'],
    '36' => ['HU', 'Macaristan', '🇭🇺'],
    '380' => ['UA', 'Ukrayna', '🇺🇦'],
    '381' => ['RS', 'Sırbistan', '🇷🇸'],
    '39' => ['IT', 'İtalya', '🇮🇹'],
    '40' => ['RO', 'Romanya', '🇷🇴'],
    '41' => ['CH', 'İsviçre', '🇨🇭'],
    '43' => ['AT', 'Avusturya', '🇦🇹'],
    '44' => ['GB', 'İngiltere', '🇬🇧'],
    '45' => ['DK', 'Danimarka', '🇩🇰'],
    '46' => ['SE', 'İsveç', '🇸🇪'],
    '47' => ['NO', 'Norveç', '🇳🇴'],
    '48' => ['PL', 'Polonya', '🇵🇱'],
    '49' => ['DE', 'Almanya', '🇩🇪'],
    '51' => ['PE', 'Peru', '🇵🇪'],
    '52' => ['MX', 'Meksika', '🇲🇽'],
    '53' => ['CU', 'Küba', '🇨🇺'],
    '54' => ['AR', 'Arjantin', '🇦🇷'],
    '55' => ['BR', 'Brezilya', '🇧🇷'],
    '56' => ['CL', 'Şili', '🇨🇱'],
    '57' => ['CO', 'Kolombiya', '🇨🇴'],
    '58' => ['VE', 'Venezuela', '🇻🇪'],
    '60' => ['MY', 'Malezya', '🇲🇾'],
    '61' => ['AU', 'Avustralya', '🇦🇺'],
    '62' => ['ID', 'Endonezya', '🇮🇩'],
    '63' => ['PH', 'Filipinler', '🇵🇭'],
    '65' => ['SG', 'Singapur', '🇸🇬'],
    '66' => ['TH', 'Tayland', '🇹🇭'],
    '81' => ['JP', 'Japonya', '🇯🇵'],
    '82' => ['KR', 'Güney Kore', '🇰🇷'],
    '84' => ['VN', 'Vietnam', '🇻🇳'],
    '855' => ['KH', 'Kamboçya', '🇰🇭'],
    '86' => ['CN', 'Çin', '🇨🇳'],
    '880' => ['BD', 'Bangladeş', '🇧🇩'],
    '90' => ['TR', 'Türkiye', '🇹🇷'],
    '91' => ['IN', 'Hindistan', '🇮🇳'],
    '92' => ['PK', 'Pakistan', '🇵🇰'],
    '93' => ['AF', 'Afganistan', '🇦🇫'],
    '94' => ['LK', 'Sri Lanka', '🇱🇰'],
    '95' => ['MM', 'Myanmar', '🇲🇲'],
    '961' => ['LB', 'Lübnan', '🇱🇧'],
    '962' => ['JO', 'Ürdün', '🇯🇴'],
    '963' => ['SY', 'Suriye', '🇸🇾'],
    '964' => ['IQ', 'Irak', '🇮🇶'],
    '965' => ['KW', 'Kuveyt', '🇰🇼'],
    '966' => ['SA', 'Suudi Arabistan', '🇸🇦'],
    '967' => ['YE', 'Yemen', '🇾🇪'],
    '971' => ['AE', 'BAE', '🇦🇪'],
    '977' => ['NP', 'Nepal', '🇳🇵'],
    '98' => ['IR', 'İran', '🇮🇷'],
    '992' => ['TJ', 'Tacikistan', '🇹🇯'],
    '993' => ['TM', 'Türkmenistan', '🇹🇲'],
    '994' => ['AZ', 'Azerbaycan', '🇦🇿'],
    '995' => ['GE', 'Gürcistan', '🇬🇪'],
    '996' => ['KG', 'Kırgızistan', '🇰🇬'],
    '998' => ['UZ', 'Özbekistan', '🇺🇿'],
];

/* ═══════════════ YARDIMCILAR ═══════════════ */

function cfg(string $key, string $default = ''): string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : (string)$v;
}

function respond($payload, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: no-store');
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;
    if (!empty($_GET['pretty'])) {
        $flags |= JSON_PRETTY_PRINT;
    }
    echo json_encode($payload, $flags);
    exit;
}

function digits($v): string
{
    return preg_replace('/\D+/', '', is_scalar($v) ? (string)$v : '') ?? '';
}

function sval($v): string
{
    return is_scalar($v) ? (string)$v : '';
}

/* ═══════════════ YETKİ ═══════════════ */

function request_key(): string
{
    if (isset($_GET['key'])) {
        return (string)$_GET['key'];
    }
    $h = function_exists('getallheaders') ? array_change_key_case((array)getallheaders(), CASE_LOWER) : [];
    if (!empty($h['x-api-key'])) {
        return (string)$h['x-api-key'];
    }
    if (!empty($h['authorization']) && stripos((string)$h['authorization'], 'bearer ') === 0) {
        return trim(substr((string)$h['authorization'], 7));
    }
    return '';
}

function require_auth(bool $adminOnly): void
{
    $admin = cfg('API_KEY');
    if ($admin === '') {
        respond(['status' => 'error', 'message' => 'Sunucuda API_KEY ayarlı değil (Render > Environment).'], 503);
    }
    $valid = [$admin];
    if (!$adminOnly) {
        foreach (explode(',', cfg('CLIENT_KEYS')) as $k) {
            $k = trim($k);
            if ($k !== '') {
                $valid[] = $k;
            }
        }
    }
    $given = request_key();
    foreach ($valid as $v) {
        if (hash_equals($v, $given)) {
            return;
        }
    }
    respond(['status' => 'error', 'message' => 'Geçersiz veya eksik API anahtarı.'], 401);
}

/* ═══════════════ DEPOLAMA ═══════════════ */

function data_dir(): string
{
    static $dir = null;
    if ($dir === null) {
        $dir = rtrim(cfg('DATA_DIR', sys_get_temp_dir() . '/copyapi'), '/');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
    return $dir;
}

function read_json(string $file, $default)
{
    $p = data_dir() . '/' . $file;
    if (!is_file($p)) {
        return $default;
    }
    $raw = @file_get_contents($p);
    if ($raw === false) {
        return $default;
    }
    $j = json_decode($raw, true);
    return $j === null ? $default : $j;
}

function write_json(string $file, $data): void
{
    $p = data_dir() . '/' . $file;
    $tmp = $p . '.' . getmypid() . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json !== false && @file_put_contents($tmp, $json, LOCK_EX) !== false) {
        @rename($tmp, $p);
    }
}

/* ═══════════════ KAYNAK (UPSTREAM) API'LER ═══════════════ */

function default_sources(): array
{
    $list = [
        ['id' => 1, 'name' => 'NumberPanel OTP',      'url' => 'https://numberpanel.tech/api/otp?count=200', 'active' => true],
        ['id' => 2, 'name' => 'NumberPanel Lifetime', 'url' => 'https://numberpanel.tech/api/lifetime',      'active' => true],
        ['id' => 3, 'name' => 'Container Server API', 'url' => 'http://194.238.28.236:8000/container',       'active' => true],
        ['id' => 4, 'name' => 'Xclusor Worker API',   'url' => 'https://otp.xclusor.workers.dev/',           'active' => true],
    ];
    $extra = json_decode(cfg('EXTRA_SOURCES', '[]'), true);
    if (is_array($extra)) {
        $urls = array_column($list, 'url');
        $nextId = 5;
        foreach ($extra as $e) {
            if (!is_array($e) || empty($e['url']) || in_array($e['url'], $urls, true)) {
                continue;
            }
            $list[] = [
                'id'     => $nextId++,
                'name'   => sval($e['name'] ?? '') ?: (string)parse_url((string)$e['url'], PHP_URL_HOST),
                'url'    => (string)$e['url'],
                'active' => true,
            ];
            $urls[] = $e['url'];
        }
    }
    return $list;
}

function load_sources(): array
{
    $s = read_json('sources.json', null);
    if (!is_array($s) || !$s) {
        $s = default_sources();
        write_json('sources.json', $s);
    }
    return array_values($s);
}

function save_sources(array $s): void
{
    write_json('sources.json', array_values($s));
}

/** SSRF koruması: localhost / iç ağ / link-local engellenir. $resolve=true ise DNS de çözülüp kontrol edilir. */
function is_safe_url(string $url, bool $resolve = true): bool
{
    $p = parse_url(trim($url));
    if (!is_array($p) || empty($p['scheme']) || empty($p['host'])) {
        return false;
    }
    if (!in_array(strtolower($p['scheme']), ['http', 'https'], true)) {
        return false;
    }
    $host = strtolower(trim($p['host'], '[]'));
    if ($host === 'localhost' || $host === '0.0.0.0' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return false;
    }
    $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return filter_var($host, FILTER_VALIDATE_IP, $flags) !== false;
    }
    if ($resolve) {
        $ip = gethostbyname($host);
        if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return filter_var($ip, FILTER_VALIDATE_IP, $flags) !== false;
        }
    }
    return true;
}

/** Tüm kaynakları aynı anda (paralel) çeker. Dönüş: [id => ['ok','http','ping','status','json','body']] */
function fetch_many(array $sources, int $timeout): array
{
    $out = [];
    $handles = [];
    $mh = curl_multi_init();

    foreach ($sources as $s) {
        $id = (int)$s['id'];
        if (!is_safe_url((string)$s['url'], false)) {
            $out[$id] = ['ok' => false, 'http' => 0, 'ping' => null, 'status' => 'Güvensiz URL 🚫', 'json' => null, 'body' => ''];
            continue;
        }
        $ch = curl_init((string)$s['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/122.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => ['Accept: application/json, text/plain, */*'],
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$id] = $ch;
    }

    $running = 0;
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running > 0 && curl_multi_select($mh, 1.0) === -1) {
            usleep(10000);
        }
    } while ($running > 0 && $st === CURLM_OK);

    foreach ($handles as $id => $ch) {
        $body = (string)curl_multi_getcontent($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $ping = (int)round(((float)curl_getinfo($ch, CURLINFO_TOTAL_TIME)) * 1000);
        $err  = curl_error($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $r = ['ok' => false, 'http' => $http, 'ping' => $ping, 'status' => '', 'json' => null, 'body' => $body];
        if ($err !== '' || $http === 0) {
            $r['ping'] = null;
            $r['status'] = 'Hata (' . substr($err !== '' ? $err : 'bağlantı', 0, 30) . ') 🔴';
        } elseif ($http !== 200) {
            $r['status'] = "HTTP $http 🔴";
        } else {
            $j = json_decode($body, true);
            if ($j === null && trim($body) !== 'null') {
                $r['status'] = 'JSON değil 🔴';
            } else {
                $r['ok'] = true;
                $r['json'] = $j;
            }
        }
        $out[$id] = $r;
    }
    curl_multi_close($mh);
    return $out;
}

/* ═══════════════ PARSER (bottaki parse_any_api_payload'ın PHP hali) ═══════════════ */

function parse_payload($data): array
{
    $records = [];
    if (empty($data) || !is_array($data)) {
        return $records;
    }

    if (!array_is_list($data)) {
        $picked = null;
        foreach (['data', 'records', 'messages', 'otps', 'result', 'items', 'sms', 'aaData', 'rows'] as $k) {
            if (isset($data[$k]) && is_array($data[$k]) && array_is_list($data[$k])) {
                $picked = $data[$k];
                break;
            }
        }
        if ($picked === null) {
            foreach ($data as $v) {
                if (is_array($v) && array_is_list($v)) {
                    $picked = $v;
                    break;
                }
            }
        }
        $data = $picked ?? [$data];
    }

    foreach ($data as $item) {
        if (!is_array($item)) {
            continue;
        }
        $platform = '';
        $number = '';
        $sms = '';
        $explicit = '';

        if (array_is_list($item)) {
            $n = count($item);
            if ($n >= 3) {
                $platform = sval($item[0]);
                $number   = sval($item[1]);
                $sms      = sval($item[2]);
                if (strlen(digits($number)) < 6 && strlen(digits($platform)) >= 7) {
                    [$number, $platform] = [$platform, $number];
                }
            } elseif ($n === 2) {
                $c0 = sval($item[0]);
                $c1 = sval($item[1]);
                if (strlen(digits($c0)) >= 7) {
                    $number = $c0;
                    $sms = $c1;
                } else {
                    $number = $c1;
                    $sms = $c0;
                }
            }
        } else {
            foreach (['number', 'phone', 'num', 'to', 'receiver', 'msisdn', 'no', 'telefon', 'numara', 'did'] as $nk) {
                if (!empty($item[$nk])) {
                    $cand = digits($item[$nk]);
                    if (strlen($cand) >= 7 && strlen($cand) <= 15) {
                        $number = $cand;
                        break;
                    }
                }
            }
            foreach (['message', 'sms', 'text', 'msg', 'body', 'content'] as $sk) {
                if (!empty($item[$sk])) {
                    $sms = sval($item[$sk]);
                    break;
                }
            }
            foreach (['platform', 'service', 'app', 'application', 'type', 'cli', 'sender'] as $pk) {
                if (!empty($item[$pk])) {
                    $platform = sval($item[$pk]);
                    break;
                }
            }
            foreach (['otp', 'code', 'pin'] as $ck) {
                if (!empty($item[$ck])) {
                    $explicit = sval($item[$ck]);
                    break;
                }
            }
        }

        $cn = digits($number);
        if (strlen($cn) >= 7 && strlen($cn) <= 15) {
            $records[] = ['platform' => $platform, 'number' => '+' . $cn, 'sms' => $sms, 'code' => $explicit];
        }
    }
    return $records;
}

function extract_code(string $sms, string $explicit = ''): string
{
    if ($explicit !== '') {
        $c = digits($explicit);
        if (strlen($c) >= 3 && strlen($c) <= 8) {
            return $c;
        }
    }
    if ($sms === '') {
        return '';
    }
    if (preg_match('/(?<!\d)(\d{3}[-\s]\d{3,4})(?!\d)/u', $sms, $m)) {
        return (string)preg_replace('/[-\s]/', '', $m[1]);
    }
    if (preg_match('/(?:code|kod|otp|pin|password|passcode|kode|codigo|верификац|验证码|인증번호|コード|کد|كود)[^\d]{0,12}(\d{4,8})/iu', $sms, $m)) {
        return $m[1];
    }
    if (preg_match('/(?:is|:|=)\s*(\d{4,8})(?!\d)/iu', $sms, $m)) {
        return $m[1];
    }
    if (preg_match('/(?<!\d)(\d{4,8})(?!\d)/u', $sms, $m)) {
        return $m[1];
    }
    return '';
}

function detect_app(string $platform, string $sms): string
{
    $c = strtolower($platform . ' ' . $sms);
    if (str_contains($c, 'telegram') || preg_match('/\btg\b/', $c)) {
        return 'telegram';
    }
    if (str_contains($c, 'whatsapp') || str_contains($c, 'whats') || str_contains($c, '11111') || str_contains($c, 'wa.me')) {
        return 'whatsapp';
    }
    if (str_contains($c, 'bip')) {
        return 'bip';
    }
    if (str_contains($c, 'imo')) {
        return 'imo';
    }
    if (str_contains($c, 'facebook') || preg_match('/\bfb\b/', $c) || str_contains($c, 'meta')) {
        return 'facebook';
    }
    if (str_contains($c, 'instagram') || preg_match('/\big\b/', $c)) {
        return 'instagram';
    }
    if (str_contains($c, 'tiktok')) {
        return 'tiktok';
    }
    if (str_contains($c, 'google') || str_contains($c, 'gmail') || str_contains($c, 'youtube')) {
        return 'google';
    }
    return 'diger';
}

function detect_country(string $digits): array
{
    foreach ([3, 2, 1] as $len) {
        $pref = substr($digits, 0, $len);
        if ($pref !== '' && isset(PREFIX_MAP[$pref])) {
            return PREFIX_MAP[$pref];
        }
    }
    $p3 = substr($digits, 0, 3);
    return ["C$p3", "Ülke (+$p3)", '🌍'];
}

/* ═══════════════ TOPLAMA MOTORU (tüm kaynaklar → tek liste) ═══════════════ */

function collect(bool $force = false): array
{
    $ttl = max(0, (int)cfg('CACHE_TTL', '3'));
    $cache = read_json('cache.json', null);
    if (!$force && $ttl > 0 && is_array($cache) && isset($cache['ts']) && (microtime(true) - (float)$cache['ts']) < $ttl) {
        $cache['cached'] = true;
        return $cache;
    }

    $timeout = max(3, (int)cfg('UPSTREAM_TIMEOUT', '10'));
    $active = array_values(array_filter(load_sources(), fn($s) => !empty($s['active'])));
    $results = fetch_many($active, $timeout);

    $records = [];
    $seen = [];
    $report = [];

    foreach ($active as $s) {
        $id = (int)$s['id'];
        $r = $results[$id] ?? ['ok' => false, 'ping' => null, 'status' => 'Sonuç yok 🔴', 'json' => null];
        $count = 0;
        if ($r['ok']) {
            foreach (parse_payload($r['json']) as $rec) {
                $dg = digits($rec['number']);
                $code = extract_code($rec['sms'], $rec['code']);
                $dedupe = $dg . '|' . $code . '|' . substr(md5($rec['sms']), 0, 8);
                if (isset($seen[$dedupe])) {
                    continue;
                }
                $seen[$dedupe] = true;
                [$cc, $cname, $flag] = detect_country($dg);
                $app = detect_app($rec['platform'], $rec['sms']);
                $records[] = [
                    'number'   => $rec['number'],
                    'app'      => $app,
                    'app_label'=> APP_LABELS[$app] ?? 'Diğer',
                    'cc'       => $cc,
                    'country'  => $cname,
                    'flag'     => $flag,
                    'platform' => $rec['platform'],
                    'sms'      => $rec['sms'],
                    'code'     => $code,
                    'source'   => $id,
                ];
                $count++;
            }
            $r['status'] = "Aktif ($count) 🟢";
        }
        $report[] = [
            'id'     => $id,
            'name'   => (string)$s['name'],
            'ok'     => (bool)$r['ok'],
            'status' => $r['status'],
            'ping'   => $r['ping'],
            'count'  => $count,
        ];
    }

    $pack = ['ts' => microtime(true), 'records' => $records, 'report' => $report];
    write_json('cache.json', $pack);
    $pack['cached'] = false;
    return $pack;
}

function filter_records(array $recs): array
{
    $app = strtolower(trim((string)($_GET['app'] ?? '')));
    $cc  = strtoupper(trim((string)($_GET['cc'] ?? '')));
    $src = (int)($_GET['source'] ?? 0);
    if ($app === '' && $cc === '' && $src === 0) {
        return array_values($recs);
    }
    return array_values(array_filter($recs, function ($r) use ($app, $cc, $src) {
        if ($app !== '' && $r['app'] !== $app) {
            return false;
        }
        if ($cc !== '' && $r['cc'] !== $cc) {
            return false;
        }
        if ($src !== 0 && $r['source'] !== $src) {
            return false;
        }
        return true;
    }));
}

function feed_meta(array $feed): array
{
    $total = count($feed['report']);
    $ok = count(array_filter($feed['report'], fn($x) => $x['ok']));
    return ['total' => $total, 'ok' => $ok, 'failed' => $total - $ok];
}

/* ═══════════════ ENDPOINT'LER ═══════════════ */

function handle_records(string $mode): void
{
    require_auth(false);
    $feed = collect(false);
    $recs = $feed['records'];
    if ($mode === 'otp') {
        $recs = array_values(array_filter($recs, fn($r) => $r['code'] !== ''));
    }
    $recs = filter_records($recs);
    $limit = min(max((int)($_GET['limit'] ?? 500), 1), 2000);
    $total = count($recs);
    respond([
        'status'       => 'ok',
        'count'        => min($total, $limit),
        'total'        => $total,
        'cached'       => (bool)$feed['cached'],
        'generated_at' => date('c', (int)$feed['ts']),
        'sources'      => feed_meta($feed),
        'data'         => array_slice($recs, 0, $limit),
    ]);
}

function handle_stock(): void
{
    require_auth(false);
    $feed = collect(false);
    $recs = filter_records($feed['records']);
    $per = min(max((int)($_GET['per_country'] ?? 400), 1), 5000);
    $apps = [];
    $flat = [];
    $seen = [];

    foreach ($recs as $r) {
        $k = $r['app'] . '|' . $r['number'];
        if (isset($seen[$k])) {
            continue;
        }
        $seen[$k] = true;
        $a = $r['app'];
        $cc = $r['cc'];
        if (!isset($apps[$a])) {
            $apps[$a] = ['label' => $r['app_label'], 'count' => 0, 'countries' => []];
        }
        if (!isset($apps[$a]['countries'][$cc])) {
            $apps[$a]['countries'][$cc] = ['name' => $r['country'], 'flag' => $r['flag'], 'count' => 0, 'numbers' => []];
        }
        if ($apps[$a]['countries'][$cc]['count'] >= $per) {
            continue;
        }
        $apps[$a]['countries'][$cc]['numbers'][] = $r['number'];
        $apps[$a]['countries'][$cc]['count']++;
        $apps[$a]['count']++;
        $flat[] = ['number' => $r['number'], 'app' => $a, 'cc' => $cc, 'country' => $r['country'], 'flag' => $r['flag']];
    }

    $base = [
        'status'       => 'ok',
        'total'        => count($flat),
        'cached'       => (bool)$feed['cached'],
        'generated_at' => date('c', (int)$feed['ts']),
        'sources'      => feed_meta($feed),
    ];
    if (!empty($_GET['flat'])) {
        $limit = min(max((int)($_GET['limit'] ?? 2000), 1), 10000);
        respond($base + ['data' => array_slice($flat, 0, $limit)]);
    }
    respond($base + ['apps' => $apps]);
}

function handle_sources(): void
{
    require_auth(true);
    $cache = read_json('cache.json', []);
    $rep = [];
    foreach ((array)($cache['report'] ?? []) as $x) {
        $rep[(int)$x['id']] = $x;
    }
    $list = [];
    foreach (load_sources() as $s) {
        $x = $rep[(int)$s['id']] ?? null;
        $list[] = [
            'id'     => (int)$s['id'],
            'name'   => $s['name'],
            'url'    => $s['url'],
            'active' => !empty($s['active']),
            'status' => $x['status'] ?? 'Bekleniyor ⏳',
            'ping'   => $x['ping'] ?? null,
            'count'  => $x['count'] ?? null,
        ];
    }
    respond(['status' => 'ok', 'count' => count($list), 'sources' => $list]);
}

function handle_test(): void
{
    require_auth(true);
    $feed = collect(true);
    respond([
        'status'  => 'ok',
        'records' => count($feed['records']),
        'sources' => $feed['report'],
    ]);
}

function handle_raw(): void
{
    require_auth(true);
    $id = (int)($_GET['id'] ?? 0);
    foreach (load_sources() as $s) {
        if ((int)$s['id'] === $id) {
            $res = fetch_many([$s], max(3, (int)cfg('UPSTREAM_TIMEOUT', '10')))[$id] ?? null;
            if (!$res || $res['body'] === '') {
                respond(['status' => 'error', 'message' => $res['status'] ?? 'Boş yanıt'], 502);
            }
            header('Content-Type: ' . ($res['ok'] ? 'application/json; charset=utf-8' : 'text/plain; charset=utf-8'));
            header('Cache-Control: no-store');
            echo $res['body'];
            exit;
        }
    }
    respond(['status' => 'error', 'message' => 'Kaynak bulunamadı.'], 404);
}

function handle_admin(string $action): void
{
    require_auth(true);
    $sources = load_sources();

    if ($action === 'add') {
        $url = trim((string)($_GET['url'] ?? $_POST['url'] ?? ''));
        $name = trim((string)($_GET['name'] ?? $_POST['name'] ?? ''));
        if (!is_safe_url($url, true)) {
            respond(['status' => 'error', 'message' => 'Geçersiz veya güvensiz URL.'], 400);
        }
        foreach ($sources as $s) {
            if ($s['url'] === $url) {
                respond(['status' => 'error', 'message' => 'Bu URL zaten ekli.'], 409);
            }
        }
        $newId = 1 + max(array_map(fn($s) => (int)$s['id'], $sources) ?: [0]);
        $sources[] = [
            'id'     => $newId,
            'name'   => $name !== '' ? $name : (string)parse_url($url, PHP_URL_HOST),
            'url'    => $url,
            'active' => true,
        ];
        save_sources($sources);
        respond(['status' => 'ok', 'message' => 'Eklendi.', 'id' => $newId, 'total' => count($sources)]);
    }

    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    $found = false;

    if ($action === 'toggle') {
        foreach ($sources as &$s) {
            if ((int)$s['id'] === $id) {
                $s['active'] = empty($s['active']);
                $found = true;
                $state = $s['active'];
            }
        }
        unset($s);
        if (!$found) {
            respond(['status' => 'error', 'message' => 'Kaynak bulunamadı.'], 404);
        }
        save_sources($sources);
        respond(['status' => 'ok', 'id' => $id, 'active' => $state]);
    }

    if ($action === 'del') {
        $kept = array_values(array_filter($sources, fn($s) => (int)$s['id'] !== $id));
        if (count($kept) === count($sources)) {
            respond(['status' => 'error', 'message' => 'Kaynak bulunamadı.'], 404);
        }
        save_sources($kept);
        respond(['status' => 'ok', 'message' => 'Silindi.', 'total' => count($kept)]);
    }

    respond(['status' => 'error', 'message' => 'Bilinmeyen işlem.'], 400);
}

/* ═══════════════ YÖNLENDİRİCİ ═══════════════ */

function route(): void
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = '/' . trim(is_string($path) ? $path : '/', '/');

    switch ($path) {
        case '/':
            respond([
                'name'      => 'Copy API',
                'status'    => 'ok',
                'endpoints' => ['/api/feed', '/api/otp', '/api/stock', '/health'],
            ]);
        case '/health':
            respond(['status' => 'ok', 'time' => date('c')]);
        case '/api/feed':
            handle_records('feed');
        case '/api/otp':
            handle_records('otp');
        case '/api/stock':
            handle_stock();
        case '/api/sources':
            handle_sources();
        case '/api/test':
            handle_test();
        case '/api/raw':
            handle_raw();
        case '/admin/add':
            handle_admin('add');
        case '/admin/toggle':
            handle_admin('toggle');
        case '/admin/del':
            handle_admin('del');
        default:
            respond(['status' => 'error', 'message' => 'Bulunamadı.'], 404);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: X-API-Key, Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    http_response_code(204);
    exit;
}

try {
    route();
} catch (Throwable $e) {
    error_log('[CopyAPI] ' . $e->getMessage());
    respond(['status' => 'error', 'message' => 'Sunucu hatası.'], 500);
}
