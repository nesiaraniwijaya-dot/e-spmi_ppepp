<?php
/**
 * Application Constants & Configuration
 * SPMI PPEPP UNIKA Soegijapranata (SCU)
 */

// Set Standard Timezone: Waktu Indonesia Barat (WIB / UTC+7)
date_default_timezone_set('Asia/Jakarta');

if (!defined('APP_NAME')) {
    define('APP_NAME', 'SISTA 2');
    define('APP_LONG_NAME', 'Sistem Informasi Penjaminan Mutu Internal (PPEPP)');
    define('INSTITUTION_NAME', 'Universitas Katolik Soegijapranata');
    define('INSTITUTION_SHORT', 'UNIKA Soegijapranata / SCU');
    define('LPM_NAME', 'Lembaga Penjaminan Mutu (LPM)');
    define('APP_VERSION', '1.0.0');

    // Paths
    define('ROOT_PATH', dirname(__DIR__));
    define('UPLOAD_PATH', ROOT_PATH . '/uploads');
    define('DOC_UPLOAD_PATH', UPLOAD_PATH . '/documents');
    define('LOGO_UPLOAD_PATH', UPLOAD_PATH . '/logos');
    define('AVATAR_UPLOAD_PATH', UPLOAD_PATH . '/avatars');

    // Ensure upload directories exist
    if (!is_dir(UPLOAD_PATH)) @mkdir(UPLOAD_PATH, 0777, true);
    if (!is_dir(DOC_UPLOAD_PATH)) @mkdir(DOC_UPLOAD_PATH, 0777, true);
    if (!is_dir(LOGO_UPLOAD_PATH)) @mkdir(LOGO_UPLOAD_PATH, 0777, true);
    if (!is_dir(AVATAR_UPLOAD_PATH)) @mkdir(AVATAR_UPLOAD_PATH, 0777, true);

    // Image Optimizer & WebP Converter
    require_once ROOT_PATH . '/core/ImageOptimizer.php';

    // Dukungan pembacaan file .env jika tersedia di root project
    if (file_exists(ROOT_PATH . '/.env')) {
        $env_lines = @file(ROOT_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($env_lines) {
            foreach ($env_lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '#') === 0) continue;
                if (strpos($line, '=') !== false) {
                    list($env_key, $env_val) = explode('=', $line, 2);
                    $env_key = trim($env_key);
                    $env_val = trim($env_val, " \t\n\r\0\x0B\"'");
                    if (getenv($env_key) === false) {
                        putenv("$env_key=$env_val");
                        $_ENV[$env_key] = $env_val;
                        $_SERVER[$env_key] = $env_val;
                    }
                }
            }
        }
    }

    // Load env variables if available
    $envConfig = file_exists(__DIR__ . '/env.php') ? (require __DIR__ . '/env.php') : [];

    // Deteksi Host & Environment Lokal vs Production
    $hostRaw = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $hostClean = strtolower(preg_replace('/:\d+$/', '', $hostRaw));
    $isLocalEnv = empty($hostClean)
        || in_array($hostClean, ['localhost', '127.0.0.1', '::1'])
        || str_ends_with($hostClean, '.test')
        || str_ends_with($hostClean, '.local');

    // Base URL Detection (Prioritaskan setting env, deteksi SSL, Reverse Proxy, Cloudflare, & Production Auto-HTTPS)
    if (!empty($envConfig['BASE_URL'])) {
        $baseUrl = rtrim($envConfig['BASE_URL'], '/');
    } else {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['REQUEST_SCHEME']) && strtolower($_SERVER['REQUEST_SCHEME']) === 'https')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && str_contains(strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']), 'https'))
            || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
            || (isset($_SERVER['HTTP_X_URL_SCHEME']) && strtolower($_SERVER['HTTP_X_URL_SCHEME']) === 'https')
            || (isset($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) === 'on')
            || (isset($_SERVER['HTTP_CF_VISITOR']) && str_contains($_SERVER['HTTP_CF_VISITOR'], 'https'))
            || (!$isLocalEnv); // Di server online / domain resmi (seperti ppepp.unika.ac.id), wajib selalu HTTPS
        $protocol = $isHttps ? "https://" : "http://";
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseUrl = rtrim($protocol . $hostRaw . $scriptName, '/');
    }
    define('BASE_URL', $baseUrl);

    // Google SSO (OAuth 2.0) Configuration
    if (!defined('GOOGLE_CLIENT_ID')) {
        define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: ($_ENV['GOOGLE_CLIENT_ID'] ?? ($_SERVER['GOOGLE_CLIENT_ID'] ?? ($envConfig['GOOGLE_CLIENT_ID'] ?? ''))));
    }
    if (!defined('GOOGLE_CLIENT_SECRET')) {
        define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: ($_ENV['GOOGLE_CLIENT_SECRET'] ?? ($_SERVER['GOOGLE_CLIENT_SECRET'] ?? ($envConfig['GOOGLE_CLIENT_SECRET'] ?? ''))));
    }

    // Redirect URI Google OAuth
    $oauthRedirect = BASE_URL . '/auth/google/callback';
    if (!$isLocalEnv && !str_starts_with($oauthRedirect, 'https://')) {
        $oauthRedirect = preg_replace('/^http:\/\//i', 'https://', $oauthRedirect);
    }
    define('GOOGLE_REDIRECT_URI', $oauthRedirect);
}

// Global Environment Detection Function
function is_localhost(): bool {
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? '');
    if ($host !== '') {
        $hostClean = preg_replace('/:\d+$/', '', $host);
        return in_array($hostClean, ['localhost', '127.0.0.1', '::1'])
            || str_ends_with($hostClean, '.test')
            || str_ends_with($hostClean, '.local');
    }
    return (php_sapi_name() === 'cli');
}

// Adaptif Error Reporting: Aktif di Localhost, Aman di Hosting
if (is_localhost()) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Global Helper Functions
function base_url(string $path = ''): string {
    if ($path === '') {
        return BASE_URL;
    }
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    if (preg_match('#^https?://#i', $clean)) {
        return $path;
    }
    if (!str_contains($clean, '?') && str_starts_with($clean, 'uploads/')) {
        $segments = array_map(static function (string $seg): string {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                return $seg;
            }
            return rawurlencode(rawurldecode($seg));
        }, explode('/', $clean));
        $clean = implode('/', $segments);
    }
    return BASE_URL . '/' . $clean;
}

