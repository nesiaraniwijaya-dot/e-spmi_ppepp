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
                            : [],
                        'butir_ids' => !empty($item['butir_ids']) && is_array($item['butir_ids'])
                            ? array_values(array_filter(array_map('intval', $item['butir_ids'])))
                            : []
                    ];
                } elseif (is_string($item) && trim($item) !== '') {
                    $normUrl = normalize_external_url($item);
                    if ($normUrl === '') continue;
                    $result[] = [
                        'url' => $normUrl,
                        'narasi' => '',
                        'can_download_public' => 0,
                        'sub_bidang_ids' => [],
                        'butir_ids' => []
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
                'sub_bidang_ids' => [],
                'butir_ids' => []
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
 * Cek apakah Tahun Akademik atau Tanggal Dokumen termasuk Skema Standar 2026/2027 ke atas
 */
function is_new_standar_period(?string $tahunAkademik = null, ?string $tanggalDokumen = null): bool {
    $ta = normalize_tahun_akademik($tahunAkademik ?? '');
    if ($ta === '' && !empty($tanggalDokumen)) {
        $ta = calculate_tahun_akademik_from_date($tanggalDokumen);
    }
    if (preg_match('/^(\d{4})\//', $ta, $m)) {
        return ((int)$m[1] >= 2026);
    }
    return false;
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
                SELECT sb.id, sb.bidang_id, sb.kode_sub_bidang, sb.nama_sub_bidang,
                       COALESCE(sb.versi_skema, 'legacy') AS versi_skema,
                       b.nama_bidang, b.kode_bidang,
                       COALESCE(b.versi_skema, 'legacy') AS bidang_versi_skema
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
 * Mendapatkan peta seluruh butir pernyataan standar skema 2026/2027+ terindeks ID
 */
function get_all_butir_standar_map(): array {
    static $butirCache = null;
    if ($butirCache !== null) return $butirCache;
    $butirCache = [];
    try {
        if (class_exists('Database')) {
            $db = Database::getInstance()->getConnection();
            $rows = $db->query("
                SELECT bt.id, bt.bidang_id, bt.sub_bidang_id, bt.nama_topik, bt.nomor_standar,
                       bt.pernyataan_standar, bt.indikator, bt.referensi_pasal, bt.strategi_pemenuhan,
                       bt.penanggung_jawab, bt.scope, bt.fakultas_id, bt.prodi_id, bt.sort_order,
                       sb.nama_sub_bidang, sb.kode_sub_bidang,
                       b.nama_bidang, b.kode_bidang
                FROM standar_butir_items bt
                LEFT JOIN sub_bidang_standar sb ON bt.sub_bidang_id = sb.id
                LEFT JOIN bidang_standar b ON bt.bidang_id = b.id
                WHERE bt.is_active = 1
                ORDER BY bt.bidang_id ASC, bt.sort_order ASC, bt.id ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $butirCache[(int)$r['id']] = $r;
            }
        }
    } catch (\Throwable $e) {
        $butirCache = [];
    }
    return $butirCache;
}

/**
 * Format label ringkas & tooltip lengkap untuk satu butir standar skema 2026/2027+
 */
function format_butir_standar_labels(array $butir): array {
    $rootName = trim((string)($butir['nama_bidang'] ?? 'Standar Utama'));
    $subName = trim((string)($butir['nama_sub_bidang'] ?? 'Kelompok Standar'));
    $topik = trim((string)($butir['nama_topik'] ?? ''));
    $nomor = trim((string)($butir['nomor_standar'] ?? '-'));
    $pernyataan = trim((string)($butir['pernyataan_standar'] ?? ''));
    $compact = $subName . ' • ' . $nomor;
    $topicPart = ($topik !== '' && strcasecmp($topik, $subName) !== 0) ? " ({$topik})" : '';
    $tooltip = "{$rootName} › {$subName}{$topicPart} • No. {$nomor}: {$pernyataan}";
    return [
        'compact' => $compact,
        'path' => "{$rootName} › {$subName} • No. {$nomor}",
        'tooltip' => $tooltip,
        'pernyataan' => $pernyataan,
        'topik' => $topik,
        'nomor' => $nomor,
        'sub_name' => $subName,
        'root_name' => $rootName,
    ];
}

/**
 * Render badge label untuk daftar butir standar skema 2026/2027+
 */
function render_butir_standar_badges($butirIds = null, ?array $customMap = null, bool $showStatement = false): string {
    if (empty($butirIds)) return '';
    if (is_string($butirIds)) {
        $decoded = json_decode($butirIds, true);
        if (is_array($decoded)) {
            $butirIds = $decoded;
        } elseif (is_numeric($butirIds)) {
            $butirIds = [(int)$butirIds];
        } else {
            return '';
        }
    } elseif (is_numeric($butirIds)) {
        $butirIds = [(int)$butirIds];
    }
    if (!is_array($butirIds) || empty($butirIds)) return '';

    $map = $customMap ?? get_all_butir_standar_map();
    $html = '';
    foreach ($butirIds as $bId) {
        $bId = (int)$bId;
        if (!isset($map[$bId])) continue;
        $lbl = format_butir_standar_labels($map[$bId]);
        if ($showStatement) {
            $html .= '<div class="p-2 rounded-3 border bg-white shadow-2xs mb-1.5" style="border-color:#CBD5E1 !important;">'
                . '<div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">'
                . '<span class="badge rounded-pill px-2 py-0.5 border" style="background:#EEF2FF; color:#4338CA; border-color:#C7D2FE !important; font-size:0.7rem; font-weight:700;">' . htmlspecialchars($lbl['root_name']) . '</span>'
                . '<span class="badge rounded-pill px-2 py-0.5 border" style="background:#EFF6FF; color:#1D4ED8; border-color:#BFDBFE !important; font-size:0.7rem; font-weight:700;">' . htmlspecialchars($lbl['compact']) . '</span>'
                . ($lbl['topik'] !== '' && strcasecmp($lbl['topik'], $lbl['sub_name']) !== 0 ? '<span class="text-muted" style="font-size:0.7rem;">' . htmlspecialchars($lbl['topik']) . '</span>' : '')
                . '</div>'
                . '<div class="text-dark lh-sm" style="font-size:0.78rem;">' . nl2br(htmlspecialchars($lbl['pernyataan'])) . '</div>'
                . '</div>';
        } else {
            $html .= '<span class="badge rounded-pill px-2 py-0.5 d-inline-flex align-items-center border shadow-2xs me-1 mb-0.5 text-wrap text-start" '
                . 'style="background:#EEF2FF; color:#3730A3; border-color:#C7D2FE !important; font-size:0.69rem; font-weight:600; line-height:1.3; white-space:normal !important; max-width:100%;" '
                . 'title="' . htmlspecialchars($lbl['tooltip']) . '">'
                . '<i class="fas fa-list-check text-indigo opacity-75 me-1 flex-shrink-0" style="font-size:0.65rem; color:#4F46E5 !important;"></i>'
                . '<span>' . htmlspecialchars($lbl['compact']) . '</span>'
                . '</span>';
        }
    }
    return $html;
}

/**
 * Render label badge standar mutu (mendukung legacy sub_bidang_ids & otomatis jika terpasang butir 2026)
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
 * Render badge standar untuk satu berkas atau tautan (otomatis pilih Butir 2026+ bila tersedia, atau Sub-Bidang legacy)
 */
function render_item_standar_badges(array $item, array $docFallback = [], bool $showStatement = false): string {
    $rawButir = $item['butir_ids'] ?? ($docFallback['butir_ids'] ?? null);
    if (!empty($rawButir)) {
        $butirHtml = render_butir_standar_badges($rawButir, null, $showStatement);
        if ($butirHtml !== '') {
            return $butirHtml;
        }
    }
    $rawSub = $item['sub_bidang_ids'] ?? ($docFallback['sub_bidang_id'] ?? null);
    return render_sub_standar_badges($rawSub);
}

/**
 * Analisis adaptif standar SPMI dan bidang/standar utama untuk sebuah dokumen.
 * Mendukung otomatis Skema < 2026/2027 (Bidang + Sub-Standar) & Skema 2026/2027+ (Standar + Kelompok + Nomor & Pernyataan Butir)
 * termasuk fallback aman bagi data lampau/uji yang belum dimigrasi.
 */
function get_doc_adaptive_standards_and_bidang(array $doc, array $subBidangMap = null, array $butirMap = null): array {
    $map = $subBidangMap ?? get_all_sub_bidang_map();
    $bMap = $butirMap ?? get_all_butir_standar_map();
    $files = $doc['files'] ?? [];
    $gdriveLinks = parse_external_links($doc['external_link'] ?? '');

    $parseIdArray = static function ($raw): array {
        if (empty($raw)) return [];
        $arr = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($arr)) {
            $arr = is_numeric($raw) ? [(int)$raw] : [];
        }
        return array_values(array_filter(array_map('intval', $arr)));
    };

    $fileBreakdown = [];
    $allSubIds = [];
    $allButirIds = [];
    $bidangIds = [];

    if (!empty($doc['bidang_id'])) {
        $bidangIds[] = (int)$doc['bidang_id'];
    }
    $docFallbackButirs = $parseIdArray($doc['butir_ids'] ?? null);

    if (!empty($files)) {
        foreach ($files as $idx => $f) {
            $fName = $f['file_name'] ?? ('Berkas ' . ($idx + 1));
            $subIds = $parseIdArray($f['sub_bidang_ids'] ?? null);
            $butirIds = $parseIdArray($f['butir_ids'] ?? null);
            if (empty($butirIds) && !empty($docFallbackButirs)) {
                $butirIds = $docFallbackButirs;
            }
            if (empty($subIds) && empty($butirIds) && !empty($doc['sub_bidang_id'])) {
                $subIds = [(int)$doc['sub_bidang_id']];
            }
            $fileBreakdown[] = [
                'type' => 'file',
                'title' => $fName,
                'sub_ids' => $subIds,
                'butir_ids' => $butirIds
            ];
            foreach ($subIds as $sid) $allSubIds[] = $sid;
            foreach ($butirIds as $bid) $allButirIds[] = $bid;
        }
    }

    if (!empty($gdriveLinks)) {
        foreach ($gdriveLinks as $idx => $l) {
            $lTitle = !empty($l['narasi']) ? $l['narasi'] : (!empty($l['label']) ? $l['label'] : ('Tautan Cloud #' . ($idx + 1)));
            $subIds = $parseIdArray($l['sub_bidang_ids'] ?? []);
            $butirIds = $parseIdArray($l['butir_ids'] ?? []);
            if (empty($butirIds) && !empty($docFallbackButirs)) {
                $butirIds = $docFallbackButirs;
            }
            if (empty($subIds) && empty($butirIds) && !empty($doc['sub_bidang_id'])) {
                $subIds = [(int)$doc['sub_bidang_id']];
            }
            $fileBreakdown[] = [
                'type' => 'link',
                'title' => $lTitle,
                'sub_ids' => $subIds,
                'butir_ids' => $butirIds
            ];
            foreach ($subIds as $sid) $allSubIds[] = $sid;
            foreach ($butirIds as $bid) $allButirIds[] = $bid;
        }
    }

    if (empty($fileBreakdown)) {
        if (!empty($docFallbackButirs)) {
            $allButirIds = $docFallbackButirs;
            $fileBreakdown[] = [
                'type' => 'doc',
                'title' => $doc['nama_dokumen'] ?? 'Dokumen',
                'sub_ids' => [],
                'butir_ids' => $docFallbackButirs
            ];
        } elseif (!empty($doc['sub_bidang_id'])) {
            $sid = (int)$doc['sub_bidang_id'];
            $allSubIds[] = $sid;
            $fileBreakdown[] = [
                'type' => 'doc',
                'title' => $doc['nama_dokumen'] ?? 'Dokumen',
                'sub_ids' => [$sid],
                'butir_ids' => []
            ];
        }
    } else {
        // Juga masukkan docFallbackButirs jika file/link belum menyimpan butir_ids per item
        foreach ($docFallbackButirs as $dbid) {
            if (!in_array($dbid, $allButirIds, true)) {
                $allButirIds[] = $dbid;
            }
        }
    }

    $allButirIds = array_values(array_unique(array_filter($allButirIds)));
    $allSubIds = array_values(array_unique(array_filter($allSubIds)));

    // JALUR 1: SKEMA 2026/2027+ (Berbasis Butir Pernyataan Standar)
    if (!empty($allButirIds)) {
        $uniqueStandards = [];
        $uniqueBidangs = [];
        $butirDetails = [];

        foreach ($allButirIds as $btId) {
            if (!isset($bMap[$btId])) continue;
            $bt = $bMap[$btId];
            $lbl = format_butir_standar_labels($bt);
            $uniqueStandards[$btId] = $lbl['compact'];
            $butirDetails[$btId] = $lbl + ['id' => $btId, 'bidang_id' => (int)$bt['bidang_id'], 'sub_bidang_id' => (int)$bt['sub_bidang_id']];

            $rootName = $lbl['root_name'];
            $bId = (int)($bt['bidang_id'] ?? 0);
            if ($rootName !== '' && !in_array($rootName, $uniqueBidangs, true)) {
                $uniqueBidangs[] = $rootName;
            }
            if ($bId > 0 && !in_array($bId, $bidangIds, true)) {
                $bidangIds[] = $bId;
            }
        }

        if (empty($uniqueBidangs) && !empty($doc['nama_bidang'])) {
            $uniqueBidangs[] = $doc['nama_bidang'];
        }

        $stdCount = count($uniqueStandards);
        $standardsHtml = '';
        if ($stdCount === 1) {
            $firstId = array_key_first($uniqueStandards);
            $det = $butirDetails[$firstId];
            $compactTxt = htmlspecialchars($det['compact']);
            $tooltipTxt = htmlspecialchars($det['tooltip']);
            $standardsHtml = '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs me-1 mb-1" '
                . 'style="background:#EEF2FF; color:#3730A3; border-color:#C7D2FE !important; font-size:0.74rem; font-weight:600; line-height:1.4;" '
                . 'title="' . $tooltipTxt . '">'
                . '<i class="fas fa-list-check opacity-75 me-1.5 flex-shrink-0" style="font-size:0.7rem; color:#4F46E5 !important;"></i>'
                . '<span class="text-truncate" style="max-width:240px;">' . $compactTxt . '</span></span>';
        } elseif ($stdCount > 1) {
            $firstId = array_key_first($uniqueStandards);
            $firstDet = $butirDetails[$firstId];
            $remainingCount = $stdCount - 1;

            $dropdownItemsHtml = '';
            foreach ($fileBreakdown as $fb) {
                $fButirs = !empty($fb['butir_ids']) ? $fb['butir_ids'] : $docFallbackButirs;
                if (empty($fButirs)) continue;
                $fTitle = htmlspecialchars($fb['title']);
                $fIcon = $fb['type'] === 'file' ? 'fa-file-lines text-indigo' : 'fa-link text-primary';
                $fButirHtml = '';
                foreach ($fButirs as $btId) {
                    if (!isset($butirDetails[$btId])) continue;
                    $d = $butirDetails[$btId];
                    $fButirHtml .= '<div class="p-1.5 rounded bg-light border mb-1" style="font-size:0.72rem;">'
                        . '<div class="fw-bold text-primary mb-0.5">' . htmlspecialchars($d['path']) . '</div>'
                        . '<div class="text-dark lh-sm">' . htmlspecialchars($d['pernyataan']) . '</div>'
                        . '</div>';
                }
                if ($fButirHtml !== '') {
                    $dropdownItemsHtml .= '<li class="mb-2 pb-2 border-bottom border-light">'
                        . '<div class="fw-semibold text-dark text-truncate mb-1" style="font-size:0.75rem;" title="' . $fTitle . '"><i class="fas ' . $fIcon . ' me-1"></i>' . $fTitle . '</div>'
                        . $fButirHtml
                        . '</li>';
                }
            }

            $standardsHtml = '<div class="d-inline-flex flex-wrap align-items-center gap-1 mt-1">';
            $standardsHtml .= '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs me-0.5" '
                . 'style="background:#EEF2FF; color:#3730A3; border-color:#C7D2FE !important; font-size:0.74rem; font-weight:600; line-height:1.4;" '
                . 'title="' . htmlspecialchars($firstDet['tooltip']) . '">'
                . '<i class="fas fa-list-check opacity-75 me-1.5 flex-shrink-0" style="font-size:0.7rem; color:#4F46E5 !important;"></i>'
                . '<span class="text-truncate" style="max-width:200px;">' . htmlspecialchars($firstDet['compact']) . '</span></span>';
            $standardsHtml .= '<div class="dropdown d-inline-block">';
            $standardsHtml .= '<button type="button" class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs dropdown-toggle btn-link text-decoration-none" '
                . 'style="background:#F0FDF4; color:#15803D; border-color:#BBF7D0 !important; font-size:0.74rem; font-weight:600; cursor:pointer;" '
                . 'data-bs-toggle="dropdown" aria-expanded="false" title="Klik untuk melihat rincian nomor & pernyataan standar">'
                . '<i class="fas fa-layer-group me-1.5 text-success" style="font-size:0.7rem;"></i><span>+' . $remainingCount . ' Standar</span></button>';
            $standardsHtml .= '<ul class="dropdown-menu dropdown-menu-start shadow-lg border-0 p-2.5 rounded-3" style="min-width: 310px; max-width: min(92vw, 440px); max-height: 360px; overflow-y: auto; font-size: 0.78rem;">';
            $standardsHtml .= '<li class="dropdown-header text-muted fw-bold px-1 py-1" style="font-size: 0.68rem; letter-spacing: 0.4px;">RINCIAN PERNYATAAN STANDAR (2026+):</li>';
            $standardsHtml .= $dropdownItemsHtml;
            $standardsHtml .= '</ul></div></div>';
        }

        $bidangHtml = '';
        $bCount = count($uniqueBidangs);
        if ($bCount <= 1) {
            $singleBidang = !empty($uniqueBidangs) ? $uniqueBidangs[0] : ($doc['nama_bidang'] ?: 'Standar Mutu 2026+');
            $bidangHtml = '<div class="fw-semibold text-dark mb-0.5 d-flex align-items-center gap-1" style="font-size:0.84rem;"><span>' . htmlspecialchars($singleBidang) . '</span></div>';
        } else {
            $bidangItemsHtml = '';
            foreach ($uniqueBidangs as $bName) {
                $bidangItemsHtml .= '<li class="px-2 py-1 text-dark fw-semibold d-flex align-items-center gap-2" style="font-size:0.76rem;"><i class="fas fa-check-circle text-success" style="font-size:0.7rem;"></i><span>' . htmlspecialchars($bName) . '</span></li>';
            }
            $bidangHtml = '<div class="d-flex flex-column align-items-start gap-1">'
                . '<div class="dropdown d-inline-block">'
                . '<button type="button" class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border shadow-2xs dropdown-toggle btn-link text-decoration-none" style="background:#EEF2FF; color:#3730A3; border-color:#C7D2FE !important; font-size:0.74rem; font-weight:600; cursor:pointer;" data-bs-toggle="dropdown" aria-expanded="false">'
                . '<i class="fas fa-cubes me-1.5" style="font-size:0.7rem;"></i><span>Multi-Standar (' . $bCount . ')</span></button>'
                . '<ul class="dropdown-menu dropdown-menu-start shadow-lg border-0 p-2.5 rounded-3" style="min-width: 250px; font-size: 0.78rem;">'
                . '<li class="dropdown-header text-muted fw-bold px-1 py-1" style="font-size: 0.68rem;">STANDAR UTAMA TERCAKUP:</li>'
                . $bidangItemsHtml
                . '</ul></div>'
                . '<div class="text-muted text-truncate" style="font-size: 0.72rem; max-width: 175px;" title="' . htmlspecialchars(implode(', ', $uniqueBidangs)) . '">' . htmlspecialchars(implode(', ', $uniqueBidangs)) . '</div></div>';
        }

        $searchParts = [];
        foreach ($butirDetails as $det) {
            $searchParts[] = $det['root_name'] . ' ' . $det['sub_name'] . ' ' . $det['topik'] . ' ' . $det['nomor'] . ' ' . $det['pernyataan'];
        }

        return [
            'is_new_scheme' => true,
            'standards_count' => $stdCount,
            'bidang_count' => $bCount,
            'standards_html' => $standardsHtml,
            'bidang_html' => $bidangHtml,
            'bidang_ids' => array_values(array_unique(array_filter($bidangIds))),
            'butir_ids' => $allButirIds,
            'butir_details' => $butirDetails,
            'standards_text' => implode(' ', $searchParts),
            'unique_standards' => $uniqueStandards,
            'unique_bidangs' => $uniqueBidangs
        ];
    }

    // JALUR 2: SKEMA LAMA (< 2026/2027) ATAU FALLBACK AMAN DOKUMEN UJI EKSISTING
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
        'is_new_scheme' => false,
        'standards_count' => $stdCount,
        'bidang_count' => $bCount,
        'standards_html' => $standardsHtml,
        'bidang_html' => $bidangHtml,
        'bidang_ids' => array_values(array_unique(array_filter($bidangIds))),
        'butir_ids' => [],
        'butir_details' => [],
        'standards_text' => implode(' ', $uniqueStandards),
        'unique_standards' => $uniqueStandards,
        'unique_bidangs' => $uniqueBidangs
    ];
}

/**
 * Render sel/blok tampilan Bidang/Standar Utama + Nomor & Pernyataan (adaptif 2026+ & legacy)
 */
function render_doc_bidang_and_standards_cell(array $doc, bool $showStatement = false): string {
    $adaptive = get_doc_adaptive_standards_and_bidang($doc);
    $html = '<div style="line-height:1.35; word-break:break-word;">' . $adaptive['bidang_html'] . '</div>';
    if ($showStatement && !empty($adaptive['butir_ids'])) {
        $html .= '<div class="mt-1.5 d-flex flex-column gap-1">' . render_butir_standar_badges($adaptive['butir_ids'], null, true) . '</div>';
    } elseif (!empty($adaptive['standards_html'])) {
        $html .= '<div class="mt-1">' . $adaptive['standards_html'] . '</div>';
    }
    return $html;
}

/**
 * Format teks multi-baris secara bersih tanpa terpengaruh indentasi HTML template.
 */
function render_clean_multiline_text(?string $text): string {
    $trimmed = trim((string)$text);
    if ($trimmed === '') return '';
    return nl2br(htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8'));
}

/**
 * Render daftar Bidang/Standar Utama dan Butir Standar lengkap tanpa pemotongan (...) untuk modal detail.
 */
function render_modal_standards_detail(array $adaptive, array $doc = []): string {
    $uniqueBidangs = $adaptive['unique_bidangs'] ?? [];
    $isNew = !empty($adaptive['is_new_scheme']);
    $html = '';

    if (!empty($uniqueBidangs)) {
        $html .= '<div class="d-flex flex-wrap align-items-center gap-1.5">';
        foreach ($uniqueBidangs as $bName) {
            if ($isNew) {
                $html .= '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5 border text-wrap text-start" style="background:#EEF2FF; color:#3730A3; border-color:#C7D2FE !important; font-size:0.75rem; font-weight:700; line-height:1.35;">'
                    . '<i class="fas fa-cubes flex-shrink-0" style="font-size:0.7rem;"></i><span>' . htmlspecialchars($bName) . '</span></span>';
            } else {
                $html .= '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5 border text-wrap text-start" style="background:#F5F3FF; color:#6D28D9; border-color:#DDD6FE !important; font-size:0.75rem; font-weight:700; line-height:1.35;">'
                    . '<i class="fas fa-layer-group flex-shrink-0" style="font-size:0.7rem;"></i><span>' . htmlspecialchars($bName) . '</span></span>';
            }
        }
        $html .= '</div>';
    }

    if ($isNew && !empty($adaptive['butir_details'])) {
        $items = array_values($adaptive['butir_details']);
        $total = count($items);
        $collapseId = 'stdDetail_' . (int)($doc['id'] ?? 0) . '_' . substr(md5(implode(',', array_keys($adaptive['butir_details']))), 0, 6);

        $renderButirCard = static function (array $det): string {
            $topicHtml = (!empty($det['topik']) && strcasecmp($det['topik'], $det['sub_name'] ?? '') !== 0)
                ? '<span class="text-muted" style="font-size:0.71rem;">&bull; ' . htmlspecialchars($det['topik']) . '</span>'
                : '';
            return '<div class="p-2.5 rounded-3 border" style="background:#F8FAFC; border-color:#E2E8F0 !important;">'
                . '<div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">'
                . '<span class="badge rounded-pill px-2 py-0.5 border" style="background:#EEF2FF; color:#4338CA; border-color:#C7D2FE !important; font-size:0.69rem; font-weight:700;">' . htmlspecialchars($det['root_name']) . '</span>'
                . '<span class="badge rounded-pill px-2 py-0.5 border" style="background:#EFF6FF; color:#1D4ED8; border-color:#BFDBFE !important; font-size:0.69rem; font-weight:700;"><i class="fas fa-list-check me-1" style="font-size:0.65rem;"></i>' . htmlspecialchars($det['compact']) . '</span>'
                . $topicHtml
                . '</div>'
                . '<div class="text-dark" style="font-size:0.79rem; line-height:1.5; white-space:normal; overflow-wrap:anywhere;">' . render_clean_multiline_text($det['pernyataan'] ?? '') . '</div>'
                . '</div>';
        };

        $html .= '<div class="d-flex flex-column gap-2 mt-2.5">';
        $visibleLimit = $total > 4 ? 3 : $total;
        for ($i = 0; $i < $visibleLimit; $i++) {
            $html .= $renderButirCard($items[$i]);
        }
        if ($total > 4) {
            $restCount = $total - 3;
            $html .= '<div class="collapse" id="' . $collapseId . '"><div class="d-flex flex-column gap-2">';
            for ($i = 3; $i < $total; $i++) {
                $html .= $renderButirCard($items[$i]);
            }
            $html .= '</div></div>';
            $html .= '<div><button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold" style="font-size:0.74rem;" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '" aria-expanded="false">'
                . '<i class="fas fa-chevron-down me-1"></i>Lihat +' . $restCount . ' Butir Standar Lainnya</button></div>';
        }
        $html .= '</div>';
    } elseif (!empty($adaptive['unique_standards'])) {
        $html .= '<div class="d-flex flex-wrap align-items-center gap-1.5 mt-2">';
        foreach ($adaptive['unique_standards'] as $sName) {
            $html .= '<span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center border text-wrap text-start" style="background:#EFF6FF; color:#1D4ED8; border-color:#BFDBFE !important; font-size:0.73rem; font-weight:600; line-height:1.35;">'
                . '<i class="fas fa-bookmark text-primary opacity-75 me-1.5 flex-shrink-0" style="font-size:0.68rem;"></i><span>' . htmlspecialchars($sName) . '</span></span>';
        }
        $html .= '</div>';
    }

    return $html !== '' ? $html : '<span class="text-muted small">-</span>';
}

/**
 * Sinkronisasi butir standar skema 2026/2027+ untuk berkas ppepp_document_files
 * Sekaligus menurunkan sub_bidang_id induknya agar filter kelompok & relasi lama tetap sinkron.
 */
function sync_file_butir(PDO $pdo, int $fileId, array $butirIds): array {
    $butirIds = array_values(array_unique(array_filter(array_map('intval', $butirIds))));
    $pdo->prepare("UPDATE ppepp_document_files SET butir_ids = ? WHERE id = ?")
        ->execute([!empty($butirIds) ? json_encode($butirIds) : null, $fileId]);

    $pdo->prepare("DELETE FROM ppepp_document_file_butir WHERE document_file_id = ?")->execute([$fileId]);
    $derivedSubs = [];
    $derivedBidangs = [];
    if (!empty($butirIds)) {
        $stmtIns = $pdo->prepare("INSERT IGNORE INTO ppepp_document_file_butir (document_file_id, butir_id) VALUES (?, ?)");
        foreach ($butirIds as $bId) {
            $stmtIns->execute([$fileId, $bId]);
        }
        $ph = implode(',', array_fill(0, count($butirIds), '?'));
        $stmtMeta = $pdo->prepare("SELECT DISTINCT bidang_id, sub_bidang_id FROM standar_butir_items WHERE id IN ({$ph})");
        $stmtMeta->execute($butirIds);
        foreach ($stmtMeta->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!empty($r['sub_bidang_id'])) $derivedSubs[] = (int)$r['sub_bidang_id'];
            if (!empty($r['bidang_id'])) $derivedBidangs[] = (int)$r['bidang_id'];
        }
    }
    return [
        'sub_bidang_ids' => array_values(array_unique($derivedSubs)),
        'bidang_ids' => array_values(array_unique($derivedBidangs)),
    ];
}

/**
 * Sinkronisasi seluruh butir standar skema 2026/2027+ pada dokumen induk ppepp_documents
 */
function sync_document_butir(PDO $pdo, int $documentId, array $butirIds): array {
    $butirIds = array_values(array_unique(array_filter(array_map('intval', $butirIds))));
    $pdo->prepare("UPDATE ppepp_documents SET butir_ids = ? WHERE id = ?")
        ->execute([!empty($butirIds) ? json_encode($butirIds) : null, $documentId]);

    $pdo->prepare("DELETE FROM ppepp_document_butir WHERE document_id = ?")->execute([$documentId]);
    $derivedSubs = [];
    $derivedBidangs = [];
    if (!empty($butirIds)) {
        $stmtIns = $pdo->prepare("INSERT IGNORE INTO ppepp_document_butir (document_id, butir_id) VALUES (?, ?)");
        foreach ($butirIds as $bId) {
            $stmtIns->execute([$documentId, $bId]);
        }
        $ph = implode(',', array_fill(0, count($butirIds), '?'));
        $stmtMeta = $pdo->prepare("SELECT DISTINCT bidang_id, sub_bidang_id FROM standar_butir_items WHERE id IN ({$ph})");
        $stmtMeta->execute($butirIds);
        foreach ($stmtMeta->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!empty($r['sub_bidang_id'])) $derivedSubs[] = (int)$r['sub_bidang_id'];
            if (!empty($r['bidang_id'])) $derivedBidangs[] = (int)$r['bidang_id'];
        }
    }
    return [
        'sub_bidang_ids' => array_values(array_unique($derivedSubs)),
        'bidang_ids' => array_values(array_unique($derivedBidangs)),
    ];
}

