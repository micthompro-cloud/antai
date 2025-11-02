<?php
/**
 * Script de test pour l'envoi Telegram – version complète et debuggée.
 * Colle ça dans un fichier test_telegram.php, upload-le sur ton serveur,
 * et lance-le via browser (ex. : ton-site.com/test_telegram.php).
 * Ça va tester l'envoi d'un message simple et afficher le résultat direct.
 * Si ça marche, tu verras "bool(true)" ; sinon, des erreurs détaillées.
 *
 * Prérequis :
 * - config.php dans le même dossier avec $tlg_bot_token et $rez_chat définis.
 * - Extension cURL activée sur ton serveur.
 */

include 'config.php'; // Charge $tlg_bot_token, $rez_chat, etc.

// Debug mode activé pour voir tout
$DEBUG_TELEGRAM = true; // Repasse à false en prod pour pas polluer

// La fonction sendTelegramMessage (collée ici comme demandé)
function sendTelegramMessage($chat_id, $text) {
    global $tlg_bot_token, $DEBUG_TELEGRAM;

    // Safe access to globals with fallbacks
    $token = $tlg_bot_token ?? '';
    if (empty($token)) {
        $error = 'Telegram bot token not configured or undefined.';
        error_log($error);
        if ($DEBUG_TELEGRAM) var_dump($error);
        return false;
    }

    if (empty($chat_id)) {
        $error = 'Chat ID is empty or undefined.';
        error_log($error);
        if ($DEBUG_TELEGRAM) var_dump($error);
        return false;
    }

    $url = "https://api.telegram.org/bot{$token}/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];

    if (!function_exists('curl_init')) {
        $error = 'cURL extension not loaded.';
        error_log($error);
        if ($DEBUG_TELEGRAM) var_dump($error);
        return false;
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true, // Enable for security
        CURLOPT_USERAGENT => 'PHP-Telegram-Bot/1.0'
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        $error = "cURL error: $curl_error";
        error_log($error);
        if ($DEBUG_TELEGRAM) var_dump($error);
        return false;
    }

    $response_data = json_decode($response, true);
    if ($http_code !== 200 || !($response_data['ok'] ?? false)) {
        $error = "Telegram API failed: HTTP $http_code, Response: " . json_encode($response_data);
        error_log($error);
        if ($DEBUG_TELEGRAM) var_dump($error);
        return false;
    }

    $success = "Telegram sent successfully to chat $chat_id";
    error_log($success);
    if ($DEBUG_TELEGRAM) var_dump($success);
    return true;
}

// Test message
$test_message = "Test from PHP ! 🚀 (Envoyé le " . date('d/m/Y H:i:s') . ")";

// Lancement du test
echo "<h2>Test Telegram en cours...</h2>";
var_dump(sendTelegramMessage($rez_chat ?? null, $test_message)); // True/false + logs détaillés

// Bonus : Check rapide de la config
echo "<hr><h3>Debug Config :</h3>";
echo "Token défini ? " . (empty($tlg_bot_token ?? '') ? 'NON (ajoute-le dans config.php)' : 'OUI') . "<br>";
echo "Chat ID : " . ($rez_chat ?? 'UNDEFINED – fixe ça !') . "<br>";

echo "<p>Vérifie aussi tes logs serveur (ex. error_log ou debug.log) pour plus d'infos.</p>";
?>