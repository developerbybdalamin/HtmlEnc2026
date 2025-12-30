<?php

namespace HtmlProtectBot;

class HtmlProtector
{
    /**
     * Convert string to hexadecimal
     */
    public static function toHex($str)
    {
        return bin2hex($str);
    }

    /**
     * Add junk data to obfuscate hex string
     */
    public static function addJunk($data)
    {
        $result = "";
        for ($i = 0; $i < strlen($data); $i += 2) {
            $result .= substr($data, $i, 2);
            if (mt_rand() / mt_getrandmax() > 0.7) {
                $result .= chr(mt_rand(ord('g'), ord('z')));
            }
        }
        return $result;
    }

    /**
     * Protect HTML by encoding and obfuscating
     */
    public static function protectHtml($html)
    {
        // Step 1: URL Encode
        $encoded_html = urlencode($html);

        // Step 2: Base64
        $b64 = base64_encode($encoded_html);

        // Step 3: Hex
        $hex_data = self::toHex($b64);

        // Step 4: Add junk data
        $final_data = self::addJunk($hex_data);

        // Step 5: Split into chunks
        $chunk_size = 2000;
        $chunks = str_split($final_data, $chunk_size);

        // Step 6: Create JavaScript variables
        $js_vars = "";
        $var_names = array();
        foreach ($chunks as $i => $chunk) {
            $var_name = "_d" . $i;
            $js_vars .= '    var ' . $var_name . '="' . addslashes($chunk) . '";\n';
            $var_names[] = $var_name;
        }

        $raw_assembly = implode("+", $var_names);

        return self::generateHtmlTemplate($js_vars, $raw_assembly);
    }

    /**
     * Generate the protected HTML template
     */
    private static function generateHtmlTemplate($js_vars, $raw_assembly)
    {
        return <<<'EOD'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Loading...</title>
    <style>
        html, body { height: 100%; margin: 0; padding: 0; background: #000; overflow: hidden; }
        #secure-load-screen {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            height: 100%; color: #00ff41; font-family: monospace; z-index: 9999; position: fixed; width: 100%; top: 0; left: 0;
        }
        .spinner {
            width: 40px; height: 40px; border: 4px solid #333; border-top: 4px solid #00ff41; border-radius: 50%;
            animation: spin 1s linear infinite; margin-bottom: 20px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>

<div id="secure-load-screen">
    <div class="spinner"></div>
    <div id="status">INITIALIZING SECURITY...</div>
</div>

<script>
(function(){
    // 1. Anti-Bot / Anti-Headless Detection
    var isBot = false;
    if (navigator.webdriver || !navigator.languages || navigator.languages.length === 0) isBot = true;
    if (window.chrome && !window.chrome.runtime) isBot = false;
    if (isBot) {
        document.body.innerHTML = "<div style='color:red;padding:20px;text-align:center'><h1>FUCK YOU CRACKER 😂👆</h1><p>বোকাচোদা সখ কত crack চোদাইতে আইছোচ 😂😂😂</p></div>";
        return;
    }

    // 2. Extra verification to stop Playwright/Puppeteer
    try {
        if (Object.getOwnPropertyDescriptor(navigator, 'webdriver')) isBot = true;
    } catch(e) {}

    if (isBot) {
        document.body.innerHTML = "";
        return;
    }

EOD
        . $js_vars .
        <<<'EOD'
    var _raw = 
EOD
        . $raw_assembly .
        <<<'EOD'
;

    setTimeout(function(){
        try {
            // Double check for bots before final execution
            if (window.outerWidth === 0 && window.outerHeight === 0) return;

            document.getElementById("status").innerText = "DECRYPTING DATA...";

            // Clean Junk
            var _cleanHex = _raw.replace(/[^0-9a-fA-F]/g, "");

            // Decode Hex -> Base64
            var _base64 = "";
            for (var i = 0; i < _cleanHex.length; i += 2) {
                _base64 += String.fromCharCode(parseInt(_cleanHex.substr(i, 2), 16));
            }

            var _finalHtml = decodeURIComponent(atob(_base64));

            document.documentElement.removeAttribute("style");
            document.body.removeAttribute("style");
            document.body.innerHTML = "";

            document.open();
            document.write(_finalHtml);
            document.close();

        } catch (e) {
            document.body.innerHTML = "<h3 style='color:red;text-align:center'>Security Violation</h3>";
        }
    }, 2000);
})();
</script>
</body>
</html>
EOD;
    }
}
?>