/**
 * Ambil opsi filter Bidang/Standar & Kelompok/Butir sesuai filter Tahun Akademik serta cakupan unit
 */
function get_bidang_standar_filter_options(PDO $db, ?string $tahunAkademik = '', ?int $fakultasId = null, ?int $prodiId = null): array {
    $ta = trim((string)$tahunAkademik);
    $schemaMode = 'all';
    if ($ta !== '' && strcasecmp($ta, 'Semua') !== 0) {
        $schemaMode = is_new_standar_period($ta) ? '2026' : 'legacy';
    }

    $scopeCondB = "(scope = 'universitas'";
    $paramsB = [];
    if ($prodiId && $fakultasId) {
        $scopeCondB .= " OR (scope = 'fakultas' AND fakultas_id = ?) OR (scope = 'prodi' AND prodi_id = ?)";
        $paramsB[] = $fakultasId;
        $paramsB[] = $prodiId;
    } elseif ($fakultasId) {
        $scopeCondB .= " OR (scope = 'fakultas' AND fakultas_id = ?) OR (scope = 'prodi' AND prodi_id IN (SELECT id FROM prodis WHERE fakultas_id = ?))";
        $paramsB[] = $fakultasId;
        $paramsB[] = $fakultasId;
    } elseif ($prodiId) {
        $scopeCondB .= " OR (scope = 'prodi' AND prodi_id = ?)";
        $paramsB[] = $prodiId;
    }
    $scopeCondB .= ")";

    $stmtB = $db->prepare("SELECT id, kode_bidang, nama_bidang, COALESCE(versi_skema, 'legacy') AS versi_skema, scope FROM bidang_standar WHERE is_active = 1 AND {$scopeCondB} ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC");
    $stmtB->execute($paramsB);
    $allBidangs = $stmtB->fetchAll(PDO::FETCH_ASSOC);

    $bidangLegacy = [];
    $bidang2026 = [];
    foreach ($allBidangs as $b) {
        if (($b['versi_skema'] ?? 'legacy') === '2026') {
            $bidang2026[] = $b;
        } else {
            $bidangLegacy[] = $b;
        }
    }

    $stmtS = $db->prepare("SELECT sb.id, sb.bidang_id, sb.kode_sub_bidang, sb.nama_sub_bidang, COALESCE(sb.versi_skema, 'legacy') AS versi_skema, b.nama_bidang FROM sub_bidang_standar sb JOIN bidang_standar b ON sb.bidang_id = b.id WHERE sb.is_active = 1 AND b.is_active = 1 ORDER BY sb.bidang_id ASC, sb.id ASC");
    $stmtS->execute();
    $allSubs = $stmtS->fetchAll(PDO::FETCH_ASSOC);
    $subLegacy = [];
    $sub2026 = [];
    foreach ($allSubs as $s) {
        if (($s['versi_skema'] ?? 'legacy') === '2026') {
            $sub2026[] = $s;
        } else {
            $subLegacy[] = $s;
        }
    }

    $butir2026 = array_values(get_all_butir_standar_map());

    return [
        'schema_mode' => $schemaMode,
        'bidang_label' => $schemaMode === '2026' ? 'Standar' : ($schemaMode === 'legacy' ? 'Bidang' : 'Bidang / Standar'),
        'sub_label' => $schemaMode === '2026' ? 'Kelompok Standar' : ($schemaMode === 'legacy' ? 'Sub-Standar' : 'Kelompok / Sub-Standar'),
        'bidang_legacy' => $bidangLegacy,
        'bidang_2026' => $bidang2026,
        'sub_legacy' => $subLegacy,
        'sub_2026' => $sub2026,
        'butir_2026' => $butir2026,
        'bidang_combined' => $schemaMode === '2026' ? $bidang2026 : ($schemaMode === 'legacy' ? $bidangLegacy : array_merge($bidang2026, $bidangLegacy)),
    ];
}

