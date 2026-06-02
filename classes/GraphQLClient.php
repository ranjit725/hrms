<?php
class GraphQLClient {
    private $auth;
    public $lastError = '';

    public function __construct(array $authContext) {
        $this->auth = $authContext;
    }

    public function execute(string $query, array $variables = [], ?string $operationName = null): array {
        $this->lastError   = '';

        if (empty($this->auth['bihx_token'])) {
            return $this->errorResponse('Missing bihx-token');
        }

        $endpoint = $this->auth['base_url'] . '/hrapi';
        
        $payload = [
            'query' => $query,
            'variables' => $variables
        ];
        
        if ($operationName) {
            $payload['operationName'] = $operationName;
        }

        $headers = $this->buildRequestHeaders();

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_URL            => $endpoint,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_ENCODING       => '',
            CURLOPT_HEADER         => false,
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        $curlNo   = curl_errno($ch);
        curl_close($ch);

        if ($curlNo !== 0) {
            return $this->errorResponse("CURL_ERROR[{$curlNo}]: {$curlErr}");
        }

        $decoded = json_decode($body ?: '', true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->errorResponse('JSON_DECODE_ERROR: ' . json_last_error_msg(), $body);
        }

        // ===================================================================
        // JWT EXPIRATION DETECTION
        // If the API returns an authentication error, force a 401 HTTP status
        // so the frontend JS can intercept it and redirect to login.
        // ===================================================================
        if (isset($decoded['errors'])) {
            $this->lastError = $decoded['errors'][0]['message'] ?? 'Unknown GraphQL error';
            
            $authKeywords = ['unauthenticated', 'not authenticated', 'jwt expired', 'invalid token', 'session expired', 'unauthorized'];
            $errorMsg = strtolower($this->lastError);
            
            foreach ($authKeywords as $keyword) {
                if (strpos($errorMsg, $keyword) !== false) {
                    http_response_code(401); // Force 401 Unauthorized
                    break;
                }
            }
        }

        return $decoded;
    }

    // ===================================================================
    // HEADER BUILDER
    // ===================================================================
    private function buildRequestHeaders(): array {
        $h = [];
        $h[] = 'Content-Type: application/json';
        $h[] = 'Accept: application/json, text/plain, */*';
        $h[] = 'Accept-Language: en-US,en;q=0.9';
        
        $token = $this->auth['bihx_token'] ?? '';
        $iv    = $this->auth['bihx_iv'] ?? '';
        if ($token !== '') $h[] = 'bihx-token: ' . $token;
        if ($iv    !== '') $h[] = 'bihx-iv: '    . $iv;

        $cookie = $this->auth['cookie_string'] ?? '';
        if ($cookie !== '') {
            $h[] = 'Cookie: ' . $cookie;
        }

        $origin  = $this->auth['origin'] ?? '';
        $referer = $this->auth['referer'] ?? '';
        if ($origin  !== '') $h[] = 'Origin: '  . $origin;
        if ($referer !== '') $h[] = 'Referer: ' . $referer;

        $ua = $this->auth['user_agent'] ?? '';
        $h[] = 'User-Agent: ' . ($ua !== ''
            ? $ua
            : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

        static $forward = [
            'authority', 'sec-ch-ua', 'sec-ch-ua-mobile', 'sec-ch-ua-platform',
            'sec-fetch-dest', 'sec-fetch-mode', 'sec-fetch-site',
        ];
        foreach ($this->auth['headers'] ?? [] as $name => $value) {
            if (in_array(strtolower($name), $forward, true) && $value !== '') {
                $h[] = $name . ': ' . $value;
            }
        }

        return $h;
    }

    // ===================================================================
    // ERROR HELPER
    // ===================================================================
    private function errorResponse(string $msg, ?string $raw = null): array {
        $this->lastError = $msg;
        $err = [
            'message'    => $msg,
            'extensions' => ['debug' => []],
        ];
        if ($raw !== null) {
            $err['extensions']['raw_response'] = substr($raw, 0, 500);
        }
        return ['errors' => [$err]];
    }

    public function getLastError(): string   { return $this->lastError; }
}