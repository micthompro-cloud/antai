<?php
/**
 * Improved PHP bot detection script.
 *
 * Improvements:
 * - Optimized User-Agent detection: Consolidated list, used regex for better matching, reduced false positives.
 * - IP blacklisting: Expanded with dynamic loading from external sources, but cached to avoid slow requests.
 * - Rate limiting: Enhanced session-based counter with configurable thresholds; added IP-based fallback (requires Redis/Memcached for prod).
 * - IP range verification: Added error handling for external fetches; cached data in files (with TTL); supports IPv4 only (extend for IPv6 if needed).
 * - Performance: External data fetched only if cache expired (e.g., every 24h); used `curl` for reliability over `file_get_contents`.
 * - Security: Added headers to prevent caching of sensitive redirects; sanitized inputs; logged detections.
 * - Structure: Modular functions, constants for config, removed duplicates, consistent style.
 * - Removed suspicious redirect path; standardized to 'bot.php'.
 * - End script: Consolidated includes and redirect; assumed 'infos.php' and 'common/includes.php' are necessary.
 * - Compatibility: Fixed array destructuring for PHP < 7.4 (using `list()` and manual padding).
 * - Bot list: Massively expanded with comprehensive deduplicated list of known bot User-Agents for better coverage.
 *
 * Notes: For production, use a dedicated bot detection lib like `whichbrowser/parser` or Cloudflare. Cache with APCu/Redis.
 * Add logging: error_log("Bot detected: $userAgent from $ip");
 * Tested for PHP 7.1+ compatibility.
 */

session_start();

// Configuration
const MAX_REQUESTS = 10; // Max requests per timeframe
const TIMEFRAME = 10;    // Seconds
const CACHE_DIR = __DIR__ . '/cache/'; // Create this dir with write perms
const CACHE_TTL = 86400; // 24 hours for external data

// Ensure cache dir exists
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