/**
 * Bangun klausa SQL filter adaptif Bidang/Standar, Kelompok/Sub-Bidang, dan Butir Standar
 */
function build_adaptive_standard_filter_sql(string $docAlias = 'd', int $bidangId = 0, int $subBidangId = 0, int $butirId = 0, bool $useNamedParams = false, string $paramPrefix = 'af'): array {
    $clauses = [];
    $params = [];
    $addParam = static function (string $key, int $val) use (&$params, $useNamedParams): string {
        if ($useNamedParams) {
            $ph = ':' . $key;
            $params[$ph] = $val;
            return $ph;
        }
        $params[] = $val;
        return '?';
    };

    if ($bidangId > 0) {
        $p1 = $addParam("{$paramPrefix}_b1", $bidangId);
        $p2 = $addParam("{$paramPrefix}_b2", $bidangId);
        $p3 = $addParam("{$paramPrefix}_b3", $bidangId);
        $clauses[] = "(
            {$docAlias}.bidang_id = {$p1}
            OR EXISTS (
                SELECT 1 FROM ppepp_document_sub_bidang ds
                JOIN sub_bidang_standar sb ON sb.id = ds.sub_bidang_id
                WHERE ds.document_id = {$docAlias}.id AND sb.bidang_id = {$p2}
            )
            OR EXISTS (
                SELECT 1 FROM ppepp_document_butir db
                JOIN standar_butir_items bt ON bt.id = db.butir_id
                WHERE db.document_id = {$docAlias}.id AND bt.bidang_id = {$p3}
            )
        )";
    }
    if ($subBidangId > 0) {
        $p1 = $addParam("{$paramPrefix}_s1", $subBidangId);
        $p2 = $addParam("{$paramPrefix}_s2", $subBidangId);
        $p3 = $addParam("{$paramPrefix}_s3", $subBidangId);
        $clauses[] = "(
            {$docAlias}.sub_bidang_id = {$p1}
            OR EXISTS (
                SELECT 1 FROM ppepp_document_sub_bidang ds
                WHERE ds.document_id = {$docAlias}.id AND ds.sub_bidang_id = {$p2}
            )
            OR EXISTS (
                SELECT 1 FROM ppepp_document_butir db
                JOIN standar_butir_items bt ON bt.id = db.butir_id
                WHERE db.document_id = {$docAlias}.id AND bt.sub_bidang_id = {$p3}
            )
        )";
    }
    if ($butirId > 0) {
        $p1 = $addParam("{$paramPrefix}_bt1", $butirId);
        $clauses[] = "EXISTS (
            SELECT 1 FROM ppepp_document_butir db
            WHERE db.document_id = {$docAlias}.id AND db.butir_id = {$p1}
        )";
    }
    return ['clauses' => $clauses, 'params' => $params];
}

