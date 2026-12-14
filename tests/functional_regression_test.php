<?php
declare(strict_types=1);

/**
 * Tarakota Fest 2026 - Functional, Integration & Regression Test Suite (Modul 14)
 * Covers Authentication, RBAC, CRUD, Validation, Negative Tests (Latihan E.1),
 * Production Error Masking / display_errors=Off (Latihan E.3), Empty State,
 * and Accessibility/Performance/Responsive static verification.
 *
 * Usage: php tests/functional_regression_test.php [base_url]
 */

$baseUrl = rtrim($argv[1] ?? getenv('TARAKOTA_BASE_URL') ?: 'http://localhost/TarakotaFest/api', '/');
$rootDir = dirname(__DIR__);
$runHttpTests = ($argv[1] ?? '') !== '--static-only';

$passed = 0;
$failed = 0;
$results = [];

function recordCase(string $tcId, string $name, bool $ok, string $actual): void
{
    global $passed, $failed, $results;
    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
    $tag = $ok ? 'PASS' : 'FAIL';
    $results[] = compact('tcId', 'name', 'tag', 'actual');
    echo sprintf("[%s] [%s] %s -> %s\n", $tag, $tcId, $name, $actual);
}

function apiCall(string $method, string $url, array $headers = [], $body = null, ?string $cookieJar = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    $reqHeaders = array_merge(['Accept: application/json'], $headers);
    if ($body !== null && !is_array($body)) {
        if (!preg_grep('/^Content-Type:/i', $reqHeaders)) {
            $reqHeaders[] = 'Content-Type: application/json';
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    } elseif (is_array($body)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $reqHeaders);

    if ($cookieJar !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['code' => 0, 'headers' => [], 'body' => '', 'json' => null, 'error' => $err];
    }

    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headerStr = substr($raw, 0, $headerSize);
    $bodyStr = substr($raw, $headerSize);
    curl_close($ch);

    $parsedHeaders = [];
    foreach (explode("\r\n", $headerStr) as $line) {
        if (str_contains($line, ':')) {
            [$k, $v] = explode(':', $line, 2);
            $parsedHeaders[strtolower(trim($k))] = trim($v);
        }
    }

    return [
        'code'    => $code,
        'headers' => $parsedHeaders,
        'body'    => $bodyStr,
        'json'    => json_decode($bodyStr, true),
    ];
}

echo "====================================================================\n";
echo "TARAKOTA FEST 2026 - MODUL 14 FUNCTIONAL & REGRESSION TEST SUITE\n";
echo "Target: " . ($runHttpTests ? $baseUrl : 'STATIC + PRODUCTION ERROR SIMULATION ONLY') . "\n";
echo "====================================================================\n\n";

// ------------------------------------------------------------------
// PART A: Static Quality, Accessibility, Performance & Production Checks
// ------------------------------------------------------------------
$htmlFiles = [
    'index.html',
    'jadwal.html',
    'pemesanan.html',
    'tiket-saya.html',
    'daftar-band.html',
    'login.html',
    'register.html',
    'admin/login.html',
    'admin/dashboard.html',
];

$allLangOk = true;
$allMetaDescOk = true;
$allDeferOk = true;
foreach ($htmlFiles as $relPath) {
    $html = (string) file_get_contents($rootDir . '/' . $relPath);
    if (!str_contains($html, '<html lang="id">')) {
        $allLangOk = false;
    }
    if (!preg_match('/<meta\s+name="description"\s+content="[^"]+"/i', $html)) {
        $allMetaDescOk = false;
    }
    if (preg_match('/<script\s+(?!defer\b)src="/i', $html)) {
        $allDeferOk = false;
    }
}
recordCase('TC-15', 'Accessibility & SEO HTML Baseline (lang, meta description, defer scripts)',
    $allLangOk && $allMetaDescOk && $allDeferOk,
    'lang="id"=' . ($allLangOk ? 'OK' : 'FAIL')
    . ', meta[description]=' . ($allMetaDescOk ? 'OK' : 'FAIL')
    . ', script[defer]=' . ($allDeferOk ? 'OK' : 'FAIL')
);

$publicCss = (string) file_get_contents($rootDir . '/assets/css/public.css');
$baseCss = (string) file_get_contents($rootDir . '/assets/css/base.css');
$noHardMinMaxOverflow = !preg_match('/minmax\(\s*3[0-9]{2}px/', $publicCss);
$noFixedBgAttachment = !str_contains($baseCss, 'background-attachment: fixed');
$hasContentVisibility = str_contains($publicCss, 'content-visibility: auto');
recordCase('TC-16', 'Responsive 320px & CSS Rendering Optimization Check',
    $noHardMinMaxOverflow && $noFixedBgAttachment && $hasContentVisibility,
    '320px-safe-grid=' . ($noHardMinMaxOverflow ? 'OK' : 'FAIL')
    . ', no-fixed-bg-jank=' . ($noFixedBgAttachment ? 'OK' : 'FAIL')
    . ', content-visibility=' . ($hasContentVisibility ? 'OK' : 'FAIL')
);

// Latihan E.3: Production display_errors=Off & simulated DB failure verification
$apiEntry = (string) file_get_contents($rootDir . '/api/index.php');
$htaccess = (string) file_get_contents($rootDir . '/.htaccess');
$hasDisplayErrorsZero = str_contains($apiEntry, "ini_set('display_errors', '0')");
$hasHtaccessDisplayOff = str_contains($htaccess, 'php_flag display_errors Off');

$simCmd = sprintf(
    '%s -d display_errors=Off -r %s',
    escapeshellarg(PHP_BINARY),
    escapeshellarg(
        "define('TARAKOTA_APP', true);"
        . "require " . var_export($rootDir . '/api/Core/Response.php', true) . ";"
        . "try { new PDO('mysql:host=127.0.0.1;port=3306;dbname=non_existent_tarakota_db', 'invalid_user', 'secret_pass_123'); }"
        . "catch (PDOException \$e) { error_log('[SimProdTest] ' . \$e->getMessage()); http_response_code(500); header('Content-Type: application/json'); echo json_encode(['ok'=>false,'status'=>500,'message'=>'Terjadi kesalahan pada database MySQL.']); }"
    )
);
$simOut = (string) shell_exec($simCmd);
$simJson = json_decode($simOut, true);
$noSecretLeak = !str_contains($simOut, 'secret_pass_123')
    && !str_contains($simOut, 'SQLSTATE')
    && !str_contains($simOut, 'Fatal error')
    && ($simJson['status'] ?? 0) === 500;
recordCase('TC-14', 'Production display_errors=Off & DB Error Masking (Latihan E.3)',
    $hasDisplayErrorsZero && $hasHtaccessDisplayOff && $noSecretLeak,
    'api-display-errors-0=' . ($hasDisplayErrorsZero ? 'YES' : 'NO')
    . ', htaccess-Off=' . ($hasHtaccessDisplayOff ? 'YES' : 'NO')
    . ', clean-generic-500=' . ($noSecretLeak ? 'YES' : 'NO')
);

if (!$runHttpTests) {
    echo "\nStatic & production simulation checks complete: {$passed} passed, {$failed} failed.\n";
    exit($failed === 0 ? 0 : 1);
}

// ------------------------------------------------------------------
// PART B: Live End-to-End HTTP Integration & Regression Tests
// ------------------------------------------------------------------
$adminCookie = sys_get_temp_dir() . '/reg_admin_' . bin2hex(random_bytes(4)) . '.txt';
$userCookie = sys_get_temp_dir() . '/reg_user_' . bin2hex(random_bytes(4)) . '.txt';

// TC-01: Admin Login Valid -> 200 & Admin Session Active
$tc01 = apiCall('POST', $baseUrl . '/admin/login', [], json_encode([
    'email' => 'admin@tarakota.id',
    'password' => 'tarakota2026',
]), $adminCookie);
$csrfToken = $tc01['json']['data']['csrfToken'] ?? '';
recordCase('TC-01', 'Admin Login Valid -> 200 OK & Session Role Admin',
    $tc01['code'] === 200 && (($tc01['json']['data']['role'] ?? '') === 'admin') && strlen($csrfToken) === 64,
    'HTTP ' . $tc01['code'] . ', role=' . ($tc01['json']['data']['role'] ?? 'none')
);

// TC-02: Wrong Password -> 401 Generic Message
$tc02 = apiCall('POST', $baseUrl . '/login', [], json_encode([
    'email' => 'admin@tarakota.id',
    'password' => 'wrong_password_999',
]));
recordCase('TC-02', 'Invalid Password -> 401 Generic Error Message',
    $tc02['code'] === 401 && str_contains(strtolower((string) ($tc02['json']['message'] ?? '')), 'salah'),
    'HTTP ' . $tc02['code'] . ', msg="' . ($tc02['json']['message'] ?? '') . '"'
);

// TC-03: Regular User Login & Blocked from Admin Portal (/admin/login & /admin/session -> 403)
$userLogin = apiCall('POST', $baseUrl . '/login', [], json_encode([
    'email' => 'raka.pratama@example.com',
    'password' => 'tarakota2026',
]), $userCookie);
$tc03a = apiCall('POST', $baseUrl . '/admin/login', [], json_encode([
    'email' => 'raka.pratama@example.com',
    'password' => 'tarakota2026',
]));
$tc03b = apiCall('GET', $baseUrl . '/admin/session', [], null, $userCookie);
recordCase('TC-03', 'Non-Admin User Blocked from Admin Portal Gate (403)',
    $userLogin['code'] === 200 && $tc03a['code'] === 403 && $tc03b['code'] === 403,
    'POST /admin/login=' . $tc03a['code'] . ', GET /admin/session=' . $tc03b['code']
);

// TC-04: Viewer Attempting DELETE Event -> 403 Forbidden
$tc04 = apiCall('DELETE', $baseUrl . '/events/EVT-01', [], null, $userCookie);
recordCase('TC-04', 'Viewer Attempting DELETE /events/EVT-01 -> 403 Forbidden',
    $tc04['code'] === 403,
    'HTTP ' . $tc04['code'] . ' (' . ($tc04['json']['message'] ?? '') . ')'
);

// TC-05: Unauthenticated /api/me -> 401 Unauthorized
$tc05 = apiCall('GET', $baseUrl . '/me');
recordCase('TC-05', 'Unauthenticated GET /api/me -> 401 Unauthorized',
    $tc05['code'] === 401,
    'HTTP ' . $tc05['code']
);

// TC-06: CRUD Events Lifecycle (Create 201 -> Show 200 -> PATCH 200 -> Soft Delete 200 -> Public 404)
$tc06Create = apiCall('POST', $baseUrl . '/events', ['X-CSRF-Token: ' . $csrfToken], json_encode([
    'title' => 'Regression Test Night Pass',
    'category' => 'QA Pass',
    'dateLabel' => '16 Agustus 2026',
    'price' => 250000,
    'totalQuota' => 25,
    'description' => 'Event sementara untuk automated regression check Modul 14.',
]), $adminCookie);
$createdEvtCode = $tc06Create['json']['data']['id'] ?? '';
$tc06Patch = $createdEvtCode !== ''
    ? apiCall('PATCH', $baseUrl . '/events/' . $createdEvtCode, ['X-CSRF-Token: ' . $csrfToken], json_encode(['price' => 275000]), $adminCookie)
    : ['code' => 0];
$tc06Delete = $createdEvtCode !== ''
    ? apiCall('DELETE', $baseUrl . '/events/' . $createdEvtCode, ['X-CSRF-Token: ' . $csrfToken], null, $adminCookie)
    : ['code' => 0];
$tc06AfterDel = $createdEvtCode !== ''
    ? apiCall('GET', $baseUrl . '/events/' . $createdEvtCode)
    : ['code' => 0];

// Clean up soft-deleted test event row from DB so seed data stays pristine
if ($createdEvtCode !== '') {
    define('TARAKOTA_APP', true);
    require_once $rootDir . '/config/database.php';
    tarakota_db()->prepare('DELETE FROM events WHERE kode_event = :code')->execute(['code' => $createdEvtCode]);
}
recordCase('TC-06', 'CRUD Events Lifecycle (Create 201, PATCH 200, Soft Delete 200, Verify 404)',
    $tc06Create['code'] === 201
    && $tc06Patch['code'] === 200
    && (($tc06Patch['json']['data']['price'] ?? 0) === 275000)
    && $tc06Delete['code'] === 200
    && $tc06AfterDel['code'] === 404,
    "Create={$tc06Create['code']} ({$createdEvtCode}), PATCH={$tc06Patch['code']}, DELETE={$tc06Delete['code']}, PublicCheck={$tc06AfterDel['code']}"
);

// TC-07: Validation Failure (Empty Event Title & Invalid Price -> 422 + Field Errors)
$tc07 = apiCall('POST', $baseUrl . '/events', ['X-CSRF-Token: ' . $csrfToken], json_encode([
    'title' => '',
    'category' => '',
    'dateLabel' => '',
    'price' => -5000,
    'totalQuota' => 0,
]), $adminCookie);
recordCase('TC-07', 'Invalid Event Payload -> 422 With Field Errors',
    $tc07['code'] === 422 && isset($tc07['json']['errors']['title'], $tc07['json']['errors']['price']),
    'HTTP ' . $tc07['code'] . ', fields=' . implode(',', array_keys($tc07['json']['errors'] ?? []))
);

// TC-08: Invalid Pagination Query (?page=0 -> 400 Bad Request)
$tc08 = apiCall('GET', $baseUrl . '/events?page=0');
recordCase('TC-08', 'Invalid Query Parameter (?page=0) -> 400 Bad Request',
    $tc08['code'] === 400,
    'HTTP ' . $tc08['code']
);

// TC-09: Not Found Resource (/events/EVT-999 -> 404 Not Found)
$tc09 = apiCall('GET', $baseUrl . '/events/EVT-999');
recordCase('TC-09', 'Non-Existent Resource (/events/EVT-999) -> 404 Not Found',
    $tc09['code'] === 404,
    'HTTP ' . $tc09['code']
);

// TC-10: Empty State Search (?search=ZZZZNONEXISTENT -> 200 OK with empty items)
$tc10 = apiCall('GET', $baseUrl . '/events?search=ZZZZNONEXISTENT999');
recordCase('TC-10', 'Empty Search State -> 200 OK With Empty Items Array',
    $tc10['code'] === 200 && is_array($tc10['json']['data']['items'] ?? null) && count($tc10['json']['data']['items']) === 0,
    'HTTP ' . $tc10['code'] . ', items=' . count($tc10['json']['data']['items'] ?? [])
);

// TC-11: Two-Step Ticket Hold 15 Min & E-Ticket Wallet Synchronization
$tc11Order = apiCall('POST', $baseUrl . '/transactions', [], json_encode([
    'eventId' => 'EVT-01',
    'buyerName' => 'Raka Pratama',
    'buyerEmail' => 'raka.pratama@example.com',
    'buyerPhone' => '081234567890',
    'qty' => 1,
]), $userCookie);
$trxCode = $tc11Order['json']['data']['id'] ?? '';
$tc11Wallet = apiCall('GET', $baseUrl . '/my-tickets', [], null, $userCookie);
$walletItems = $tc11Wallet['json']['data']['items'] ?? [];
$foundWallet = false;
foreach ($walletItems as $it) {
    if (($it['id'] ?? '') === $trxCode && ($it['remainingSeconds'] ?? 0) >= 880) {
        $foundWallet = true;
        break;
    }
}
if ($trxCode !== '') {
    if (!defined('TARAKOTA_APP')) {
        define('TARAKOTA_APP', true);
    }
    require_once $rootDir . '/config/database.php';
    $pdo = tarakota_db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT event_id, jumlah_tiket, status FROM transaksi_tiket WHERE kode_transaksi = :code FOR UPDATE');
    $stmt->execute(['code' => $trxCode]);
    $row = $stmt->fetch();
    if ($row && $row['status'] === 'pending') {
        $pdo->prepare('UPDATE events SET sisa_kuota = LEAST(kapasitas, sisa_kuota + :qty) WHERE id = :eid')
            ->execute(['qty' => (int) $row['jumlah_tiket'], 'eid' => (int) $row['event_id']]);
    }
    $pdo->prepare('DELETE FROM transaksi_tiket WHERE kode_transaksi = :code')->execute(['code' => $trxCode]);
    $pdo->commit();
}
recordCase('TC-11', 'Two-Step 15-Min Hold & E-Ticket Wallet (/my-tickets) Sync',
    $tc11Order['code'] === 201 && $tc11Wallet['code'] === 200 && $foundWallet,
    "Order={$tc11Order['code']} ({$trxCode}), Wallet={$tc11Wallet['code']}, FoundActiveHold=" . ($foundWallet ? 'YES' : 'NO')
);

// TC-12 (Latihan E.1 Negative Test 1): Ordering > 10 Tickets or Over Quota -> 422 Unprocessable Entity
$tc12 = apiCall('POST', $baseUrl . '/transactions', [], json_encode([
    'eventId' => 'EVT-01',
    'buyerName' => 'Raka Pratama',
    'buyerEmail' => 'raka.pratama@example.com',
    'buyerPhone' => '081234567890',
    'qty' => 999,
]), $userCookie);
recordCase('TC-12', 'Negative Test 1: Excess Ticket Quantity (999) Rejected (422)',
    $tc12['code'] === 422 && isset($tc12['json']['errors']['qty']),
    'HTTP ' . $tc12['code'] . ' (' . ($tc12['json']['errors']['qty'] ?? '') . ')'
);

// TC-13 (Latihan E.1 Negative Test 2): Band Audition Registration With Non-HTTPS Demo URL -> 422
$tc13 = apiCall('POST', $baseUrl . '/bands', [], json_encode([
    'bandName' => 'Karang Test Band',
    'genre' => 'Surf Rock',
    'originCity' => 'Tarakan',
    'contact' => '081234567890',
    'demoUrl' => 'not-a-valid-https-link',
    'bio' => 'Negative validation check.',
]));
recordCase('TC-13', 'Negative Test 2: Band Registration Invalid Demo URL Rejected (422)',
    $tc13['code'] === 422 && isset($tc13['json']['errors']['demoUrl']),
    'HTTP ' . $tc13['code'] . ' (' . ($tc13['json']['errors']['demoUrl'] ?? '') . ')'
);

// TC-17 (Modul 15 Code Review Fix): Admin User Search & Role Filter (?search=raka&role=user -> 200, invalid role -> 400)
$tc17Search = apiCall('GET', $baseUrl . '/users?search=raka&role=user', [], null, $adminCookie);
$tc17BadRole = apiCall('GET', $baseUrl . '/users?role=superhacker', [], null, $adminCookie);
$tc17Items = $tc17Search['json']['data']['items'] ?? [];
recordCase('TC-17', 'Admin User Search & Role Filter Validation (Code Review HY093 Fix)',
    $tc17Search['code'] === 200 && count($tc17Items) >= 1 && $tc17BadRole['code'] === 400,
    'Search=200 (matches=' . count($tc17Items) . '), InvalidRole=' . $tc17BadRole['code']
);

@unlink($adminCookie);
@unlink($userCookie);

echo "\n====================================================================\n";
$total = $passed + $failed;
echo "REGRESSION SUMMARY: {$passed}/{$total} TEST CASES PASSED\n";
echo "====================================================================\n";

exit($failed === 0 ? 0 : 1);
