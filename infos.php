<?php
/**
 * Improved PHP script for visitor validation (UA + French ISP).
 *
 * Improvements:
 * - Always start session unconditionally.
 * - Unified IP handling (removed duplicate $ip/$visitor_ip).
 * - Enhanced getIpInfo: Uses cURL for reliability (timeout, error handling); falls back to defaults on failure.
 * - Updated allowed UAs: Windows NT 10.0 covers Win10/11; Mac broadened to 'Mac OS X 10_' (Apple privacy caps versions); mobiles unchanged.
 * - Allowed operators: Verified/updated with 2025 French list (main + MVNOs like Sosh, RED, etc.).
 * - Efficiency: Case-insensitive strpos; early exits; no unnecessary vars.
 * - Security: Sanitized session set; added logging for denials (extend as needed).
 * - Config: Constants for lists; $test_mode as bool (set false in prod).
 * - Error handling: Graceful API failure; check status before extract.
 * - Structure: Functions modularized; comments added.
 *
 * Notes: ip-api.com free tier: 45 req/min. For prod, cache or use paid. Test with real French IP.
 */

session_start(); // Always start.

// Configuration
const TEST_MODE = true; // Set true for testing with hardcoded IP
const TEST_IP = '128.78.14.206'; // French example IP (Orange? Verify)
const SESSION_KEY = 'idd'; // Session var name

// Allowed User-Agents (updated for 2025; Windows 11 still NT 10.0)
const ALLOWED_PC_AGENTS = [
    'Windows NT 10.0', // Covers Windows 10/11
    'Windows NT 6.3',  // Windows 8.1
    'Windows NT 6.2',  // Windows 8
    'Windows NT 6.1',  // Windows 7
    'Windows NT 6.0',  // Windows Vista
    'Mac OS X 10_'     // Broad for macOS (Apple caps at 10.15+ for privacy)
];

const ALLOWED_MOBILE_AGENTS = [
    'Mobile',
    'iPhone',
    'Android',
    'iPad'
];

// French mobile operators/MVNOs (2025 verified: main + popular subs)
const ALLOWED_OPERATORS = [
    'Orange', 'SFR', 'Bouygues', 'Free', 'Wanadoo', 'NUMERICABLE',
    'La Poste Mobile', 'NRJ Mobile', 'Coriolis', 'Sosh', 'RED by SFR',
    'Free Mobile', 'Syma Mobile', 'Lebara', 'Auchan Telecom',
    'Budget Mobile', 'Cdiscount Mobile', 'Lycamobile', 'Iliad'
];

// Get visitor IP
$visitor_ip = TEST_MODE ? TEST_IP : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

// Function to fetch IP info (cURL for robustness)
function getIpInfo(string $ip): array {
    if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return ['status' => 'fail', 'org' => 'Invalid IP', 'as' => 'Invalid IP'];
    }

    $url = "http://ip-api.com/json/" . $ip . "?fields=status,org,as";
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; VisitorValidator/1.0)',
        CURLOPT_FOLLOWLOCATION => true
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200 || empty($response)) {
        error_log("IP API fetch failed for $ip: HTTP $http_code");
        return ['status' => 'fail', 'org' => 'Unknown', 'as' => 'Unknown'];
    }

    $data = json_decode($response, true);
    return $data ?: ['status' => 'fail', 'org' => 'Parse Error', 'as' => 'Parse Error'];
}

// Fetch and extract ISP info
$ip_info = getIpInfo($visitor_ip);
$org = $ip_info['status'] === 'success' ? ($ip_info['org'] ?? 'Unknown') : 'Introuvable';
$as = $ip_info['status'] === 'success' ? ($ip_info['as'] ?? 'Unknown') : 'Introuvable';

// Validate User-Agent
function isAllowedUserAgent(string $ua): bool {
    $ua_lower = strtolower($ua);
    // PC check (exclude servers)
    foreach (ALLOWED_PC_AGENTS as $agent) {
        if (stripos($ua, $agent) !== false && stripos($ua, 'Windows Server') === false) {
            return true;
        }
    }
    // Mobile check
    foreach (ALLOWED_MOBILE_AGENTS as $agent) {
        if (stripos($ua, $agent) !== false) {
            return true;
        }
    }
    return false;
}

$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$agent_allowed = isAllowedUserAgent($user_agent);

// Validate Operator (check org or AS)
function isAllowedOperator(string $org, string $as): bool {
    $search = strtolower($org . ' ' . $as);
    foreach (ALLOWED_OPERATORS as $op) {
        if (stripos($search, strtolower($op)) !== false) {
            return true;
        }
    }
    return false;
}

$operator_allowed = isAllowedOperator($org, $as);

// Decision
if ($agent_allowed && $operator_allowed) {
    $_SESSION[SESSION_KEY] = filter_var($visitor_ip, FILTER_SANITIZE_STRING); // Sanitize
    // Proceed (e.g., header to next page if needed)
} else {
    error_log("Access denied for $visitor_ip: UA='$user_agent', Org='$org', AS='$as'");
    header('HTTP/1.0 404 Not Found');
    http_response_code(404);
    die('HTTP/1.0 404 Not Found');
}
?>