/**
 * Ambil peta versi_skema ('2026'|'legacy') per bidang_id (di-cache per request)
 */
function get_bidang_versi_map(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    try {
        if (class_exists('Database')) {
            $db = Database::getInstance()->getConnection();
            $rows = $db->query("SELECT id, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $cache[(int)$r['id']] = ($r['versi_skema'] === '2026') ? '2026' : 'legacy';
            }
        }
    } catch (\Throwable $e) {
        // Fallback aman
    }
    return $cache;
}

/**
 * Render opsi <select> filter Bidang/Standar yang sadar periode (<2026/2027 vs 2026/2027+)
 */
function render_bidang_filter_options(array $bidangList, $selectedId = '', ?string $tahunFilter = '', string $allLabel = ''): string {
    $ta = trim((string)$tahunFilter);
    $mode = ($ta !== '' && strcasecmp($ta, 'Semua') !== 0)
        ? (is_new_standar_period($ta) ? '2026' : 'legacy')
        : 'all';

    $label2026 = 'Semua Standar (2026+)';
    $labelLegacy = 'Semua Bidang';
    $labelBoth = $allLabel !== '' ? $allLabel : 'Semua Bidang / Standar';
    $activeLabel = $mode === '2026' ? $label2026 : ($mode === 'legacy' ? $labelLegacy : $labelBoth);

    $versiMap = get_bidang_versi_map();
    $opt2026 = [];
    $optLegacy = [];
    foreach ($bidangList as $b) {
        $bId = (int)($b['id'] ?? 0);
        if ($bId <= 0) continue;
        $versi = $b['versi_skema'] ?? ($versiMap[$bId] ?? 'legacy');
        if ($versi === '2026') {
            $opt2026[] = $b;
        } else {
            $optLegacy[] = $b;
        }
    }

    $selStr = (string)$selectedId;
    $html = '<option value="" data-all-label-both="' . htmlspecialchars($labelBoth) . '" data-all-label-2026="' . htmlspecialchars($label2026) . '" data-all-label-legacy="' . htmlspecialchars($labelLegacy) . '">' . htmlspecialchars($activeLabel) . '</option>';

    $renderOpts = static function (array $items, string $versi) use ($selStr): string {
        $out = '';
        foreach ($items as $b) {
            $bId = (string)$b['id'];
            $sel = ($selStr !== '' && $selStr === $bId) ? ' selected' : '';
            $name = htmlspecialchars($b['nama_bidang'] ?? '');
            $out .= '<option value="' . htmlspecialchars($bId) . '" data-versi="' . $versi . '"' . $sel . '>' . $name . '</option>';
        }
        return $out;
    };

    if (!empty($opt2026)) {
        $hiddenAttr = ($mode === 'legacy') ? ' hidden disabled' : '';
        $html .= '<optgroup label="Skema 2026/2027+ (Standar Utama)" data-versi-group="2026"' . $hiddenAttr . '>';
        $html .= $renderOpts($opt2026, '2026');
        $html .= '</optgroup>';
    }
    if (!empty($optLegacy)) {
        $hiddenAttr = ($mode === '2026') ? ' hidden disabled' : '';
        $html .= '<optgroup label="Skema &lt; 2026/2027 (Bidang Lama)" data-versi-group="legacy"' . $hiddenAttr . '>';
        $html .= $renderOpts($optLegacy, 'legacy');
        $html .= '</optgroup>';
    }
    return $html;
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
 * Turunkan sub_bidang_ids & bidang_ids induk dari sekumpulan butir_ids (Skema 2026+)
 */
function derive_standards_from_butir_ids(PDO $pdo, array $butirIds): array {
    $butirIds = array_values(array_unique(array_filter(array_map('intval', $butirIds))));
    if (empty($butirIds)) {
        return ['butir_ids' => [], 'sub_bidang_ids' => [], 'bidang_ids' => []];
    }
    $ph = implode(',', array_fill(0, count($butirIds), '?'));
    $stmt = $pdo->prepare("SELECT DISTINCT bidang_id, sub_bidang_id FROM standar_butir_items WHERE id IN ({$ph})");
    $stmt->execute($butirIds);
    $subs = [];
    $bidangs = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (!empty($r['sub_bidang_id'])) $subs[] = (int)$r['sub_bidang_id'];
        if (!empty($r['bidang_id'])) $bidangs[] = (int)$r['bidang_id'];
    }
    return [
        'butir_ids' => $butirIds,
        'sub_bidang_ids' => array_values(array_unique($subs)),
        'bidang_ids' => array_values(array_unique($bidangs)),
    ];
}

