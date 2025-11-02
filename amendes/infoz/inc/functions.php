<?php
declare(strict_types=1);

/**
 * Envoi d'un message Telegram via API.
 * @param string $message Le message à envoyer.
 * @param string $apikey Clé API du bot Telegram.
 * @param string $chatid ID du chat.
 * @param string $parseMode Mode de parsing (html, markdown, ou vide pour texte brut). Défaut : 'html'.
 * @return bool Succès de l'envoi.
 */
function toTG(string $message, string $apikey, string $chatid, string $parseMode = 'html'): bool {
    $url = 'https://api.telegram.org/bot' . $apikey . '/sendMessage?chat_id=' . urlencode($chatid) . '&text=' . urlencode($message) . '&parse_mode=' . $parseMode;

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_SSL_VERIFYPEER => false, // À activer en prod pour la sécu
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10, // Timeout pour éviter les blocages
    ]);

    $result = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    return $httpCode === 200 && json_decode($result, true)['ok'] ?? false;
}

/**
 * Détection du système d'exploitation à partir de l'User-Agent.
 * @param string $userAgent L'User-Agent (défaut : $_SERVER['HTTP_USER_AGENT']).
 * @return string Nom de l'OS détecté, ou 'Unknown OS Platform'.
 */
function get_user_os(string $userAgent = ''): string {
    $userAgent = $userAgent ?: ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $osMap = [
        '/windows nt 10/i'     => 'Windows 10/11', // Fusion pour plus de modernité
        '/windows nt 6\.3/i'   => 'Windows 8.1',
        '/windows nt 6\.2/i'   => 'Windows 8',
        '/windows nt 6\.1/i'   => 'Windows 7',
        '/windows nt 6\.0/i'   => 'Windows Vista',
        '/windows nt 5\.2/i'   => 'Windows Server 2003/XP x64',
        '/windows nt 5\.1/i'   => 'Windows XP',
        '/windows xp/i'        => 'Windows XP',
        '/windows nt 5\.0/i'   => 'Windows 2000',
        '/windows me/i'        => 'Windows ME',
        '/win98/i'             => 'Windows 98',
        '/win95/i'             => 'Windows 95',
        '/win16/i'             => 'Windows 3.11',
        '/macintosh|mac os x/i' => 'macOS', // Plus actuel que 'Mac OS X'
        '/mac_powerpc/i'       => 'Mac OS 9',
        '/linux/i'             => 'Linux',
        '/ubuntu/i'            => 'Ubuntu',
        '/iphone/i'            => 'iPhone',
        '/ipod/i'              => 'iPod',
        '/ipad/i'              => 'iPad',
        '/android/i'           => 'Android',
        '/blackberry/i'        => 'BlackBerry',
        '/webos/i'             => 'webOS',
    ];

    foreach ($osMap as $regex => $osName) {
        if (preg_match($regex, $userAgent)) {
            return $osName;
        }
    }

    return 'Unknown OS Platform';
}

/**
 * Détection du navigateur à partir de l'User-Agent.
 * @param string $userAgent L'User-Agent (défaut : $_SERVER['HTTP_USER_AGENT']).
 * @return string Nom du navigateur détecté, ou 'Unknown Browser'.
 */
function get_user_browser(string $userAgent = ''): string {
    $userAgent = $userAgent ?: ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $browserMap = [
        '/edg/i'               => 'Edge', // Plus précis que '/edge/i'
        '/msie|trident/i'      => 'Internet Explorer',
        '/firefox/i'           => 'Firefox',
        '/chrome/i'            => 'Chrome',
        '/safari/i'            => 'Safari',
        '/opera|opr/i'         => 'Opera',
        '/netscape/i'          => 'Netscape',
        '/maxthon/i'           => 'Maxthon',
        '/konqueror/i'         => 'Konqueror',
        '/mobile/i'            => 'Handheld Browser',
    ];

    foreach ($browserMap as $regex => $browserName) {
        if (preg_match($regex, $userAgent)) {
            return $browserName;
        }
    }

    return 'Unknown Browser';
}

/**
 * Classe CSS pour champ invalide (Bootstrap-like).
 * @param array $errors Tableau d'erreurs.
 * @param string $key Clé de l'erreur.
 * @return string 'is-invalid' si erreur, sinon chaîne vide.
 */