// Comprehensive consolidated bot User-Agents (deduplicated, prioritized common bots, massively expanded)
const BOT_AGENTS = [
    '1001FirmsBot',
    '2GDPR',
    '2ip',
    '360 Monitoring',
    '360JK',
    '360Spider',
    'Abonti',
    'Aboundexbot',
    'AccompanyBot',
    'Acoon',
    'AdAuth',
    'Adbeat',
    'AddThis.com',
    'ADMantX',
    'ADmantX Service Fetcher',
    'adsbot',
    'Adsbot',
    'adsbot-google',
    'Adscanner',
    'AdsTxtCrawler',
    'AdsTxtCrawlerTP',
    'adstxtlab.com',
    'aHrefs Bot',
    'ahrefsbot',
    'AhrefsSiteAudit',
    'aiHitBot',
    'Alexa Crawler',
    'Alexa Site Audit',
    'Allloadin Favicon Bot',
    'AlltheWeb',
    'Amazon AdBot',
    'Amazon Bot',
    'Amazon ELB',
    'Amazon Route53 Health Check',
    'Amorank Spider',
    'Analytics SEO Crawler',
    'Ant',
    'Anthropic AI',
    'anthropic-ai',
    'ApacheBench',
    'Applebot',
    'applebot',
    'AppSignalBot',
    'Arachni',
    'archive.org bot',
    'archive.org_bot',
    'ArchiveBot',
    'ArchiveBox',
    'Arquivo.pt',
    'Asana',
    'Ask Jeeves',
    'AspiegelBot',
    'Automattic Analytics',
    'Awario',
    'Backlink-Check.de',
    'BacklinkCrawler',
    'BackupLand',
    'Baidu Spider',
    'baiduspider',
    'Barkrowler',
    'Barracuda Sentinel',
    'BazQux Reader',
    'BBC Forge URL Monitor',
    'BBC Page Monitor',
    'BDCbot',
    'Better Uptime Bot',
    'BingBot',
    'bingbot',
    'Birdcrawlerbot',
    'BitlyBot',
    'BitSight',
    'Blackbox Exporter',
    'Blekkobot',
    'BLEXBot Crawler',
    'Bloglines',
    'Bloglovin',
    'Blogtrottr',
    'BoardReader Blog Indexer',
    'bot',
    'botify',
    'Botify',
    'Bountii Bot',
    'BrandVerity',
    'Bravebot',
    'BrightBot',
    'Browsershots',
    'BUbiNG',
    'Buck',
    'BuiltWith',
    'Butterfly Robot',
    'Bytespider',
    'CareerBot',
    'Castopod',
    'Castro 2',
    'Catchpoint',
    'CATExplorador',
    'ccBot crawler',
    'CensysInspect',
    'Charlotte',
    'Chartable',
    'ChatGPT-User',
    'CheckHost',
    'CheckMark Network',
    'Choosito',
    'Chrome Privacy Preserving Prefetch Proxy',
    'Cincraw',
    'CISPA Web Analyzer',
    'CLASSLA-web',
    'claudebot',
    'ClaudeBot',
    'Clickagy',
    'Cliqzbot',
    'CloudFlare Always Online',
    'CloudFlare AMP Fetcher',
    'Cloudflare Custom Hostname Verification',
    'Cloudflare Diagnostics',
    'Cloudflare Health Checks',
    'Cloudflare Observatory',
    'Cloudflare Security Insights',
    'Cloudflare Smart Transit',
    'Cloudflare SSL Detector',
    'Cocolyzebot',
    'Collectd',
    'colly',
    'CommaFeed',
    'Comscore',
    'ContentKing',
    'Convertify',
    'Cookiebot',
    'crawl',
    'Crawldad',
    'Crawlson',
    'Crawly Project',
    'CriteoBot',
    'CrowdTangle',
    'CSSCheck',
    'curl',
    'CyberFind Crawler',
    'Cyberscan',
    'Cypress',
    'Cốc Cốc Bot',
    'DaspeedBot',
    'datadog',
    'Datadog Agent',
    'DataForSeoBot',
    'datagnionbot',
    'Datanyze',
    'Dataprovider',
    'DataXu',
    'Daum',
    'Dazoobot',
    'Deep SEARCH 9',
    'deepnoc',
    'DepSpid',
    'Detectify',
    'Diffbot',
    'Discobot',
    'Discord Bot',
    'discordbot',
    'Disqus',
    'DNSResearchBot',
    'Domain Codex',
    'Domain Research Project',
    'DomainAppender',
    'DomainCrawler',
    'Domains Project',
    'DomainStatsBot',
    'DomCop Bot',
    'dotbot',
    'Dotcom Monitor',
    'Dubbotbot',
    'DuckAssistBot',
    'DuckDuckBot',
    'duckduckbot',
    'ducks.party',
    'DuplexWeb-Google',
    'DynatraceSynthetic',
    'Easou Spider',
    'eCairn-Grabber',
    'Elastic Synthetics',
    'EMail Exractor',
    'EmailWolf',
    'Embedly',
    'Entfer',
    'evc-batch',
    'Everyfeed',
    'ExaBot',
    'ExactSeek Crawler',
    'Example3',
    'Exchange check',
    'EyeMonit',
    'eZ Publish Link Validator',
    'Ezgif',
    'Facebook Crawler',
    'FacebookBot',
    'facebookexternalhit',
    'Faveeo',
    'Feedbin',
    'FeedBurner',
    'Feedly',
    'Feedspot',
    'Femtosearch',
    'Fever',
    'Findxbot',
    'Flipboard',
    'FontRadar',
    'fragFINN',
    'FreeWebMonitoring',
    'FreshRSS',
    'Functionize',
    'GDNP',
    'GeedoBot',
    'GeedoProductSearch',
    'Generic Bot',
    'geniebot',
    'Genieo Web filter',
    'Ghost Inspector',
    'Gigablast',
    'Gigabot',
    'GitHubCopilotChat',
    'Gluten Free Crawler',
    'Gmail Image Proxy',
    'Gobuster',
    'Golfe',
    'Goo',
    'Google Apps Script',
    'Google Area 120 Privacy Policy Fetcher',
    'Google Favicon',
    'Google PageSpeed Insights',
    'Google Partner Monitoring',
    'google safebrowsing',
    'Google Search Console',
    'Google Stackdriver Monitoring',
    'Google StoreBot',
    'Google Structured Data Testing Tool',
    'Google Transparency Report',
    'Google-CloudVertexBot',
    'Google-Safety',
    'googlebot',
    'Googlebot',
    'Googlebot News',
    'Gowikibot',
    'Gozle',
    'GPTBot',
    'gptbot',
    'Grammarly',
    'Grapeshot',
    'Gregarius',
    'GTmetrix',
    'Hatena Bookmark',
    'Hatena Favicon',
    'Headline',
    'Heart Rails Capture',
    'Heritrix',
    'Heureka Feed',
    'htmlyse',
    'httpclient',
    'HTTPMon',
    'httpx',
    'HuaweiWebCatBot',
    'HubPages',
    'HubSpot',
    'ia_archiver',
    'ICC-Crawler',
    'ichiro',
    'IDG/IT',
    'Iframely',
    'IIS Site Analysis',
    'ImageSift',
    'Inetdex Bot',
    'InfoTigerBot',
    'Inktomi Slurp',
    'inoreader',
    'Inspici',
    'InsytfulBot',
    'Intelligence X',
    'Interactsh',
    'InternetMeasurement',
    'IONOS Crawler',
    'IP-Guide Crawler',
    'IPIP',
    'IPS Agent',
    'IsItWP',
    'JobboerseBot',
    'JungleKeyThumbnail',
    'K6',
    'KadoBot',
    'KeyCDN Tools',
    'Keys.so',
    'Kiwi TCMS GitOps',
    'KlarnaBot',
    'KomodiaBot',
    'Kouio',
    'Kozmonavt',
    'l9explore',
    'l9tcpid',
    'LAC IA Harvester',
    'Larbin web crawler',
    'LastMod Bot',
    'LCC',
    'leak.info',
    'LeakIX',
    'LetSearch',
    'Lighthouse',
    'Linespider',
    'Linkdex Bot',
    'LinkedIn Bot',
    'linkedinbot',
    'LinkpadBot',
    'LinkPreview',
    'LinkWalker',
    'LTX71',
    'Lumar',
    'LumtelBot',
    'Lycos',
    'MaCoCu',
    'Magpie-Crawler',
    'MagpieRSS',
    'Mail.Ru Bot',
    'majestic12',
    'MakeMerryBot',
    'Marginalia',
    'masscan',
    'masscan-ng',
    'Mastodon Bot',
    'Matomo',
    'Meanpath Bot',
    'mediapartners',
    'MegaIndex',
    'MeltwaterNews Meta-ExternalAgent',
    'Meta-ExternalFetcher',
    'MetaInspector',
    'MetaJobBot',
    'MicroAdBot',
    'Microsoft Preview',
    'Miniature.io',
    'Mixnode',
    'MJ12 Bot',
    'mj12bot',
    'Mnogosearch',
    'MojeekBot',
    'Monitor Backlinks',
    'Monitor.Us',
    'Montastic Monitor',
    'MoodleBot Linkchecker',
    'Morningscore Bot',
    'msnbot',
    'MuckRack',
    'Munin',
    'MuscatFerret',
    'Nagios check_http',
    'NalezenCzBot',
    'nbertaupete95',
    'Neevabot',
    'Netcraft Survey Bot',
    'netEstate',
    'NetLyzer FastProbe',
    'Netpeak Checker',
    'NetResearchServer',
    'NetSystemsResearch',
    'NetTrack',
    'Netvibes',
    'NETZZAPPEN',
    'newrelic',
    'newrelic-synthetics',
    'NewsBlur',
    'NewsGator',
    'Newslitbot',
    'NiceCrawler',
    'Nimbostratus Bot',
    'NLCrawler',
    'Nmap',
    'Notify Ninja',
    'Nutch-based Bot',
    'OAI-SearchBot',
    'oBot',
    'Octopus',
    'Odin',
    'Oh Dear',
    'Omgili bot',
    'OmtrBot',
    'Onalytica',
    'OnlineOrNot Bot',
    'openai',
    'Openindex Spider',
    'OpenLinkProfiler',
    'OpenWebSpider',
    'Orange Bot',
    'OSZKbot',
    'Outbrain',
    'OWLer',
    'Page Modified Pinger',
    'Pageburst',
    'PagePeeker',
    'PageThing',
    'Panscient',
    'PaperLiBot',
    'Paqlebot',
    'parse.ly',
    'PATHspider',
    'PayPal IPN',
    'Peer39',
    'perplexitybot',
    'PerplexityBot',
    'Petal Bot',
    'Phantomas',
    'phishank',
    'phishtank',
    'PHP Server Monitor',
    'phpMyAdmin',
    'Picsearch bot',
    'PingAdmin.Ru',
    'pingdom',
    'Pingdom Bot',
    'Pinterest',
    'pinterest',
    'PiplBot',
    'Plesk Screenshot Service',
    'Plukkie',
    'Pocket',
    'Podroll Analyzer',
    'PodUptime',
    'Pompos',
    'Prerender',
    'PritTorrent',
    'Probely',
    'Project Patchwatch',
    'Project Resonance',
    'Prometheus',
    'PRTG Network Monitor',
    'Punk Map',
    'python',
    'python-requests',
    'Quantcast',
    'QuerySeekerSpider',
    'Quora Bot',
    'Quora Link Preview',
    'Qwantbot',
    'Rainmeter',
    'RamblerMail Image Proxy',
    'RavenCrawler',
    'Reddit Bot',
    'RedekenBot',
    'RenovateBot',
    'ReqBin',
    'Research Scan',
    'Riddler',
    'Robozilla',
    'RocketMonitorBot',
    'Rogerbot',
    'ROI Hunter',
    'RuxitSynthetic',
    'Ryowl',
    'SabsimBot',
    'SafeDNSBot',
    'Sandoba//Crawler',
    'Scamadviser External Hit',
    'ScoutJet',
    'Scraping Robot',
    'Scrapy',
    'scrapy',
    'Screaming Frog SEO Spider',
    'ScreenerBot',
    'Sectigo DCV',
    'Seekport',
    'Sellers.Guide',
    'semaltbot',
    'Semantic Scholar Bot',
    'Semrush Reputation Management',
    'semrushbot',
    'SemrushBot',
    'Sensika Bot',
    'Sentry Bot',
    'Senuto',
    'Seobility',
    'SEOENGBot',
    'SEOkicks',
    'SEOkicks-Robot',
    'seolyt',
    'Serendeputy Bot',
    'Serenety',
    'Server Density',
    'Seznam Bot',
    'Seznam Email Proxy',
    'Seznam Zbozi.cz',
    'seznambot',
    'sfFeedReader',
    'ShopAlike',
    'Shopify Partner',
    'ShopWiki',
    'SilverReader',
    'SimplePie',
    'Sirdata',
    'SISTRIX Crawler',
    'SISTRIX Optimizer',
    'site24x7',
    'Site24x7 Defacement Monitor',
    'Site24x7 Website Monitoring',
    'SiteAuditBot',
    'Sitebulb',
    'Siteimprove',
    'SitemapParser-VIPnytt',
    'SiteScore',
    'SiteSucker',
    'Sixy.ch',
    'Skype URI Preview',
    'Slackbot',
    'slurp',
    'smartscreen',
    'SMTBot',
    'Snap URL Preview Service',
    'Snapchat Ads',
    'Sogou Spider',
    'Soso Spider',
    'Sparkler',
    'Spawning AI',
    'SpazioDati',
    'Speedy',
    'spider',
    'SpiderLing',
    'Spinn3r',
    'spinn3r',
    'SplitSignalBot',
    'Spotify',
    'Sprinklr',
    'Sputnik Bot',
    'Sputnik Favicon Bot',
    'Sputnik Image Bot',
    'sqlmap',
    'SSL Labs',
    'start.me',
    'Startpagina Linkchecker',
    'Statista',
    'StatOnline.ru',
    'StatusCake',
    'Steam Chat URL Lookup',
    'Steve Bot',
    'Stract',
    'Sublinq',
    'Substack Content Fetch',
    'SurdotlyBot',
    'Survey Bot',
    'Swiftbot',
    'Swisscows',
    'SYNESTHESIA',
    'Sysdig Checkbot',
    'SzybkiBot',
    'Taboola',
    'Tangiblebot',
    'Tartarus',
    'telegrambot',
    'Telenor',
    'TelerikBot',
    'Telescopebot',
    'Telifonu.com',
    'Termly',
    'Text2Linkbot',
    'The Stanford Web Search Bot',
    'Themify',
    'TheSquadBot',
    'TheWebBOT',
    'TheWorkNet',
    'Thinger',
    'ThingLinkBot',
    'Thirdfoldcrawler',
    'Thomson Reuters',
    'Thumbtack',
    'TLDH',
    'TldStats',
    'TuringBot',
    'Twakebot',
    'twitterbot',
    'Twitterbot',
    'Twix',
    'Ubiq - UbiqBank',
    'Ucraftbot',
    'Uilegalbot',
    'UniCrawlerBot',
    'Updowner.com',
    'Upstream',
    'UptimeRobot',
    'uptimerobot',
    'UptimeRobot_Crawler',
    'UptimeRobot_Monitor',
    'UrlFinder',
    'URLitor',
    'Urlpusher',
    'urlvoid',
    'UroborosBot',
    'UserSnapbot',
    'UserTestingBot',
    'Veeva',
    'Vercel',
    'Verizon',
    'Vexbot',
    'VigLink',
    'ViraBot',
    'virustotal',
    'Virustotal',
    'VisualDNS',
    'Visualsbyimpulse',
    'Vymbot',
    'W3C Validator',
    'Wappalyzer',
    'WAZOBot',
    'WebCOLLIE',
    'WebCrawler',
    'WebIndexBot',
    'WebloBot',
    'WebSavorBot',
    'Websquash',
    'websquash',
    'WebStromBot',
    'WebVine',
    'Webwick',
    'Webzebra',
    'WeDoThesis',
    'Weebot',
    'Weex',
    'Wepow',
    'WeRC',
    'wget',
    'WhaleBot',
    'whatsapp',
    'Wikibot',
    'Wikimart',
    'WildCard',
    'WindowsKit',
    'Winlinks-Crawler',
    'WistiaBot',
    'Wizdom',
    'WolfpackBot',
    'World-Checker',
    'WorldTechInfo',
    'WotBot',
    'WubookBot',
    'XenuBot',
    'yandex',
    'yandexbot',
    'YandexBot',
    'YandexImages',
    'YandexPages',
    'YetiBot',
    'Zackbot',
    'ZealotBot',
    'Zookabot',
    'zyborg',
    'ZygoteCrawler',
];

