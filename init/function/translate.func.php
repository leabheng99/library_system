<?php
declare(strict_types=1);

/**
 * Translates text dynamically using the free Google Translate API endpoint.
 *
 * @param string $text The text to translate
 * @param string $sourceLang Source language code (e.g., 'km' for Khmer)
 * @param string $targetLang Target language code (e.g., 'en' for English)
 * @return string The translated text
 */
function translate_api(string $text, string $sourceLang = 'km', string $targetLang = 'en'): string {
    if (trim($text) === '') {
        return $text;
    }

    // Using Google's free extension API endpoint (client=gtx)
    $url = "https://translate.googleapis.com/translate_a/single?client=gtx&sl=" . urlencode($sourceLang) . "&tl=" . urlencode($targetLang) . "&dt=t&q=" . urlencode($text);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response === false) {
        return $text; // Return original text if the API request fails
    }

    $result = json_decode($response, true);
    $translatedText = '';

    if (isset($result[0]) && is_array($result[0])) {
        foreach ($result[0] as $segment) {
            $translatedText .= (string)($segment[0] ?? '');
        }
        return $translatedText;
    }

    return $text;
}

function translation_cache_path(string $lang): string {
    return __DIR__ . '/translations_' . $lang . '.json';
}

function &translation_dictionary(string $lang): array {
    static $cache = [];
    if (!array_key_exists($lang, $cache)) {
        $cacheFile = translation_cache_path($lang);
        if (file_exists($cacheFile)) {
            $decoded = json_decode((string)file_get_contents($cacheFile), true);
            $cache[$lang] = is_array($decoded) ? $decoded : [];
        } else {
            $cache[$lang] = [];
        }
    }
    return $cache[$lang];
}

function persist_translation_dictionary(string $lang, array $dictionary): void {
    $cacheFile = translation_cache_path($lang);
    $fp = @fopen($cacheFile, 'c+');
    if (!$fp) return;

    if (flock($fp, LOCK_EX)) {
        clearstatcache(true, $cacheFile);
        $size = filesize($cacheFile);
        $fileDictionary = [];
        if ($size > 0) {
            rewind($fp);
            $decoded = json_decode((string)fread($fp, $size), true);
            if (is_array($decoded)) $fileDictionary = $decoded;
        }
        $merged = array_merge($fileDictionary, $dictionary);
        $json = json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json !== false) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, $json);
        }
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function has_khmer_text(string $text): bool {
    return preg_match('/[\x{1780}-\x{17FF}]/u', $text) === 1;
}

function translate_cached_text(string $text, string $sourceLang = 'km', ?string $targetLang = null): string {
    $target = $targetLang ?? ($_SESSION['app_lang'] ?? 'km');
    if ($target === 'km' || trim($text) === '') {
        return $text;
    }
    if ($sourceLang === 'km' && !has_khmer_text($text)) {
        return $text;
    }

    $dictionary =& translation_dictionary($target);
    $hash = md5($text);
    if (isset($dictionary[$hash]) && is_string($dictionary[$hash])) {
        return $dictionary[$hash];
    }

    $translated = translate_api($text, $sourceLang, $target);
    if (trim($translated) === '') {
        $translated = $text;
    }

    $dictionary[$hash] = $translated;
    persist_translation_dictionary($target, $dictionary);

    return $translated;
}

function translate_full_page_html(string $html): string {
    $currentLang = $_SESSION['app_lang'] ?? 'km';
    if ($currentLang === 'km' || trim($html) === '') {
        return $html;
    }
    if (!has_khmer_text($html)) {
        return $html;
    }

    if (!class_exists('DOMDocument') || !class_exists('DOMXPath')) {
        return $html;
    }

    $previousUseInternalErrors = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    if (!$loaded) {
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);
        return $html;
    }

    $xpath = new DOMXPath($dom);
    $skipParents = ['script', 'style', 'noscript', 'code', 'pre'];

    $textNodes = $xpath->query('//text()[normalize-space(.) != ""]');
    if ($textNodes instanceof DOMNodeList) {
        foreach ($textNodes as $textNode) {
            if (!($textNode instanceof DOMNode)) {
                continue;
            }

            $parentName = strtolower($textNode->parentNode->nodeName ?? '');
            if (in_array($parentName, $skipParents, true)) {
                continue;
            }

            $original = (string)$textNode->nodeValue;
            if (!has_khmer_text($original)) {
                continue;
            }

            $textNode->nodeValue = translate_cached_text($original, 'auto', $currentLang);
        }
    }

    $attributeQueries = [
        'placeholder' => '//*[@placeholder]',
        'title' => '//*[@title]',
        'aria-label' => '//*[@aria-label]',
        'alt' => '//*[@alt]',
        'data-original-title' => '//*[@data-original-title]'
    ];

    foreach ($attributeQueries as $attribute => $query) {
        $nodes = $xpath->query($query);
        if (!($nodes instanceof DOMNodeList)) {
            continue;
        }

        foreach ($nodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }

            $original = (string)$node->getAttribute($attribute);
            if ($original === '' || !has_khmer_text($original)) {
                continue;
            }

            $node->setAttribute($attribute, translate_cached_text($original, 'auto', $currentLang));
        }
    }

    $valueNodes = $xpath->query('//input[@value and (@type="submit" or @type="button" or @type="reset")] | //button[@value]');
    if ($valueNodes instanceof DOMNodeList) {
        foreach ($valueNodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }

            $original = (string)$node->getAttribute('value');
            if ($original === '' || !has_khmer_text($original)) {
                continue;
            }

            $node->setAttribute('value', translate_cached_text($original, 'auto', $currentLang));
        }
    }

    $translatedHtml = $dom->saveHTML();
    $translatedHtml = preg_replace('/^<\?xml.*?\?>\s*/', '', $translatedHtml) ?? $translatedHtml;

    libxml_clear_errors();
    libxml_use_internal_errors($previousUseInternalErrors);

    return $translatedHtml;
}

// Ensure session is started for translation cache
if (function_exists('start_app_session')) {
    start_app_session();
}

// Handle Language Switcher Click globally before pages load
if (isset($_GET['lang']) && in_array($_GET['lang'], ['km', 'en'], true)) {
    $_SESSION['app_lang'] = $_GET['lang'];
    session_write_close();

    $params = $_GET;
    unset($params['lang']);
    $qs = http_build_query($params);
    $base = strtok($_SERVER['REQUEST_URI'], '?');
    $redirectUrl = $qs ? $base . '?' . $qs : $base;

    header("Location: " . $redirectUrl);
    exit;
}

if (!function_exists('t')) {
    function t(string $text): string {
        return translate_cached_text($text, 'km');
    }
}