/**
 * Sinkronisasi butir & sub_bidang secara bersamaan untuk satu berkas (ppepp_document_files)
 */
function sync_file_standards_dual(PDO $pdo, int $fileId, array $subIds, array $butirIds): void {
    $butirIds = array_values(array_unique(array_filter(array_map('intval', $butirIds))));
    if (!empty($butirIds)) {
        $derived = sync_file_butir($pdo, $fileId, $butirIds);
        $mergedSubs = array_values(array_unique(array_merge($subIds, $derived['sub_bidang_ids'])));
        sync_file_sub_bidang($pdo, $fileId, $mergedSubs);
    } else {
        $pdo->prepare("UPDATE ppepp_document_files SET butir_ids = NULL WHERE id = ?")->execute([$fileId]);
        $pdo->prepare("DELETE FROM ppepp_document_file_butir WHERE document_file_id = ?")->execute([$fileId]);
        sync_file_sub_bidang($pdo, $fileId, $subIds);
    }
}

/**
 * Sinkronisasi butir & sub_bidang secara bersamaan untuk dokumen induk (ppepp_documents)
 */
function sync_document_standards_dual(PDO $pdo, int $documentId, array $subIds, array $butirIds): void {
    $butirIds = array_values(array_unique(array_filter(array_map('intval', $butirIds))));
    if (!empty($butirIds)) {
        $derived = sync_document_butir($pdo, $documentId, $butirIds);
        $mergedSubs = array_values(array_unique(array_merge($subIds, $derived['sub_bidang_ids'])));
        sync_document_sub_bidang($pdo, $documentId, $mergedSubs);
    } else {
        $pdo->prepare("UPDATE ppepp_documents SET butir_ids = NULL WHERE id = ?")->execute([$documentId]);
        $pdo->prepare("DELETE FROM ppepp_document_butir WHERE document_id = ?")->execute([$documentId]);
        sync_document_sub_bidang($pdo, $documentId, $subIds);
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
 * Render HTML picker pemilih standar mutu untuk file / link
 * Mendukung skema 'legacy' (< 2026/2027: Sub-Bidang) maupun '2026' (>= 2026/2027: Kelompok & Nomor/Pernyataan Standar)
 */
function render_sub_standar_picker_html(
    string $inputName,
    array $selectedIds = [],
    string $uniqueKey = '',
    array $bidangList = [],
    array $subBidangList = [],
    ?int $currentBidangId = null,
    string $schemaMode = 'legacy',
    array $butirList = []
): string {
    if (empty($uniqueKey)) $uniqueKey = 'picker_' . bin2hex(random_bytes(4));
    $selectedIds = array_values(array_filter(array_map('intval', $selectedIds)));
    $schemaMode = ($schemaMode === '2026') ? '2026' : 'legacy';
    $effectiveInputName = $inputName;
    if ($schemaMode === '2026') {
        $effectiveInputName = str_replace(['sub_bidang_ids', 'sub_bidang'], ['butir_ids', 'butir'], $inputName);
    }

    $hasBidang = !empty($currentBidangId) && (int)$currentBidangId > 0;
    $badgesHtml = '';
    $optionsHtml = '';
    $groupTabsHtml = '';

    if ($schemaMode === '2026') {
        if (empty($butirList)) {
            $butirList = array_values(get_all_butir_standar_map());
        }
        $filteredButirs = $hasBidang
            ? array_values(array_filter($butirList, fn($bt) => (int)$bt['bidang_id'] === (int)$currentBidangId))
            : [];
        $validButirIds = array_map(fn($bt) => (int)$bt['id'], $filteredButirs);
        $selectedIds = array_values(array_intersect($selectedIds, $validButirIds));

        $butirMap = [];
        foreach ($filteredButirs as $bt) {
            $butirMap[(int)$bt['id']] = $bt;
        }

        foreach ($selectedIds as $btId) {
            if (!isset($butirMap[$btId])) continue;
            $lbl = format_butir_standar_labels($butirMap[$btId]);
            $badgeTitle = htmlspecialchars($lbl['tooltip']);
            $badgeLabel = htmlspecialchars($lbl['compact']);
            $badgesHtml .= '
                <span class="badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm" 
                      style="background: #EEF2FF; color: #3730A3; border-color: #C7D2FE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;" 
                      id="badge_' . $uniqueKey . '_' . $btId . '" title="' . $badgeTitle . '">
                    <i class="fas fa-list-check opacity-75 flex-shrink-0" style="font-size: 0.7rem; color:#4F46E5 !important;"></i>
                    <span>' . $badgeLabel . '</span>
                    <i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0" 
                       onclick="removeSubStandarTag(\'' . $uniqueKey . '\', ' . $btId . ')" title="Hapus butir standar ini"></i>
                </span>
            ';
        }

        if (!$hasBidang) {
            $optionsHtml = '
                <div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice">
                    <i class="fas fa-arrow-left text-primary me-1"></i> Silakan pilih Standar Utama pada formulir dokumen terlebih dahulu
                </div>
            ';
        } elseif (empty($filteredButirs)) {
            $optionsHtml = '
                <div class="px-3 py-3 text-center text-muted small fst-italic">
                    Belum ada butir pernyataan standar untuk Standar Utama ini.
                </div>
            ';
        } else {
            // Kelompokkan butir menurut Kelompok Standar (sub_bidang_id)
            $grouped = [];
            foreach ($filteredButirs as $bt) {
                $sId = (int)$bt['sub_bidang_id'];
                if (!isset($grouped[$sId])) {
                    $grouped[$sId] = [
                        'name' => $bt['nama_sub_bidang'] ?? 'Kelompok Standar',
                        'items' => []
                    ];
                }
                $grouped[$sId]['items'][] = $bt;
            }

            if (count($grouped) > 1) {
                $groupTabsHtml = '<div class="d-flex flex-wrap gap-1 px-1 pb-2 mb-1.5 border-bottom sub-group-pills" id="group_pills_' . $uniqueKey . '">';
                $groupTabsHtml .= '<button type="button" class="btn btn-xs btn-primary rounded-pill px-2 py-0.5 active" style="font-size:0.69rem;" onclick="filterSubStandarGroup(\'' . $uniqueKey . '\', \'all\', this)">Semua (' . count($filteredButirs) . ')</button>';
                foreach ($grouped as $gSubId => $gInfo) {
                    $groupTabsHtml .= '<button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5" style="font-size:0.69rem;" onclick="filterSubStandarGroup(\'' . $uniqueKey . '\', \'' . $gSubId . '\', this)">' . htmlspecialchars($gInfo['name']) . ' (' . count($gInfo['items']) . ')</button>';
                }
                $groupTabsHtml .= '</div>';
            }

            foreach ($grouped as $gSubId => $gInfo) {
                $optionsHtml .= '
                    <div class="px-2.5 py-1.5 mt-1.5 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between sub-group-header" data-group-id="' . $gSubId . '" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                        <span class="text-truncate"><i class="fas fa-folder-open text-primary me-1"></i> ' . htmlspecialchars($gInfo['name']) . '</span>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill" style="font-size: 0.68rem;">' . count($gInfo['items']) . ' Butir</span>
                    </div>
                ';
                $lastTopik = '';
                foreach ($gInfo['items'] as $bt) {
                    $btId = (int)$bt['id'];
                    $lbl = format_butir_standar_labels($bt);
                    $isChecked = in_array($btId, $selectedIds, true) ? 'checked' : '';
                    if ($lbl['topik'] !== '' && strcasecmp($lbl['topik'], $gInfo['name']) !== 0 && $lbl['topik'] !== $lastTopik) {
                        $optionsHtml .= '<div class="px-2.5 pt-1.5 pb-0.5 text-uppercase fw-bold text-primary sub-topic-header" data-group-id="' . $gSubId . '" style="font-size:0.66rem; letter-spacing:0.4px;"><i class="fas fa-caret-right me-1"></i>' . htmlspecialchars($lbl['topik']) . '</div>';
                        $lastTopik = $lbl['topik'];
                    }
                    $searchStr = strtolower($lbl['root_name'] . ' ' . $lbl['sub_name'] . ' ' . $lbl['topik'] . ' ' . $lbl['nomor'] . ' ' . $lbl['pernyataan'] . ' ' . ($bt['indikator'] ?? ''));
                    $shortBadgeText = htmlspecialchars($lbl['compact'], ENT_QUOTES);
                    $tooltipAttr = htmlspecialchars($lbl['tooltip'], ENT_QUOTES);
                    $optionsHtml .= '
                        <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item border-bottom border-light" 
                               style="font-size: 0.78rem; white-space: normal;" 
                               data-group-id="' . $gSubId . '"
                               data-search-text="' . htmlspecialchars($searchStr) . '">
                            <input type="checkbox" class="form-check-input flex-shrink-0 mt-1 sub-check-input" 
                                   name="' . htmlspecialchars($effectiveInputName) . '" value="' . $btId . '" ' . $isChecked . ' 
                                   onchange="handleSubStandarCheckChange(\'' . $uniqueKey . '\', this, ' . $btId . ', \'' . htmlspecialchars($lbl['nomor'], ENT_QUOTES) . '\', \'' . $shortBadgeText . '\', \'' . $tooltipAttr . '\')">
                            <div class="lh-sm w-100">
                                <div class="d-flex align-items-center gap-1.5 mb-0.5">
                                    <span class="badge bg-indigo text-white px-1.5 py-0.5" style="background:#4F46E5; font-size:0.68rem;">No. ' . htmlspecialchars($lbl['nomor']) . '</span>
                                    <span class="text-muted fw-semibold" style="font-size:0.69rem;">' . htmlspecialchars($lbl['sub_name']) . '</span>
                                </div>
                                <div class="text-dark" style="font-size:0.76rem;">' . htmlspecialchars($lbl['pernyataan']) . '</div>
                            </div>
                        </label>
                    ';
                }
            }
        }
    } else {
        if (empty($bidangList) || empty($subBidangList)) {
            $allSubs = get_all_sub_bidang_map();
            if (!empty($allSubs)) {
                $subBidangList = array_values(array_filter($allSubs, fn($sb) => ($sb['versi_skema'] ?? 'legacy') === 'legacy'));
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

        if ($hasBidang) {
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

        if (!$hasBidang || empty($bidangList)) {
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
                                       name="' . htmlspecialchars($effectiveInputName) . '" value="' . $sbId . '" ' . $isChecked . ' 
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
    }

    $emptyTargetNoun = ($schemaMode === '2026') ? 'Standar Utama' : 'Bidang';
    $pickerTitle = ($schemaMode === '2026') ? 'Nomor & Pernyataan Standar Berkas Ini:' : 'Standar Mutu Berkas Ini:';
    $searchPlaceholder = ($schemaMode === '2026') ? 'Cari nomor, topik, atau pernyataan standar...' : 'Cari nama standar...';

    $noSubPlaceholder = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
    $buttonLabel = $hasBidang
        ? '<i class="fas fa-plus-circle text-primary me-1.5"></i> Pilih / Tambah ' . ($schemaMode === '2026' ? 'Nomor & Pernyataan Standar...' : 'Standar...')
        : '<i class="fas fa-lock text-secondary me-1.5"></i> Silakan pilih ' . $emptyTargetNoun . ' pada dokumen terlebih dahulu';

    $toggleAttrs = $hasBidang
        ? 'data-bs-toggle="dropdown" data-bs-auto-close="outside" style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: pointer; background-color: #ffffff;"'
        : 'style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: not-allowed; background-color: #f8fafc; opacity: 0.85;"';

    return '
        <div class="sub-standar-picker-wrap p-3 rounded-3 bg-white border shadow-2xs mt-2" 
             id="picker_wrap_' . $uniqueKey . '" 
             data-picker-key="' . $uniqueKey . '" 
             data-input-name="' . htmlspecialchars($inputName) . '" 
             data-schema-mode="' . $schemaMode . '"
             data-current-bidang="' . (!empty($currentBidangId) ? (int)$currentBidangId : '') . '">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-1.5 picker-title-label" style="font-size: 0.82rem;">
                    <i class="fas fa-tags text-primary"></i>
                    <span>' . $pickerTitle . ' <span class="text-danger">*</span></span>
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
                <div class="dropdown-menu p-2.5 shadow-lg border rounded-3 w-100" style="max-height: 360px; overflow-y: auto; font-size: 0.8rem; z-index: 1060;">
                    <div class="px-1 pb-2 mb-1.5 border-bottom">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted px-2.5"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control py-1 px-2.5 picker-search-input" placeholder="' . $searchPlaceholder . '" onkeyup="filterSubStandarList(\'' . $uniqueKey . '\', this.value)">
                        </div>
                    </div>
                    <div class="sub-group-pills-wrap" id="group_pills_wrap_' . $uniqueKey . '">' . $groupTabsHtml . '</div>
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
 * Ambil daftar rentang tanggal (tanggal_mulai s/d tanggal_selesai) per Tahun Akademik
 * Diurutkan dari Tahun Akademik terbaru agar bila terjadi irisan tanggal, periode terbaru diprioritaskan.
 */
function get_tahun_akademik_date_ranges($db = null, bool $forceRefresh = false): array {
    static $cached = null;
    if ($cached !== null && $db === null && !$forceRefresh) {
        return $cached;
    }
    try {
        if ($db instanceof Database) {
            $pdo = $db->getConnection();
        } elseif ($db instanceof PDO) {
            $pdo = $db;
        } else {
            require_once ROOT_PATH . '/config/database.php';
            $pdo = Database::getInstance()->getConnection();
        }
        $rows = $pdo->query("
            SELECT tahun_akademik, tanggal_mulai, tanggal_selesai
            FROM tahun_akademik_settings
            WHERE tanggal_mulai IS NOT NULL AND tanggal_selesai IS NOT NULL
            ORDER BY tahun_akademik DESC, id DESC
        ")->fetchAll() ?: [];
        $ranges = [];
        foreach ($rows as $row) {
            $ta = normalize_tahun_akademik($row['tahun_akademik'] ?? '');
            if ($ta === '') continue;
            $ranges[] = [
                'tahun_akademik' => $ta,
                'tanggal_mulai' => substr((string)$row['tanggal_mulai'], 0, 10),
                'tanggal_selesai' => substr((string)$row['tanggal_selesai'], 0, 10),
            ];
        }
        if ($db === null) {
            $cached = $ranges;
        }
        return $ranges;
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Hitung otomatis Tahun Akademik berdasarkan Tanggal Dokumen
 * Prioritas:
 * 1. Cocokkan terhadap rentang tanggal_mulai - tanggal_selesai kustom dari pengaturan LPM
 *    (mengutamakan periode Tahun Akademik terbaru bila rentang tanggal beririsan).
 * 2. Fallback ke aturan bawaan 1 September - 31 Agustus bila di luar rentang terdaftar.
 */
function calculate_tahun_akademik_from_date(?string $dateStr, $db = null, bool $forceRefresh = false): string {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    if (!$ts) return '';
    $ymd = date('Y-m-d', $ts);

    $ranges = get_tahun_akademik_date_ranges($db, $forceRefresh);
    foreach ($ranges as $r) {
        if (!empty($r['tanggal_mulai']) && !empty($r['tanggal_selesai'])) {
            if ($ymd >= $r['tanggal_mulai'] && $ymd <= $r['tanggal_selesai']) {
                return $r['tahun_akademik'];
            }
        }
    }

    $year = (int)date('Y', $ts);
    $month = (int)date('n', $ts);
    if ($month >= 9) {
        return "{$year}/" . ($year + 1);
    }
    return ($year - 1) . "/{$year}";
}

/**
 * Cek apakah ekstensi berkas adalah berkas gambar / foto
 */
function is_image_extension(?string $ext): bool {
    if (empty($ext)) return false;
    return in_array(strtolower(trim($ext)), ['jpg', 'jpeg', 'png', 'webp']);
}

/**
 * Ambil seluruh daftar Tahun Akademik yang berstatus aktif/dibuka dari tabel academic_year_deadlines
 */
function get_active_tahun_akademik_list($db = null): array {
    try {
        if ($db instanceof Database) {
            $pdo = $db->getConnection();
        } elseif ($db instanceof PDO) {
            $pdo = $db;
        } else {
            require_once ROOT_PATH . '/config/database.php';
            $pdo = Database::getInstance()->getConnection();
        }
        $stmt = $pdo->query("SELECT * FROM academic_year_deadlines WHERE is_active = 1 ORDER BY tahun_akademik DESC");
        return $stmt->fetchAll() ?: [];
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Ambil data Tahun Akademik aktif utama (mengutamakan tahun kalender berjalan bila aktif)
 */
function get_active_tahun_akademik($db = null): ?array {
    $list = get_active_tahun_akademik_list($db);
    if (empty($list)) {
        return null;
    }
    $currentTa = calculate_tahun_akademik_from_date(date('Y-m-d'));
    foreach ($list as $row) {
        if (normalize_tahun_akademik($row['tahun_akademik'] ?? '') === $currentTa) {
            return $row;
        }
    }
    return $list[0];
}

/**
 * Cek status penguncian Tahun Akademik untuk unit tertentu (Prodi / Fakultas)
 * Mendukung multi-periode aktif tanpa wajib tenggat waktu.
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
        // Ambil info tahun akademik dari master periode & batas tenggat
        $stmtAy = $pdo->prepare("SELECT * FROM academic_year_deadlines WHERE tahun_akademik = ? LIMIT 1");
        $stmtAy->execute([$normTa]);
        $ayInfo = $stmtAy->fetch();

        $activeList = get_active_tahun_akademik_list($pdo);
        $activeTaStrings = array_values(array_filter(array_map(
            fn($r) => normalize_tahun_akademik($r['tahun_akademik'] ?? ''),
            $activeList
        )));

        $isInactiveYear = false;
        $isPastDeadline = false;
        $reason = '';

        if ($ayInfo) {
            if ((int)($ayInfo['is_active'] ?? 0) !== 1) {
                $isInactiveYear = true;
                $reason = "Periode Tahun Akademik {$normTa} sedang ditutup / nonaktif.";
            }
        } elseif (!empty($activeTaStrings) && !in_array($normTa, $activeTaStrings, true)) {
            $isInactiveYear = true;
            $reason = "Periode Tahun Akademik {$normTa} belum terdaftar atau sedang ditutup / nonaktif.";
        }

        if ($ayInfo && !empty($ayInfo['deadline_upload'])) {
            $deadlineTs = strtotime($ayInfo['deadline_upload']);
            if ($deadlineTs && time() > $deadlineTs) {
                $isPastDeadline = true;
                $deadlineFmt = date('d M Y, H:i', $deadlineTs) . ' WIB';
                $reason = !empty($reason)
                    ? $reason . " (Batas tenggat unggah: {$deadlineFmt})"
                    : "Tenggat unggah dokumen untuk Tahun Akademik {$normTa} telah berakhir pada {$deadlineFmt}.";
            }
        }

        // Jika periode aktif dibuka dan tidak melewati tenggat opsional -> langsung izinkan (TIDAK TERKUNCI)
        if (!$isInactiveYear && !$isPastDeadline) {
            return [
                'is_locked' => false,
                'reason' => '',
                'has_waiver' => false,
                'waiver' => null,
                'is_past_year' => false,
                'is_past_deadline' => false
            ];
        }

        // Jika periode ditutup atau lewat tenggat, cek apakah unit memiliki izin dispensasi aktif dari LPM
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
                'is_past_year' => $isInactiveYear,
                'is_past_deadline' => $isPastDeadline
            ];
        }

        // Terkunci! Butuh izin LPM
        return [
            'is_locked' => true,
            'reason' => $reason,
            'has_waiver' => false,
            'waiver' => null,
            'is_past_year' => $isInactiveYear,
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

if (!function_exists('validate_uploaded_file_candidate')) {
    /**
     * Validasi berkas unggahan (nama file, ekstensi, dan integritas header biner untuk file Office).
     * Menolak berkas kunci sementara MS Office (~$*), LibreOffice (.~lock.*), berkas sistem sampah,
     * serta berkas OOXML rusak berukuran kecil yang bukan arsip ZIP ('PK').
     *
     * @return array{allowed: bool, ext: string, reason: string}
     */
    function validate_uploaded_file_candidate(string $origName, string $tmpPath = '', ?string $rawBinary = null): array {
        $baseName = basename(str_replace('\\', '/', trim($origName)));
        $lowerName = strtolower($baseName);
        $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));

        if ($baseName === '') {
            return ['allowed' => false, 'ext' => '', 'reason' => 'Nama berkas unggahan tidak valid atau kosong.'];
        }

        if (strpos($baseName, '~$') === 0 || strpos($lowerName, '.~lock.') === 0) {
            return [
                'allowed' => false,
                'ext' => $ext,
                'reason' => "Berkas \"{$baseName}\" adalah file kunci sementara MS Office/LibreOffice dan bukan dokumen asli."
            ];
        }

        if (in_array($lowerName, ['thumbs.db', '.ds_store', 'desktop.ini', '__macosx'], true)) {
            return [
                'allowed' => false,
                'ext' => $ext,
                'reason' => "Berkas \"{$baseName}\" adalah file sistem sementara dan tidak dapat diunggah."
            ];
        }

        $tempExts = ['tmp', 'temp', 'bak', 'crdownload', 'part', 'swp', 'lnk'];
        if (in_array($ext, $tempExts, true)) {
            return [
                'allowed' => false,
                'ext' => $ext,
                'reason' => "Ekstensi \".{$ext}\" pada \"{$baseName}\" merupakan berkas sementara dan tidak diizinkan."
            ];
        }

        if (!is_allowed_upload_extension($ext)) {
            return [
                'allowed' => false,
                'ext' => $ext,
                'reason' => "Format/ekstensi berkas \"{$baseName}\" tidak diizinkan oleh sistem."
            ];
        }

        $byteLen = null;
        $headBytes = '';
        if ($rawBinary !== null) {
            $byteLen = strlen($rawBinary);
            $headBytes = substr($rawBinary, 0, 512);
        } elseif ($tmpPath !== '' && is_file($tmpPath)) {
            $fs = @filesize($tmpPath);
            if ($fs !== false) {
                $byteLen = (int)$fs;
            }
            $fh = @fopen($tmpPath, 'rb');
            if ($fh !== false) {
                $headBytes = (string)fread($fh, 512);
                fclose($fh);
            }
        }

        if ($byteLen !== null && in_array($ext, ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp'], true)) {
            if ($byteLen < 1024 && substr($headBytes, 0, 2) !== 'PK') {
                return [
                    'allowed' => false,
                    'ext' => $ext,
                    'reason' => "Berkas \"{$baseName}\" terdeteksi rusak atau berupa file kunci MS Office (bukan berkas " . strtoupper($ext) . " asli)."
                ];
            }
        }

        return ['allowed' => true, 'ext' => $ext, 'reason' => ''];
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
            'sub_bidang_ids' => !empty($doc['sub_bidang_id']) ? [$doc['sub_bidang_id']] : [],
            'butir_ids' => !empty($doc['butir_ids']) ? $doc['butir_ids'] : []
        ];
    }
}