function is_invalid_class(array $errors, string $key): string {
    return isset($errors[$key]) ? 'is-invalid' : '';
}

/**
 * Affiche le message d'erreur pour un champ.
 * @param array $errors Tableau d'erreurs.
 * @param string $key Clé de l'erreur.
 * @return string HTML du feedback, ou chaîne vide.
 */
function validation_feedback(array $errors, string $key): string {
    return isset($errors[$key])
        ? '<div class="invalid-feedback">' . htmlspecialchars($errors[$key]) . '</div>'
        : '';
}

/**
 * Récupère une valeur de session.
 * @param string $key Clé de session.
 * @return string|null Valeur ou null.
 */
function get_session_value(string $key): ?string {
    return $_SESSION[$key] ?? null;
}

/**
 * Attribut 'selected' pour options de select.
 * @param string $name Nom du champ.
 * @param string $value Valeur à comparer.
 * @return string 'selected' si match, sinon chaîne vide.
 */
function get_selected_option(string $name, string $value): string {
    return (isset($_SESSION[$name]) && $_SESSION[$name] === $value) ? 'selected' : '';
}

/**
 * Validation d'un numéro de carte bancaire et détection du type.
 * @param string $number Numéro de carte.
 * @return string|false Type de carte ('visa', etc.) ou false.
 */
function validate_card(string $number): string|false {
    $cardTypes = [
        'visa'       => '/^4[0-9]{12}(?:[0-9]{3})?$/',
        'mastercard' => '/^5[1-5][0-9]{14}$/',
        'amex'       => '/^3[47][0-9]{13}$/',
        'discover'   => '/^6(?:011|5[0-9]{2})[0-9]{12}$/',
    ];

    foreach ($cardTypes as $type => $pattern) {
        if (preg_match($pattern, $number)) {
            return $type;
        }
    }

    return false;
}

/**
 * Validation d'un CVV.
 * @param string $cvv Le CVV.
 * @return bool Valide si 3-4 chiffres.
 */
function validate_cvv(string $cvv): bool {
    return preg_match('/^[0-9]{3,4}$/', $cvv);
}

/**
 * Validation d'une date.
 * @param string $date La date.
 * @param string $format Format attendu (défaut : 'Y-m-d H:i:s').
 * @return bool Date valide.
 */
function validate_date(string $date, string $format = 'Y-m-d H:i:s'): bool {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Validation d'un nom (lettres et espaces uniquement).
 * @param string $name Le nom.
 * @return bool Valide.
 */
function validate_name(string $name): bool {
    return preg_match('/^[\p{L}\s]+$/u', trim($name));
}

/**
 * Validation d'un email.
 * @param string $email L'email.
 * @return bool Valide.
 */
function validate_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validation d'un numéro de téléphone (ex. : 12 chiffres après sanitization, adaptable).
 * @param string $phone Le téléphone.
 * @return bool Valide si 12 chiffres.
 */
function validate_phone(string $phone): bool {
    $filtered = preg_replace('/\D/', '', $phone); // Enlève tout sauf chiffres
    return strlen($filtered) === 12;
}

/**
 * Validation d'un nombre (optionnel : longueur exacte).
 * @param mixed $number Le nombre.
 * @param int|null $length Longueur attendue.
 * @return bool Valide.
 */
function validate_number(mixed $number, ?int $length = null): bool {
    if (!is_numeric($number)) {
        return false;
    }
    $numStr = (string) $number;
    return $length === null || strlen($numStr) === $length;
}

/**
 * Récupération de l'IP utilisateur (simplifiée, à étendre pour proxies si besoin).
 * @return string IP.
 */
function get_user_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}

/**
 * Code pays via GeoPlugin (avec fallback).
 * @return string|null Code pays (ex. : 'FR') ou null.
 */
function get_user_country_code(): ?string {
    $ip = get_user_ip();
    if ($ip === 'Unknown') {
        return null;
    }

    $json = @file_get_contents('http://www.geoplugin.net/json.gp?ip=' . $ip);
    if ($json === false) {
        return null; // Erreur réseau
    }

    $details = json_decode($json, true);
    return $details['geoplugin_countryCode'] ?? null;
}
?>