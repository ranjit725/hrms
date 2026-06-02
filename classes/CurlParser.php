<?php
class CurlParser {
    private $rawText = '';
    private $headers = [];
    private $cookieString = '';
    private $url = '';

    public function __construct(string $rawText = '') {
        $this->rawText = trim($rawText);
        if ($this->rawText !== '') $this->parse();
    }

    private function parse() {
        $text = str_replace(["\r\n", "\r"], "\n", $this->rawText);
        
        // Collapse cURL bash continuations
        $text = preg_replace('/\\\\\s*\n/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        // Extract URL
        if (preg_match("/curl\s+'([^']+)'/i", $text, $m)) $this->url = $m[1];
        elseif (preg_match('/curl\s+"([^"]+)"/i', $text, $m)) $this->url = $m[1];
        elseif (preg_match('/curl\s+(\S+)/i', $text, $m)) $this->url = $m[1];
        
        // Fetch URL
        if (preg_match("/fetch\s*\(\s*[\"']([^\"']+)[\"']/i", $text, $m)) $this->url = $m[1];

        // Extract Headers
        if (preg_match_all("/-H\s+'([^']+)'/i", $text, $hits)) {
            foreach ($hits[1] as $line) $this->addHeaderLine($line);
        }
        if (preg_match_all('/-H\s+"([^"]+)"/i', $text, $hits)) {
            foreach ($hits[1] as $line) $this->addHeaderLine($line);
        }
        
        // Fetch headers block
        if (preg_match("/[\"']headers[\"']\s*:\s*\{(.+?)\}\s*[,}]/si", $text, $block)) {
            if (preg_match_all("/[\"']([^\"']+)[\"']\s*:\s*[\"']([^\"']*?)[\"']/i", $block[1], $pairs, PREG_SET_ORDER)) {
                foreach ($pairs as $p) $this->addHeaderLine($p[1] . ': ' . $p[2]);
            }
        }
    }

    private function addHeaderLine(string $line) {
        $pos = strpos($line, ':');
        if ($pos === false) return;
        
        $name = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));

        if (strtolower($name) === 'cookie') {
            $this->cookieString = $value;
        } else {
            $this->headers[$name] = $value;
        }
    }

    public function getHeader(string $name, string $default = ''): string {
        $lower = strtolower($name);
        foreach ($this->headers as $k => $v) {
            if (strtolower($k) === $lower) return $v;
        }
        return $default;
    }

    public function getBihxToken(): string { return $this->getHeader('bihx-token'); }
    public function getBihxIv(): string { return $this->getHeader('bihx-iv'); }
    public function getCookieString(): string { return $this->cookieString; }
    
    public function getBaseUrl(): string {
        if ($this->url === '') return '';
        $p = parse_url($this->url);
        return ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
    }
    public function getOrigin(): string { return $this->getBaseUrl(); }
    public function getReferer(): string {
        $ref = $this->getHeader('referer');
        return $ref !== '' ? $ref : $this->getBaseUrl() . '/';
    }

    // ROBUST extraction: Remove backslashes first, then find "userId": 123 or "userId": "123"
    public function getUserId() {
        // Strip backslashes to handle Copy as Fetch escaped quotes like \"userId\"
        $cleanText = str_replace('\\', '', $this->rawText);
        
        // Match "userId": "123" (string)
        if (preg_match('/"userId"\s*:\s*"([^"]+)"/', $cleanText, $m)) {
            return $m[1];
        }
        // Match "userId": 123 (integer)
        if (preg_match('/"userId"\s*:\s*([0-9]+)/', $cleanText, $m)) {
            return $m[1];
        }
        
        return null;
    }

    public function getAuthStatus(): array {
        $issues = [];
        if ($this->getBihxToken() === '') $issues[] = 'bihx-token MISSING';
        if ($this->getBihxIv() === '') $issues[] = 'bihx-iv MISSING';
        
        return [
            'is_valid' => empty($issues),
            'issues' => $issues
        ];
    }
}