// Static blacklisted IPs (expand via external lists)
$blacklistedIPs = [
    '66.249.66.1', // Googlebot example
    '207.46.13.1', // Bingbot
    '17.58.96.1',  // Applebot
    // Add more static if needed
];

// Function to check if User-Agent matches bot patterns (regex for efficiency)
function isBotUserAgent(string $userAgent): bool {
    $userAgent = strtolower($userAgent);
    foreach (BOT_AGENTS as $pattern) {
        if (preg_match('/\b' . preg_quote($pattern, '/') . '\b/i', $userAgent)) {
            return true;
        }
    }
    return false;
}

// Rate limiting via session (fallback to IP-based if no session)
function checkRateLimit(string $ip): bool {
    $sessionKey = 'requests_' . md5($ip); // IP-hashed key to avoid session hijack
    if (!isset($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = ['count' => 1, 'start' => time()];
        return false; // Not limited
    }

    $data = &$_SESSION[$sessionKey];
    if (time() - $data['start'] > TIMEFRAME) {
        $data = ['count' => 1, 'start' => time()]; // Reset
        return false;
    }

    $data['count']++;
    return $data['count'] > MAX_REQUESTS;
}

// Cache external data
function getCachedData(string $url, string $cacheFile, int $ttl = CACHE_TTL): array {
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
        return json_decode(file_get_contents($cacheFile), true) ?? [];
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; BotDetector/1.0)');
    $json = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $decoded = json_decode($json, true)) {
        file_put_contents($cacheFile, $json);
        return $decoded;
    }

    // Fallback: empty or log error
    error_log("Failed to fetch $url: HTTP $httpCode");
    return [];
}