function asset(string $path): string {
    $fullPath = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $version = file_exists($fullPath) ? filemtime($fullPath) : '1.0';
    return BASE_URL . '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

function redirect(string $path): void {
    header("Location: " . base_url($path));
    exit;
}

function csrf_field(): string {
    return '';
}

function sanitize(string $data): string {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function format_date(?string $date, string $format = 'd M Y'): string {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

function format_file_size(mixed $bytes): string {
    if (empty($bytes)) return '-';
    if (!is_numeric($bytes)) return (string)$bytes;
    $bytes = (float)$bytes;
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Resolves avatar image URL (supports Google profile picture URL or local uploaded file)
 */
function user_avatar_url(?string $avatar): ?string {
    if (empty($avatar)) return null;
    $avatar = trim($avatar);
    if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
        return $avatar;
    }
    if (file_exists(ROOT_PATH . '/' . $avatar)) {
        return base_url($avatar);
    }
    return null;
}

function siklus_badge(string $siklus): string {
    $colors = [
        'penetapan' => 'badge-penetapan',
        'pelaksanaan' => 'badge-pelaksanaan',
        'evaluasi' => 'badge-evaluasi',
        'pengendalian' => 'badge-pengendalian',
        'peningkatan' => 'badge-peningkatan',
    ];
    $labels = [
        'penetapan' => 'Penetapan (P1)',
        'pelaksanaan' => 'Pelaksanaan (P2)',
        'evaluasi' => 'Evaluasi (E)',
        'pengendalian' => 'Pengendalian (P3)',
        'peningkatan' => 'Peningkatan (P4)',
    ];
    $cls = $colors[$siklus] ?? 'badge-secondary';
    $lbl = $labels[$siklus] ?? ucfirst($siklus);
    return "<span class=\"badge {$cls}\">{$lbl}</span>";
}

function review_status_badge(string $status): string {
    return match($status) {
        'perlu_perbaikan' => '<span class="badge rounded-pill badge-status-perbaikan px-2.5 py-1.5" style="background:#FEE2E2 !important; color:#991B1B !important; border:1px solid #FCA5A5 !important; font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;"><i class="fas fa-triangle-exclamation" style="color:#DC2626 !important;"></i> Perlu Perbaikan</span>',
        'sudah_diperbaiki' => '<span class="badge rounded-pill badge-status-review-ulang px-2.5 py-1.5" style="background:#FEF3C7 !important; color:#92400E !important; border:1px solid #FCD34D !important; font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;"><i class="fas fa-rotate" style="color:#D97706 !important;"></i> Perlu Review Ulang</span>',
        'sesuai' => '<span class="badge rounded-pill badge-status-sesuai px-2.5 py-1.5" style="background:#DCFCE7 !important; color:#166534 !important; border:1px solid #86EFAC !important; font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;"><i class="fas fa-circle-check" style="color:#15803D !important;"></i> Sesuai Standar</span>',
        'draft' => '<span class="badge rounded-pill badge-status-draft px-2.5 py-1.5" style="background:#F1F5F9 !important; color:#334155 !important; border:1px solid #CBD5E1 !important; font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;"><i class="fas fa-pencil" style="color:#64748B !important;"></i> Draf Dokumen</span>',
        default => '<span class="badge rounded-pill badge-status-belum px-2.5 py-1.5" style="background:#FFFBEB !important; color:#92400E !important; border:1px solid #FDE68A !important; font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;"><i class="fas fa-clock" style="color:#D97706 !important;"></i> Belum Direview</span>'
    };
}

function normalize_external_url(string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^(?:https?://|/|mailto:|tel:)#i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    return $url;
}

function parse_external_links(?string $raw): array {
    if (!$raw) return [];
    $raw = trim($raw);
    if ($raw === '') return [];

    if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $result = [];
            foreach ($decoded as $item) {
                if (is_array($item) && !empty($item['url'])) {
                    $normUrl = normalize_external_url((string)$item['url']);
                    if ($normUrl === '') continue;
                    $result[] = [
                        'url' => $normUrl,
                        'label' => trim($item['label'] ?? ''),
                        'folder_name' => trim($item['folder_name'] ?? ''),
                        'narasi' => trim($item['narasi'] ?? ''),
                        'can_download_public' => (int)($item['can_download_public'] ?? 0),
                        'sub_bidang_ids' => !empty($item['sub_bidang_ids']) && is_array($item['sub_bidang_ids']) 
                            ? array_values(array_filter(array_map('intval', $item['sub_bidang_ids']))) 
                            : []
                    ];
                } elseif (is_string($item) && trim($item) !== '') {
                    $normUrl = normalize_external_url($item);
                    if ($normUrl === '') continue;
                    $result[] = [
                        'url' => $normUrl,
                        'narasi' => '',
                        'can_download_public' => 0,
                        'sub_bidang_ids' => []
                    ];
                }
            }
            if (!empty($result)) return $result;
        }
    }

    $lines = preg_split('/[\r\n]+/', $raw);
    $result = [];
    foreach ($lines as $line) {
        $normUrl = normalize_external_url($line);
        if ($normUrl !== '') {
            $result[] = [
                'url' => $normUrl,
                'narasi' => '',
                'can_download_public' => 0,
                'sub_bidang_ids' => []
            ];
        }
    }
    return $result;
}

/**
 * Validasi tautan berkas dokumen luar (khusus Google Drive/Docs).
 * Tautan folder TIDAK DIPERBOLEHKAN, wajib berupa tautan langsung ke file dokumen.
 *
 * @param string|null $url
 * @return string|null Pesan error jika tidak valid, null jika valid.
 */
function validate_document_external_url(?string $url): ?string {
    if (!$url) return null;
    $url = trim($url);
    if ($url === '') return null;

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return 'Format tautan berkas tidak valid. Harap gunakan URL lengkap (contoh: https://...).';
    }

    // Pengecekan khusus ekosistem Google Drive / Docs (mendukung segmen akun /u/0/, Google Forms /d/e/, open?id=, uc?id=)
    if (preg_match('/(drive|docs|drive\.usercontent)\.google\.com/i', $url)) {
        // Larang keras tautan folder
        if (preg_match('/\/folders\//i', $url) || preg_match('/drive\/.*folders/i', $url)) {
            return 'Tautan berupa FOLDER Google Drive tidak diperbolehkan. Harap buka file dokumen di dalam Google Drive, lalu salin tautan file spesifik tersebut (contoh: https://drive.google.com/file/d/...).';
        }

        // Pastikan mengarah ke dokumen/file spesifik
        $isDocOrFile = preg_match('/(?:\/u\/\d+)?\/(file|document|spreadsheets|presentation|forms|drawings)(?:\/u\/\d+)?\/d\/(?:e\/)?[a-zA-Z0-9_-]+/i', $url)
                    || preg_match('/(?:drive|drive\.usercontent)\.google\.com\/(?:open|uc|download)\?(?:.*&)?id=[a-zA-Z0-9_-]+/i', $url);

        if (!$isDocOrFile) {
            return 'Tautan Google Drive harus berupa link dokumen/file langsung (contoh: drive.google.com/file/d/..., docs.google.com/document/d/...), bukan tautan folder atau halaman utama Google Drive.';
        }
    }

    return null;
}

function is_unika_user_logged_in(): bool {
    if (!class_exists('Auth') || !Auth::check()) {
        return false;
    }
    // Setiap akun yang terdaftar dalam sistem dan berhasil login berhak atas akses penuh dokumen
    return true;
}

function is_user_logged_in(): bool {
    return is_unika_user_logged_in();
}

/**
 * Mendapatkan seluruh konfigurasi beranda publik (cache per request)
 */
function get_landing_settings(): array {
    static $settingsCache = null;
    if ($settingsCache !== null) {
        return $settingsCache;
    }
    $settingsCache = [];
    try {
        if (class_exists('Database')) {
            $db = Database::getInstance()->getConnection();
            $rows = $db->query("SELECT setting_key, setting_value FROM landing_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
            if (is_array($rows)) {
                $legacyReplacements = [
                    'footer_brand_title' => [
                        'matches' => ['PETRA', 'MITRA'],
                        'value'   => 'SISTA 2',
                    ],
                    'footer_brand_sub' => [
                        'matches' => ['PEmantauan Tahapan PPEPP & Rencana Aksi'],
                        'value'   => 'Monitoring dan Implementasi Tahapan PPEPP & Rencana Aksi',
                    ],
                    'footer_desc' => [
                        'matches' => [
                            'PETRA adalah Pengawal Mutu dalam Mewujudkan Perbaikan Berkelanjutan.',
                            'PETRA = PEmantauan Tahapan PPEPP & Rencana Aksi. PETRA adalah Pengawal Mutu dalam Mewujudkan Perbaikan Berkelanjutan.',
                            'MITRA adalah Pengawal Mutu dalam Mewujudkan Perbaikan Berkelanjutan.',
                            'MITRA = Monitoring dan Implementasi Tahapan PPEPP & Rencana Aksi. MITRA adalah Pengawal Mutu dalam Mewujudkan Perbaikan Berkelanjutan.',
                            'SISTA 2 = Monitoring dan Implementasi Tahapan PPEPP & Rencana Aksi. SISTA 2 adalah Pengawal Mutu dalam Mewujudkan Perbaikan Berkelanjutan.',
                        ],
                        'value'   => '',
                    ],
                    'footer_siklus_heading' => [
                        'matches' => ['5 Siklus PPEPP PETRA', '5 Siklus PPEPP MITRA'],
                        'value'   => '5 Siklus PPEPP SISTA 2',
                    ],
                ];

                $stmtSync = null;
                foreach ($legacyReplacements as $key => $rule) {
                    if (array_key_exists($key, $rows)) {
                        $currentTrimmed = trim((string)$rows[$key]);
                        if (in_array($currentTrimmed, $rule['matches'], true)) {
                            $rows[$key] = $rule['value'];
                            try {
                                if ($stmtSync === null) {
                                    $stmtSync = $db->prepare("UPDATE landing_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
                                }
                                $stmtSync->execute([$rule['value'], $key]);
                            } catch (\Throwable $syncErr) {
                                // Abaikan jika DB read-only; nilai yang sudah dinormalisasi tetap dipakai saat render
                            }
                        }
                    }
                }

                $settingsCache = $rows;
            }
        }
    } catch (\Throwable $e) {
        $settingsCache = [];
    }
    return $settingsCache;
}

/**
 * Mendapatkan nilai pengaturan beranda dengan fallback default aman
 */
function get_landing_setting(string $key, string $default = ''): string {
    $settings = get_landing_settings();
    if (isset($settings[$key]) && trim($settings[$key]) !== '') {
        return $settings[$key];
    }
    return $default;
}

/**
 * Mendapatkan peta seluruh sub bidang standar terindeks ID
 */
function get_all_sub_bidang_map(): array {
    static $mapCache = null;
    if ($mapCache !== null) return $mapCache;
    $mapCache = [];
    try {
        if (class_exists('Database')) {
            $db = Database::getInstance()->getConnection();
            $rows = $db->query("
                SELECT sb.id, sb.bidang_id, sb.kode_sub_bidang, sb.nama_sub_bidang, b.nama_bidang, b.kode_bidang
                FROM sub_bidang_standar sb
                LEFT JOIN bidang_standar b ON sb.bidang_id = b.id
                WHERE sb.is_active = 1
                ORDER BY b.id ASC, sb.id ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $mapCache[(int)$r['id']] = $r;
            }
        }
    } catch (\Throwable $e) {
        $mapCache = [];
    }
    return $mapCache;
}

/**
 * Render label badge standar mutu (Nama standar langsung tanpa kode)
 */
function render_sub_standar_badges($subIds = null, array $customMap = null): string {
    if (empty($subIds)) return '';
    if (is_string($subIds)) {
        $decoded = json_decode($subIds, true);
        if (is_array($decoded)) {
            $subIds = $decoded;
        } elseif (is_numeric($subIds) || !empty(trim($subIds))) {
            $subIds = [(int)$subIds];
        } else {
            return '';
        }
    } elseif (is_numeric($subIds)) {
        $subIds = [(int)$subIds];
    }
    if (!is_array($subIds) || empty($subIds)) return '';

    $map = $customMap ?? get_all_sub_bidang_map();
    $html = '';
    foreach ($subIds as $sId) {
        $sId = (int)$sId;
        if (!isset($map[$sId])) continue;
        $item = $map[$sId];
        $name = htmlspecialchars($item['nama_sub_bidang'] ?? '');
        $html .= '<span class="badge rounded-pill px-2 py-0.5 d-inline-flex align-items-center border shadow-2xs me-1 mb-0.5 text-wrap text-start" style="background:#EFF6FF; color:#1D4ED8; border-color:#BFDBFE !important; font-size:0.68rem; font-weight:600; line-height:1.3; white-space: normal !important; max-width:100%; word-break:break-word;" title="' . $name . '"><i class="fas fa-bookmark text-primary opacity-75 me-1 flex-shrink-0" style="font-size:0.65rem;"></i><span>' . $name . '</span></span>';
    }
    return $html;
}

/**
 * Analisis adaptif standar SPMI dan bidang untuk sebuah dokumen
 * Mengumpulkan seluruh sub_bidang_ids dari file lampiran, link eksternal, atau dokumen induk
 * dan mengembalikan HTML adaptif yang rapi agar tidak menumpuk di baris tabel.
 */
function get_doc_adaptive_standards_and_bidang(array $doc, array $subBidangMap = null): array {
    $map = $subBidangMap ?? get_all_sub_bidang_map();
    $files = $doc['files'] ?? [];
    $gdriveLinks = parse_external_links($doc['external_link'] ?? '');
    
    $fileBreakdown = [];
    $allSubIds = [];
    $bidangIds = [];

    if (!empty($doc['bidang_id'])) {
        $bidangIds[] = (int)$doc['bidang_id'];
    }

    if (!empty($files)) {
        foreach ($files as $idx => $f) {
            $fName = $f['file_name'] ?? ('Berkas ' . ($idx + 1));
            $rawSubs = $f['sub_bidang_ids'] ?? null;
            $subIds = [];
            if (!empty($rawSubs)) {
                $subIds = is_array($rawSubs) ? $rawSubs : json_decode($rawSubs, true);
                if (!is_array($subIds)) $subIds = is_numeric($rawSubs) ? [(int)$rawSubs] : [];
            }
            $subIds = array_values(array_filter(array_map('intval', $subIds)));
            if (empty($subIds) && !empty($doc['sub_bidang_id'])) {
                $subIds = [(int)$doc['sub_bidang_id']];
            }
            $fileBreakdown[] = [
                'type' => 'file',
                'title' => $fName,
                'sub_ids' => $subIds
            ];
            foreach ($subIds as $sid) {
                $allSubIds[] = $sid;
            }
        }
    }

    if (!empty($gdriveLinks)) {
        foreach ($gdriveLinks as $idx => $l) {
            $lTitle = !empty($l['narasi']) ? $l['narasi'] : ('Tautan GDrive #' . ($idx + 1));
            $subIds = $l['sub_bidang_ids'] ?? [];
            if (!is_array($subIds)) $subIds = [];
            $subIds = array_values(array_filter(array_map('intval', $subIds)));
            if (empty($subIds) && !empty($doc['sub_bidang_id'])) {
                $subIds = [(int)$doc['sub_bidang_id']];
            }
            $fileBreakdown[] = [
                'type' => 'link',
                'title' => $lTitle,
                'sub_ids' => $subIds
            ];
            foreach ($subIds as $sid) {
                $allSubIds[] = $sid;
            }
        }
    }

    if (empty($fileBreakdown) && !empty($doc['sub_bidang_id'])) {
        $sid = (int)$doc['sub_bidang_id'];
        $allSubIds[] = $sid;
        $fileBreakdown[] = [
            'type' => 'doc',
            'title' => $doc['nama_dokumen'] ?? 'Dokumen',
            'sub_ids' => [$sid]
        ];
    }

    $allSubIds = array_values(array_unique(array_filter($allSubIds)));

    $uniqueStandards = [];
    $uniqueBidangs = [];
    foreach ($allSubIds as $sId) {
        if (isset($map[$sId])) {
            $sName = $map[$sId]['nama_sub_bidang'] ?? '';
            $bName = $map[$sId]['nama_bidang'] ?? '';
            $bId = (int)($map[$sId]['bidang_id'] ?? 0);
            if ($sName) $uniqueStandards[$sId] = $sName;
            if ($bName && !in_array($bName, $uniqueBidangs, true)) {
                $uniqueBidangs[] = $bName;
            }
            if ($bId > 0 && !in_array($bId, $bidangIds, true)) {
                $bidangIds[] = $bId;
            }
        }
    }

    if (empty($uniqueBidangs) && !empty($doc['nama_bidang'])) {
        $uniqueBidangs[] = $doc['nama_bidang'];
    }

    // 1. Render Standards HTML (Adaptive Pill & Dropdown)
    $standardsHtml = '';
    $stdCount = count($uniqueStandards);
    if ($stdCount === 1) {
        $firstId = array_key_first($uniqueStandards);
        $firstName = htmlspecialchars($uniqueStandards[$firstId]);
        $standardsHtml = '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs me-1 mb-1" style="background:#EFF6FF; color:#1D4ED8; border-color:#BFDBFE !important; font-size:0.74rem; font-weight:600; line-height:1.4;" title="' . $firstName . '"><i class="fas fa-bookmark text-primary opacity-75 me-1.5 flex-shrink-0" style="font-size:0.7rem;"></i><span class="text-truncate" style="max-width:240px;">' . $firstName . '</span></span>';
    } elseif ($stdCount > 1) {
        $firstId = array_key_first($uniqueStandards);
        $firstName = htmlspecialchars($uniqueStandards[$firstId]);
        $remainingCount = $stdCount - 1;

        $dropdownItemsHtml = '';
        foreach ($fileBreakdown as $fb) {
            $fTitle = htmlspecialchars($fb['title']);
            $fIcon = $fb['type'] === 'file' ? 'fa-file-pdf text-danger' : 'fa-link text-primary';
            $fStdBadges = '';
            if (!empty($fb['sub_ids'])) {
                foreach ($fb['sub_ids'] as $sId) {
                    if (isset($map[$sId])) {
                        $fStdBadges .= '<span class="badge bg-light text-primary border me-1 mb-1" style="font-size:0.7rem;"><i class="fas fa-bookmark me-1 opacity-75"></i>' . htmlspecialchars($map[$sId]['nama_sub_bidang']) . '</span>';
                    }
                }
            } else {
                $fStdBadges = '<span class="badge bg-light text-muted border me-1 mb-1" style="font-size:0.7rem;">Standar Umum</span>';
            }

            $dropdownItemsHtml .= '<li class="mb-2 pb-2 border-bottom border-light">';
            $dropdownItemsHtml .= '<div class="fw-semibold text-dark text-truncate mb-1" style="font-size:0.75rem;" title="' . $fTitle . '"><i class="fas ' . $fIcon . ' me-1"></i>' . $fTitle . '</div>';
            $dropdownItemsHtml .= '<div class="d-flex flex-wrap align-items-center">' . $fStdBadges . '</div>';
            $dropdownItemsHtml .= '</li>';
        }

        $standardsHtml = '<div class="d-inline-flex flex-wrap align-items-center gap-1 mt-1">';
        $standardsHtml .= '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs me-0.5" style="background:#EFF6FF; color:#1D4ED8; border-color:#BFDBFE !important; font-size:0.74rem; font-weight:600; line-height:1.4;" title="' . $firstName . '"><i class="fas fa-bookmark text-primary opacity-75 me-1.5 flex-shrink-0" style="font-size:0.7rem;"></i><span class="text-truncate" style="max-width:200px;">' . $firstName . '</span></span>';
        $standardsHtml .= '<div class="dropdown d-inline-block">';
        $standardsHtml .= '<button type="button" class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs dropdown-toggle btn-link text-decoration-none" style="background:#F0FDF4; color:#15803D; border-color:#BBF7D0 !important; font-size:0.74rem; font-weight:600; cursor:pointer;" data-bs-toggle="dropdown" aria-expanded="false" title="Klik untuk melihat rincian standar per berkas">';
        $standardsHtml .= '<i class="fas fa-layer-group me-1.5 text-success" style="font-size:0.7rem;"></i><span>+' . $remainingCount . ' Standar Berkas</span>';
        $standardsHtml .= '</button>';
        $standardsHtml .= '<ul class="dropdown-menu dropdown-menu-start shadow-lg border-0 p-2.5 rounded-3" style="min-width: 290px; max-width: min(92vw, 380px); font-size: 0.78rem;">';
        $standardsHtml .= '<li class="dropdown-header text-muted fw-bold px-1 py-1" style="font-size: 0.68rem; letter-spacing: 0.4px;">RINCIAN STANDAR PER BERKAS:</li>';
        $standardsHtml .= $dropdownItemsHtml;
        $standardsHtml .= '</ul>';
        $standardsHtml .= '</div>';
        $standardsHtml .= '</div>';
    }

    // 2. Render Bidang HTML (Single vs Multi-Bidang Dropdown)
    $bidangHtml = '';
    $bCount = count($uniqueBidangs);
    if ($bCount <= 1) {
        $singleBidang = !empty($uniqueBidangs) ? $uniqueBidangs[0] : ($doc['nama_bidang'] ?: 'Umum / Lainnya');
        $bidangHtml = '<div class="fw-semibold text-dark mb-0.5" style="font-size:0.85rem;">' . htmlspecialchars($singleBidang) . '</div>';
    } else {
        $bidangItemsHtml = '';
        foreach ($uniqueBidangs as $bName) {
            $bidangItemsHtml .= '<li class="px-2 py-1 text-dark fw-semibold d-flex align-items-center gap-2" style="font-size:0.76rem;"><i class="fas fa-check-circle text-success" style="font-size:0.7rem;"></i><span>' . htmlspecialchars($bName) . '</span></li>';
        }

        $bidangHtml = '<div class="d-flex flex-column align-items-start gap-1">';
        $bidangHtml .= '<div class="dropdown d-inline-block">';
        $bidangHtml .= '<button type="button" class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs dropdown-toggle btn-link text-decoration-none" style="background:#F5F3FF; color:#6D28D9; border-color:#DDD6FE !important; font-size:0.74rem; font-weight:600; cursor:pointer;" data-bs-toggle="dropdown" aria-expanded="false" title="Klik untuk rincian bidang yang tercakup">';
        $bidangHtml .= '<i class="fas fa-cubes me-1.5 text-purple" style="font-size:0.7rem;"></i><span>Multi-Bidang (' . $bCount . ')</span>';
        $bidangHtml .= '</button>';
        $bidangHtml .= '<ul class="dropdown-menu dropdown-menu-start shadow-lg border-0 p-2.5 rounded-3" style="min-width: 250px; font-size: 0.78rem;">';
        $bidangHtml .= '<li class="dropdown-header text-muted fw-bold px-1 py-1" style="font-size: 0.68rem;">BIDANG TERCAKUP:</li>';
        $bidangHtml .= $bidangItemsHtml;
        $bidangHtml .= '</ul>';
        $bidangHtml .= '</div>';
        $bidangHtml .= '<div class="text-muted text-truncate" style="font-size: 0.72rem; max-width: 175px;" title="' . htmlspecialchars(implode(', ', $uniqueBidangs)) . '">' . htmlspecialchars(implode(', ', $uniqueBidangs)) . '</div>';
        $bidangHtml .= '</div>';
    }

    return [
        'standards_count' => $stdCount,
        'bidang_count' => $bCount,
        'standards_html' => $standardsHtml,
        'bidang_html' => $bidangHtml,
        'bidang_ids' => array_values(array_unique(array_filter($bidangIds))),
        'standards_text' => implode(' ', $uniqueStandards),
        'unique_standards' => $uniqueStandards,
        'unique_bidangs' => $uniqueBidangs
    ];
}

/**
 * Sinkronisasi sub bidang untuk berkas ppepp_document_files
 */
function sync_file_sub_bidang(PDO $pdo, int $fileId, array $subBidangIds): void {
    $subBidangIds = array_values(array_unique(array_filter(array_map('intval', $subBidangIds))));
    $pdo->prepare("UPDATE ppepp_document_files SET sub_bidang_ids = ? WHERE id = ?")
        ->execute([json_encode($subBidangIds), $fileId]);

    $pdo->prepare("DELETE FROM ppepp_document_file_sub_bidang WHERE document_file_id = ?")->execute([$fileId]);
    if (!empty($subBidangIds)) {
        $stmtIns = $pdo->prepare("INSERT INTO ppepp_document_file_sub_bidang (document_file_id, sub_bidang_id) VALUES (?, ?)");
        foreach ($subBidangIds as $sId) {
            $stmtIns->execute([$fileId, $sId]);
        }
    }
}

/**
 * Sinkronisasi seluruh sub bidang untuk dokumen induk ppepp_documents
 */
function sync_document_sub_bidang(PDO $pdo, int $documentId, array $subBidangIds): void {
    $subBidangIds = array_values(array_unique(array_filter(array_map('intval', $subBidangIds))));
    $pdo->prepare("DELETE FROM ppepp_document_sub_bidang WHERE document_id = ?")->execute([$documentId]);
    if (!empty($subBidangIds)) {
        $stmtIns = $pdo->prepare("INSERT INTO ppepp_document_sub_bidang (document_id, sub_bidang_id) VALUES (?, ?)");
        foreach ($subBidangIds as $sId) {
            $stmtIns->execute([$documentId, $sId]);
        }
    }
}

/**
 * Render HTML picker pemilih standar mutu untuk file / link (tanpa kode, responsif, terfilter per bidang)
 */
function render_sub_standar_picker_html(string $inputName, array $selectedIds = [], string $uniqueKey = '', array $bidangList = [], array $subBidangList = [], ?int $currentBidangId = null): string {
    if (empty($uniqueKey)) $uniqueKey = 'picker_' . bin2hex(random_bytes(4));
    $selectedIds = array_values(array_filter(array_map('intval', $selectedIds)));

    if (empty($bidangList) || empty($subBidangList)) {
        $allSubs = get_all_sub_bidang_map();
        if (!empty($allSubs)) {
            $subBidangList = array_values($allSubs);
            $bidangSeen = [];
            foreach ($subBidangList as $sb) {
                if (!isset($bidangSeen[$sb['bidang_id']])) {
                    $bidangSeen[$sb['bidang_id']] = [
                        'id' => $sb['bidang_id'],
                        'kode_bidang' => $sb['kode_bidang'] ?? '',
                        'nama_bidang' => $sb['nama_bidang'] ?? ''
                    ];
                }
            }
            $bidangList = array_values($bidangSeen);
        }
    }

    // Filter per bidang jika bidang dipilih
    if (!empty($currentBidangId)) {
        $cBidangId = (int)$currentBidangId;
        $bidangList = array_values(array_filter($bidangList, fn($b) => (int)$b['id'] === $cBidangId));
        $subBidangList = array_values(array_filter($subBidangList, fn($s) => (int)$s['bidang_id'] === $cBidangId));
        $validSubIds = array_map(fn($s) => (int)$s['id'], $subBidangList);
        $selectedIds = array_values(array_intersect($selectedIds, $validSubIds));
    }

    $subMap = [];
    foreach ($subBidangList as $sb) {
        $subMap[(int)$sb['id']] = $sb;
    }

    // Build badges HTML: langsung nama standar
    $badgesHtml = '';
    foreach ($selectedIds as $sId) {
        if (!isset($subMap[$sId])) continue;
        $sb = $subMap[$sId];
        $name = htmlspecialchars($sb['nama_sub_bidang']);
        $badgesHtml .= '
            <span class="badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm" 
                  style="background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;" 
                  id="badge_' . $uniqueKey . '_' . $sId . '" title="' . $name . '">
                <i class="fas fa-bookmark text-primary opacity-75 flex-shrink-0" style="font-size: 0.7rem;"></i>
                <span>' . $name . '</span>
                <i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0" 
                   onclick="removeSubStandarTag(\'' . $uniqueKey . '\', ' . $sId . ')" title="Hapus standar ini"></i>
            </span>
        ';
    }

    // Build dropdown list
    $optionsHtml = '';
    if (empty($currentBidangId) && empty($bidangList)) {
        $optionsHtml = '
            <div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice">
                <i class="fas fa-arrow-left text-primary me-1"></i> Silakan pilih Bidang pada formulir dokumen terlebih dahulu
            </div>
        ';
    } else {
        foreach ($bidangList as $b) {
            $bId = (int)$b['id'];
            $subsInBidang = array_filter($subBidangList, fn($s) => (int)$s['bidang_id'] === $bId);
            if (!empty($subsInBidang)) {
                $optionsHtml .= '
                    <div class="px-2.5 py-1.5 mt-1.5 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                        <span class="text-truncate"><i class="fas fa-layer-group text-primary me-1"></i> ' . htmlspecialchars($b['nama_bidang']) . '</span>
                        <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill" style="font-size: 0.68rem;">' . count($subsInBidang) . '</span>
                    </div>
                ';
                foreach ($subsInBidang as $sb) {
                    $sbId = (int)$sb['id'];
                    $isChecked = in_array($sbId, $selectedIds, true) ? 'checked' : '';
                    $searchStr = strtolower($sb['nama_sub_bidang'] . ' ' . $b['nama_bidang']);
                    $optionsHtml .= '
                        <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item" 
                               style="font-size: 0.8rem; white-space: normal;" 
                               data-search-text="' . htmlspecialchars($searchStr) . '">
                            <input type="checkbox" class="form-check-input flex-shrink-0 mt-0.5 sub-check-input" 
                                   name="' . htmlspecialchars($inputName) . '" value="' . $sbId . '" ' . $isChecked . ' 
                                   onchange="handleSubStandarCheckChange(\'' . $uniqueKey . '\', this, ' . $sbId . ', \'\', \'' . htmlspecialchars($sb['nama_sub_bidang'], ENT_QUOTES) . '\')">
                            <span class="lh-sm text-dark">' . htmlspecialchars($sb['nama_sub_bidang']) . '</span>
                        </label>
                    ';
                }
            } else {
                $optionsHtml .= '
                    <div class="px-3 py-3 text-center text-muted small fst-italic">
                        Belum ada standar mutu yang terdaftar untuk bidang ini.
                    </div>
                ';
            }
        }
    }

    $noSubPlaceholder = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
    $hasBidang = !empty($currentBidangId) && (int)$currentBidangId > 0;
    $buttonLabel = $hasBidang
        ? '<i class="fas fa-plus-circle text-primary me-1.5"></i> Pilih / Tambah Standar...'
        : '<i class="fas fa-lock text-secondary me-1.5"></i> Silakan pilih Bidang pada dokumen terlebih dahulu';

    $toggleAttrs = $hasBidang
        ? 'data-bs-toggle="dropdown" data-bs-auto-close="outside" style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: pointer; background-color: #ffffff;"'
        : 'style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: not-allowed; background-color: #f8fafc; opacity: 0.85;"';

    return '
        <div class="sub-standar-picker-wrap p-3 rounded-3 bg-white border shadow-2xs mt-2" 
             id="picker_wrap_' . $uniqueKey . '" 
             data-picker-key="' . $uniqueKey . '" 
             data-input-name="' . htmlspecialchars($inputName) . '" 
             data-current-bidang="' . (!empty($currentBidangId) ? (int)$currentBidangId : '') . '">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                    <i class="fas fa-tags text-primary"></i>
                    <span>Standar Mutu Berkas Ini: <span class="text-danger">*</span></span>
                </label>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 Standar</span>
            </div>

            <!-- Selected Tags List -->
            <div class="selected-sub-badges d-flex flex-wrap gap-1 mb-2" id="badges_container_' . $uniqueKey . '">
                ' . ($badgesHtml ?: $noSubPlaceholder) . '
            </div>

            <!-- Dropdown Selector Button -->
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center py-2 px-3 rounded-3 dropdown-toggle-custom" 
                        id="btn_toggle_' . $uniqueKey . '"
                        onclick="handleSubStandarToggleClick(\'' . $uniqueKey . '\', event)"
                        ' . $toggleAttrs . ' aria-expanded="false">
                    <span class="text-truncate ' . ($hasBidang ? 'text-secondary' : 'text-muted') . ' dropdown-label-text">
                        ' . $buttonLabel . '
                    </span>
                    <i class="fas fa-chevron-down text-muted ms-1" style="font-size: 0.75rem;"></i>
                </button>
                <div class="dropdown-menu p-2.5 shadow-lg border rounded-3 w-100" style="max-height: 300px; overflow-y: auto; font-size: 0.8rem; z-index: 1060;">
                    <div class="px-1 pb-2 mb-1.5 border-bottom">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted px-2.5"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control py-1 px-2.5" placeholder="Cari nama standar..." onkeyup="filterSubStandarList(\'' . $uniqueKey . '\', this.value)">
                        </div>
                    </div>
                    <div class="sub-standar-options-list" id="options_list_' . $uniqueKey . '">
                        ' . $optionsHtml . '
                    </div>
                </div>
            </div>
        </div>
    ';
}

/**
 * Render Badge Status Review Dokumen 2-Tingkat (GPM & LPM)
 */
function render_review_status_badge(string $status, string $extraClasses = '', ?string $role = null): string {
    $role = $role ?? (class_exists('Auth') && Auth::check() ? Auth::role() : null);
    $isUnitUser = in_array($role, ['admin_prodi', 'admin_fakultas', 'kaprodi', 'sekprodi', 'dekan', 'wadek']);

    // Masking privasi alur berjenjang:
    // Bagi role Prodi/Dekanat, dokumen yang dikembalikan LPM ke GPM tetap berstatus "Sedang Direview GPM"
    // sampai GPM secara resmi meneruskan catatan perbaikan ke unit.
    if ($isUnitUser && in_array($status, ['revisi_lpm', 'perlu_perbaikan'])) {
        return '<span class="badge rounded-pill text-dark border text-nowrap ' . $extraClasses . '" style="background:#FEF3C7; color:#92400E; border-color:#FCD34D !important; font-size:0.75rem;"><i class="fas fa-clock text-warning me-1"></i> Sedang Direview GPM</span>';
    }

    return match($status) {
        'draft' => '<span class="badge rounded-pill bg-secondary text-white text-nowrap ' . $extraClasses . '" style="font-size:0.75rem;"><i class="fas fa-file-pen me-1"></i> Draf</span>',
        'menunggu_review_gpm', 'belum_direview' => '<span class="badge rounded-pill text-dark border text-nowrap ' . $extraClasses . '" style="background:#FEF3C7; color:#92400E; border-color:#FCD34D !important; font-size:0.75rem;"><i class="fas fa-clock text-warning me-1"></i> Menunggu Review GPM</span>',
        'sudah_diperbaiki' => '<span class="badge rounded-pill text-dark border text-nowrap ' . $extraClasses . '" style="background:#E0F2FE; color:#0369A1; border-color:#BAE6FD !important; font-size:0.75rem;"><i class="fas fa-clock-rotate-left text-primary me-1"></i> Sudah Diperbaiki (Review GPM)</span>',
        'revisi_gpm' => '<span class="badge rounded-pill text-white border text-nowrap ' . $extraClasses . '" style="background:#EF4444; border-color:#DC2626 !important; font-size:0.75rem;"><i class="fas fa-wrench me-1"></i> Perlu Revisi (GPM)</span>',
        'menunggu_review_lpm' => '<span class="badge rounded-pill text-white border text-nowrap ' . $extraClasses . '" style="background:#2563EB; border-color:#1D4ED8 !important; font-size:0.75rem;"><i class="fas fa-paper-plane me-1"></i> Diteruskan ke LPM</span>',
        'revisi_lpm', 'perlu_perbaikan' => ($role === 'gpm')
            ? '<span class="badge rounded-pill text-white border text-nowrap ' . $extraClasses . '" style="background:#EA580C; border-color:#C2410C !important; font-size:0.75rem;"><i class="fas fa-reply me-1"></i> Catatan LPM (Perlu Diteruskan)</span>'
            : '<span class="badge rounded-pill text-white border text-nowrap ' . $extraClasses . '" style="background:#DC2626; border-color:#B91C1C !important; font-size:0.75rem;"><i class="fas fa-undo me-1"></i> Dikembalikan ke GPM</span>',
        'sesuai' => '<span class="badge rounded-pill text-white border text-nowrap ' . $extraClasses . '" style="background:#16A34A; border-color:#15803D !important; font-size:0.75rem;"><i class="fas fa-circle-check me-1"></i> Disetujui Standar Mutu</span>',
        default => '<span class="badge rounded-pill bg-light text-dark border text-nowrap ' . $extraClasses . '" style="font-size:0.75rem;">' . htmlspecialchars($status) . '</span>'
    };
}

/**
 * Label Teks Status Review Dokumen
 */
function get_review_status_label(string $status, ?string $role = null): string {
    $role = $role ?? (class_exists('Auth') && Auth::check() ? Auth::role() : null);
    $isUnitUser = in_array($role, ['admin_prodi', 'admin_fakultas', 'kaprodi', 'sekprodi', 'dekan', 'wadek']);

    if ($isUnitUser && in_array($status, ['revisi_lpm', 'perlu_perbaikan'])) {
        return 'Sedang Direview GPM';
    }

    return match($status) {
        'draft' => 'Draf',
        'menunggu_review_gpm', 'belum_direview' => 'Menunggu Review GPM',
        'sudah_diperbaiki' => 'Sudah Diperbaiki (Review GPM)',
        'revisi_gpm' => 'Perlu Revisi (GPM)',
        'menunggu_review_lpm' => 'Diteruskan ke LPM',
        'revisi_lpm', 'perlu_perbaikan' => ($role === 'gpm' ? 'Catatan LPM (Perlu Diteruskan)' : 'Dikembalikan ke GPM'),
        'sesuai' => 'Disetujui Standar Mutu',
        default => ucfirst(str_replace('_', ' ', $status))
    };
}

/**
 * Ambil seluruh daftar tahun akademik yang pernah diinput secara dinamis
 * Menggabungkan seluruh data dari ppepp_documents dan ppepp_cycles
 */
function get_distinct_tahun_akademik(?PDO $db = null): array {
    static $cached = null;
    if ($cached !== null && $db === null) {
        return $cached;
    }
    try {
        if ($db === null) {
            require_once ROOT_PATH . '/config/database.php';
            $db = Database::getInstance()->getConnection();
        }
        $sql = "
            SELECT DISTINCT tahun_akademik FROM (
                SELECT DISTINCT tahun_akademik FROM ppepp_documents 
                WHERE tahun_akademik IS NOT NULL AND TRIM(tahun_akademik) != '' AND deleted_at IS NULL
                UNION
                SELECT DISTINCT tahun_akademik FROM ppepp_cycles 
                WHERE tahun_akademik IS NOT NULL AND TRIM(tahun_akademik) != '' AND deleted_at IS NULL
            ) t 
            WHERE tahun_akademik REGEXP '^[0-9]{4}/[0-9]{4}$'
            ORDER BY tahun_akademik DESC
        ";
        $results = $db->query($sql)->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $cleaned = array_values(array_unique(array_filter(array_map('trim', $results))));
        rsort($cleaned);
        $cached = $cleaned;
        return $cleaned;
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Normalisasi format tahun akademik menjadi format konsisten YYYY/YYYY (contoh: 2026/2027)
 */
function normalize_tahun_akademik(?string $input): string {
    if ($input === null) return '';
    $raw = trim($input);
    if ($raw === '') return '';

    // Jika sudah format YYYY/YYYY (misal 2026/2027)
    if (preg_match('/^(\d{4})\/(\d{4})$/', $raw, $m)) {
        return $m[1] . '/' . $m[2];
    }

    // Jika hanya 4 angka tahun (misal 2026) -> otomatis dipasangkan dengan tahun berikutnya
    if (preg_match('/^(\d{4})$/', $raw, $m)) {
        $year = (int)$m[1];
        return $year . '/' . ($year + 1);
    }

    // Jika format 2026-2027
    if (preg_match('/^(\d{4})-(\d{4})$/', $raw, $m)) {
        return $m[1] . '/' . $m[2];
    }

    // Jika format 2026/27 atau 2026-27
    if (preg_match('/^(\d{4})[\/-](\d{2})$/', $raw, $m)) {
        $century = substr($m[1], 0, 2);
        return $m[1] . '/' . ($century . $m[2]);
    }

    return $raw;
}

/**
 * Hitung otomatis Tahun Akademik berdasarkan Tanggal Dokumen
 * Aturan Kalender Akademik:
 * 1 September Tahun N s/d 31 Desember Tahun N -> N / (N + 1)
 * 1 Januari Tahun N+1 s/d 31 Agustus Tahun N+1 -> N / (N + 1)
 */
function calculate_tahun_akademik_from_date(?string $dateStr): string {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    if (!$ts) return '';
    $year = (int)date('Y', $ts);
    $month = (int)date('n', $ts);
    if ($month >= 9) {
        return "{$year}/" . ($year + 1);
    } else {
        return ($year - 1) . "/{$year}";
    }
}

/**
 * Cek apakah ekstensi berkas adalah berkas gambar / foto
 */
function is_image_extension(?string $ext): bool {
    if (empty($ext)) return false;
    return in_array(strtolower(trim($ext)), ['jpg', 'jpeg', 'png', 'webp']);
}

/**
 * Ambil data Tahun Akademik yang saat ini aktif dari tabel academic_year_deadlines
 */
function get_active_tahun_akademik($db = null): ?array {
    try {
        if ($db instanceof Database) {
            $pdo = $db->getConnection();
        } elseif ($db instanceof PDO) {
            $pdo = $db;
        } else {
            require_once ROOT_PATH . '/config/database.php';
            $pdo = Database::getInstance()->getConnection();
        }
        $stmt = $pdo->query("SELECT * FROM academic_year_deadlines WHERE is_active = 1 LIMIT 1");
        $res = $stmt->fetch();
        return $res ?: null;
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Cek status penguncian Tahun Akademik untuk unit tertentu (Prodi / Fakultas)
 * Return: [
 *   'is_locked' => bool,
 *   'reason' => string,
 *   'has_waiver' => bool,
 *   'waiver' => ?array,
 *   'is_past_year' => bool,
 *   'is_past_deadline' => bool
 * ]
 */
function check_academic_year_upload_access(
    string $tahunAkademik, 
    string $level, 
    ?int $prodiId = null, 
    ?int $fakultasId = null, 
    $db = null
): array {
    $normTa = normalize_tahun_akademik($tahunAkademik);
    if (empty($normTa)) {
        return ['is_locked' => false, 'reason' => '', 'has_waiver' => false, 'waiver' => null, 'is_past_year' => false, 'is_past_deadline' => false];
    }

    if ($db instanceof Database) {
        $pdo = $db->getConnection();
    } elseif ($db instanceof PDO) {
        $pdo = $db;
    } else {
        require_once ROOT_PATH . '/config/database.php';
        $pdo = Database::getInstance()->getConnection();
    }

    try {
        // Ambil info tahun akademik dari master deadline
        $stmtAy = $pdo->prepare("SELECT * FROM academic_year_deadlines WHERE tahun_akademik = ? LIMIT 1");
        $stmtAy->execute([$normTa]);
        $ayInfo = $stmtAy->fetch();

        $activeAy = get_active_tahun_akademik($pdo);
        $activeTaStr = $activeAy['tahun_akademik'] ?? '';

        $isPastYear = false;
        $isPastDeadline = false;
        $reason = '';

        if (!empty($activeTaStr) && $normTa !== $activeTaStr) {
            // Tahun berbeda dari tahun aktif
            $isPastYear = true;
            $reason = "Tahun Akademik {$normTa} merupakan tahun lampau.";
        }

        if ($ayInfo && !empty($ayInfo['deadline_upload'])) {
            $deadlineTs = strtotime($ayInfo['deadline_upload']);
            if ($deadlineTs && time() > $deadlineTs) {
                $isPastDeadline = true;
                $deadlineFmt = date('d M Y, H:i', $deadlineTs) . ' WIB';
                $reason = !empty($reason) ? $reason . " (Batas tenggat unggah: {$deadlineFmt})" : "Tenggat unggah dokumen untuk Tahun Akademik {$normTa} telah berakhir pada {$deadlineFmt}.";
            }
        }

        // Jika tidak lampau dan tidak lewat deadline -> langsung izinkan (TIDAK TERKUNCI)
        if (!$isPastYear && !$isPastDeadline) {
            return [
                'is_locked' => false,
                'reason' => '',
                'has_waiver' => false,
                'waiver' => null,
                'is_past_year' => false,
                'is_past_deadline' => false
            ];
        }

        // Jika lampau atau lewat deadline, cek apakah unit memiliki izin akses dispensasi dari LPM
        $sqlWaiver = "
            SELECT * FROM upload_access_requests 
            WHERE status = 'approved' 
              AND tahun_akademik = ? 
              AND level = ?
              AND (akses_berlaku_sampai IS NULL OR akses_berlaku_sampai >= NOW())
        ";
        $params = [$normTa, $level];

        if ($level === 'prodi') {
            $sqlWaiver .= " AND prodi_id = ?";
            $params[] = (int)$prodiId;
        } else {
            $sqlWaiver .= " AND fakultas_id = ?";
            $params[] = (int)$fakultasId;
        }
        $sqlWaiver .= " ORDER BY akses_berlaku_sampai DESC LIMIT 1";

        $stmtWaiver = $pdo->prepare($sqlWaiver);
        $stmtWaiver->execute($params);
        $waiver = $stmtWaiver->fetch();

        if ($waiver) {
            // Memiliki izin dispensasi aktif dari LPM
            return [
                'is_locked' => false,
                'reason' => 'Akses dibuka berdasarkan izin persetujuan LPM.',
                'has_waiver' => true,
                'waiver' => $waiver,
                'is_past_year' => $isPastYear,
                'is_past_deadline' => $isPastDeadline
            ];
        }

        // Terkunci! Butuh izin LPM
        return [
            'is_locked' => true,
            'reason' => $reason,
            'has_waiver' => false,
            'waiver' => null,
            'is_past_year' => $isPastYear,
            'is_past_deadline' => $isPastDeadline
        ];

    } catch (\Throwable $e) {
        // Defensive: jika ada error database query, jangan kunci agar tidak menghalangi upload
        return ['is_locked' => false, 'reason' => '', 'has_waiver' => false, 'waiver' => null, 'is_past_year' => false, 'is_past_deadline' => false];
    }
}



/**
 * Pengecekan keamanan ekstensi berkas unggahan (izinkan semua format dokumen/media/arsip/data yang aman,
 * hanya blokir berkas eksekusi server / skrip berbahaya).
 */
if (!function_exists('is_allowed_upload_extension')) {
    function is_allowed_upload_extension(string $ext): bool {
        $ext = strtolower(trim($ext, ". \t\n\r\0\x0B"));
        if ($ext === '' || !preg_match('/^[a-z0-9]{1,15}$/', $ext)) {
            return false;
        }
        $blockedExts = [
            'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'phar',
            'exe', 'bat', 'cmd', 'sh', 'bash', 'ps1', 'vbs', 'vbe', 'msi', 'msp',
            'dll', 'com', 'scr', 'cpl', 'hta', 'cgi', 'pl', 'py', 'rb', 'jsp', 'asp', 'aspx',
            'htaccess', 'htpasswd', 'ini', 'config', 'shtml'
        ];
        return !in_array($ext, $blockedExts, true);
    }
}

/**
 * Metadata format berkas untuk tampilan portal & admin
 */
if (!function_exists('get_portal_file_meta')) {
    function get_portal_file_meta(string $path = '', string $extFallback = '', string $fileCategory = ''): array {
        $rawExt = pathinfo(trim($path), PATHINFO_EXTENSION) ?: trim($extFallback);
        $ext = strtolower(preg_replace('/[^a-z0-9]/i', '', $rawExt));

        if ($fileCategory === 'photo' && ($ext === '' || $ext === 'file')) {
            $ext = 'webp';
        }

        switch ($ext) {
            case 'docx':
            case 'doc':
                return [
                    'ext' => $ext,
                    'type' => 'word',
                    'label' => 'File ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-word',
                    'color_class' => 'text-primary',
                    'btn_outline_class' => 'btn-outline-primary',
                    'badge_style' => 'background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            case 'odt':
            case 'rtf':
                return [
                    'ext' => $ext,
                    'type' => 'document',
                    'label' => 'File ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-word',
                    'color_class' => 'text-primary',
                    'btn_outline_class' => 'btn-outline-primary',
                    'badge_style' => 'background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;',
                    'can_preview' => false,
                    'btn_text' => 'Download'
                ];
            case 'xlsx':
            case 'xls':
            case 'ods':
            case 'csv':
                return [
                    'ext' => $ext,
                    'type' => 'excel',
                    'label' => 'File ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-excel',
                    'color_class' => 'text-success',
                    'btn_outline_class' => 'btn-outline-success',
                    'badge_style' => 'background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            case 'pptx':
            case 'ppt':
            case 'odp':
                return [
                    'ext' => $ext,
                    'type' => $ext === 'odp' ? 'document' : 'ppt',
                    'label' => 'File ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-powerpoint',
                    'color_class' => 'text-warning',
                    'btn_outline_class' => 'btn-outline-warning',
                    'badge_style' => 'background: #FFF7ED; color: #EA580C; border: 1px solid #FED7AA;',
                    'can_preview' => $ext !== 'odp',
                    'btn_text' => $ext !== 'odp' ? 'View' : 'Download'
                ];
            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'webp':
            case 'gif':
            case 'bmp':
            case 'svg':
            case 'avif':
            case 'heic':
            case 'heif':
                $imgTag = strtoupper($ext === 'jpeg' ? 'JPG' : $ext);
                return [
                    'ext' => $ext,
                    'type' => 'image',
                    'label' => 'Foto ' . $imgTag,
                    'tag' => 'FOTO',
                    'icon' => 'fas fa-file-image',
                    'color_class' => 'text-warning',
                    'btn_outline_class' => 'btn-outline-warning',
                    'badge_style' => 'background: #FEF3C7; color: #D97706; border: 1px solid #FDE68A;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            case 'm4a':
            case 'mp3':
            case 'wav':
            case 'ogg':
            case 'aac':
            case 'flac':
                return [
                    'ext' => $ext,
                    'type' => 'audio',
                    'label' => 'Audio ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-audio',
                    'color_class' => 'text-purple',
                    'btn_outline_class' => 'btn-outline-secondary',
                    'badge_style' => 'background: #EDE9FE; color: #7C3AED; border: 1px solid #DDD6FE;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            case 'mp4':
            case 'mkv':
            case 'mov':
            case 'webm':
            case 'avi':
            case 'm4v':
            case 'ogv':
                return [
                    'ext' => $ext,
                    'type' => 'video',
                    'label' => 'Video ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-video',
                    'color_class' => 'text-purple',
                    'btn_outline_class' => 'btn-outline-secondary',
                    'badge_style' => 'background: #EDE9FE; color: #7C3AED; border: 1px solid #DDD6FE;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            case 'zip':
            case 'rar':
            case '7z':
            case 'tar':
            case 'gz':
                return [
                    'ext' => $ext,
                    'type' => 'archive',
                    'label' => 'Arsip ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-zipper',
                    'color_class' => 'text-secondary',
                    'btn_outline_class' => 'btn-outline-secondary',
                    'badge_style' => 'background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;',
                    'can_preview' => false,
                    'btn_text' => 'Download'
                ];
            case 'txt':
            case 'md':
            case 'json':
            case 'conf':
            case 'sql':
            case 'xml':
            case 'log':
            case 'yaml':
            case 'yml':
            case 'ini':
                return [
                    'ext' => $ext,
                    'type' => 'text',
                    'label' => 'File ' . strtoupper($ext),
                    'tag' => strtoupper($ext),
                    'icon' => 'fas fa-file-lines',
                    'color_class' => 'text-info',
                    'btn_outline_class' => 'btn-outline-info',
                    'badge_style' => 'background: #ECFEFF; color: #0891B2; border: 1px solid #A5F3FC;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            case 'pdf':
                return [
                    'ext' => 'pdf',
                    'type' => 'pdf',
                    'label' => 'File PDF',
                    'tag' => 'PDF',
                    'icon' => 'fas fa-file-pdf',
                    'color_class' => 'text-danger',
                    'btn_outline_class' => 'btn-outline-danger',
                    'badge_style' => 'background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;',
                    'can_preview' => true,
                    'btn_text' => 'View'
                ];
            default:
                $tagUpper = strtoupper($ext ?: ($fileCategory === 'photo' ? 'FOTO' : 'FILE'));
                return [
                    'ext' => $ext ?: 'file',
                    'type' => 'other',
                    'label' => 'File ' . $tagUpper,
                    'tag' => $tagUpper,
                    'icon' => 'fas fa-file',
                    'color_class' => 'text-secondary',
                    'btn_outline_class' => 'btn-outline-secondary',
                    'badge_style' => 'background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;',
                    'can_preview' => false,
                    'btn_text' => 'Download'
                ];
        }
    }
}

/**
 * Bangun entri berkas fallback dari kolom dokumen legacy tanpa memaksakan ekstensi .pdf.
 */
if (!function_exists('build_legacy_file_entry')) {
    function build_legacy_file_entry(array $doc, bool $useBasenameForName = false): array {
        $filePath = (string)($doc['file_path'] ?? '');
        $pathExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $ext = strtolower(trim((string)($doc['file_extension'] ?? ''))) ?: $pathExt ?: 'file';
        $fileName = ($useBasenameForName && $filePath !== '')
            ? basename($filePath)
            : (($doc['nama_dokumen'] ?? 'Dokumen') . ($ext !== '' && $ext !== 'file' ? '.' . $ext : ''));
        return [
            'id' => 0,
            'document_id' => $doc['id'] ?? 0,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_size' => $doc['file_size'] ?? '',
            'file_extension' => $ext,
            'narasi' => '',
            'sub_bidang_ids' => !empty($doc['sub_bidang_id']) ? [$doc['sub_bidang_id']] : []
        ];
    }
}
