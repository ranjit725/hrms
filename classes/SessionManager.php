<?php

class SessionManager {

    public static function loginAndGetSession($token, $iv)
    {
        $ch = curl_init("https://hrms.bihar.gov.in/hrapi");

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                "query" => "query { __typename }"
            ]),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "bihx-token: $token",
                "bihx-iv: $iv"
            ]
        ]);

        $response = curl_exec($ch);

        preg_match_all('/Set-Cookie:\s*([^;]+)/mi', $response, $matches);

        curl_close($ch);

        return implode("; ", $matches[1] ?? []);
    }
}