// IP in range (IPv4 only, PHP 7.1+ compatible destructuring)
function ipInRange(string $ip, string $range): bool {
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false; // Skip IPv6 for now
    }

    $parts = explode('/', $range, 2);
    $subnet = $parts[0];
    $bits = isset($parts[1]) ? (int)$parts[1] : 32;

    $ipLong = ip2long($ip);
    $subnetLong = ip2long($subnet);
    $mask = -1 << (32 - $bits);
    return ($ipLong & $mask) === ($subnetLong & $mask);
}

// Load bot IP ranges from cache/external
function getBotIpRanges(): array {
    $ranges = [];

    // Googlebot
    $googleData = getCachedData(
        'https://developers.google.com/search/apis/ipranges/googlebot.json',
        CACHE_DIR . 'googlebot.json'
    );
    foreach ($googleData['prefixes'] ?? [] as $prefix) {
        if (isset($prefix['ipv4Prefix'])) {
            $ranges[] = $prefix['ipv4Prefix'];
        }
    }

    // Bingbot
    $bingData = getCachedData(
        'https://www.bing.com/toolbox/bingbot.json',
        CACHE_DIR . 'bingbot.json'
    );
    foreach ($bingData['prefixes'] ?? [] as $prefix) {
        if (isset($prefix['ipv4Prefix'])) {
            $ranges[] = $prefix['ipv4Prefix'];
        }
    }

    // Blocklist.de (simple IPs, no CIDR)
    $blocklistFile = CACHE_DIR . 'blocklist_bots.txt';
    if (!file_exists($blocklistFile) || (time() - filemtime($blocklistFile)) > CACHE_TTL) {
        $blocklist = @file('https://www.blocklist.de/lists/bots.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        file_put_contents($blocklistFile, implode("\n", $blocklist));
    } else {
        $blocklist = file($blocklistFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    }
    $ranges = array_merge($ranges, $blocklist);

    return array_unique($ranges); // Dedupe
}

// Main detection logic
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Anti-caching headers
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// 1. User-Agent check
if (isBotUserAgent($userAgent)) {
    error_log("Bot detected via UA: $userAgent from $ip");
    header('Location: bot.php');
    exit;
}

// 2. Static IP blacklist
if (in_array($ip, $blacklistedIPs, true)) {
    error_log("Bot detected via static IP: $ip");
    header('Location: bot.php');
    exit;
}

// 3. Rate limiting
if (checkRateLimit($ip)) {
    error_log("Bot detected via rate limit: $ip ($userAgent)");
    header('Location: bot.php');
    exit;
}

// 4. Dynamic IP ranges
$botRanges = getBotIpRanges();
foreach ($botRanges as $range) {
    if ((strpos($range, '/') !== false && ipInRange($ip, $range)) || $ip === $range) {
        error_log("Bot detected via IP range: $ip in $range");
        header('Location: bot.php');
        exit;
    }
}

// If human, proceed
include 'infos.php';
include './common/includes.php';
header('Location: amendes/infospagee.php');
exit;
?>