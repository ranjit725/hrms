<?php

$url = "https://hrms.bihar.gov.in/hrapi";

$payload = json_encode([
    "query" => "query getUserDataList(\$userId: ID) {
        getUserDataList(userId: \$userId) {
            user_name
            user_email
            user_mobile
            pan_number
        }
    }",
    "variables" => [
        "userId" => 44312
    ]
]);

$headers = [
    "Accept-Language: en-US,en;q=0.9",
    "Connection: keep-alive",
    "Origin: https://hrms.bihar.gov.in",
    "Referer: https://hrms.bihar.gov.in/core/dynamic-dashboard",
    "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)",
    "accept: */*",
    "content-type: application/json",

    // 🔥 HARD-CODED TEST TOKENS (replace later with session)
    "bihx-token: Jwt PlBJBkkgfnOtSN1QDU2CZTXxcOyHqAPFYhxWmLd0N+iFNwj/FtO6RrQIleSTxuNoOJn89buci5+AhmKn/0NUic3xw+CFf+LC5Vm7ZK06/9WqL3wvHYgUdV7bU6BbWfko0/f4rwvfnqaERnXcesArfxyUIZoF9FwYzBFvCcgcD+tGTM9JaoJJczoMrowTmC3i1YG6qhW6gmWQWTxDzFm8WHzt+BIoHOV5TOZrceJJ41T9NzA6JTbIwlFpLdSQ10LuJx+9NkHRYnlvYW/mXCO57y+ao6yVk8mNC4Wo4xvrcQnMgP2BvCG9jZRhqJCfUnhHi1v6SmiSc8PrOBcGo9L/FDORxSF5SnFLoRSGPItbmHchWKAF0ceViyKRa1BDBlT7",
    "bihx-iv: IV d6e440921a46f7a2c42315f8a9e75e4f"
];

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => $headers,

    // for testing only
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo json_encode([
    "http_code" => $http,
    "curl_error" => $error,
    "response" => json_decode($response, true),
    "raw" => $response
]);