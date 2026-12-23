<?php

namespace Jamm;

class OAuth
{
    private const EXPIRY_BUFFER = 30;
    private const DEFAULT_LIFETIME = 300;
    private const CONNECT_TIMEOUT = 10;
    private const TIMEOUT = 30;

    private static ?array $token = null;

    /**
     * Fetches an OAuth2 access token from the Jamm Identity Provider.
     * The token retrieval process is embedded in each services, therefore
     * developer does not need to call this function directly.
     *
     * @return string OAuth2 access token
     * @throws Exception
     */
    public static function getAccessToken(): string
    {
        if (self::$token !== null) {
            // 30 seconds buffer
            if (time() < self::$token['renew_at']) {
                return self::$token['access_token'];
            }
        }

        $config = Config::get();

        $basicAuth = base64_encode($config->clientId . ':' . $config->clientSecret);

        $body = http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $config->clientId,
        ]);

        $ch = curl_init($config->oauth2BaseUrl . '/oauth2/token');

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . $basicAuth,
            ],
        ]);

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        if ($error) {
            throw new \Jamm\Exception\OAuthException("Error fetching token: {$error}");
        }

        if ($response === false) {
            throw new \Jamm\Exception\OAuthException("Error fetching token: empty or invalid response from server");
        }
        $data = json_decode($response, true);

        if ($statusCode < 200 || $statusCode >= 400) {
            $errorMessage = json_encode($data);
            throw new \Jamm\Exception\OAuthException("Error fetching token, error code: {$statusCode}, error message: {$errorMessage}");
        }

        if (!is_string($data['access_token'] ?? null)) {
            throw new \Jamm\Exception\OAuthException('Error fetching token: response carried no access_token');
        }

        $expiresIn = $data['expires_in'] ?? null;
        $expiresIn = is_numeric($expiresIn) ? (int) $expiresIn : 0;
        if ($expiresIn <= 0) {
            $expiresIn = self::DEFAULT_LIFETIME;
        }

        // Store with expiration timestamp
        self::$token = [
            'access_token' => $data['access_token'],
            'renew_at' => time() + $expiresIn - min(self::EXPIRY_BUFFER, intdiv($expiresIn, 2)),
        ];

        return self::$token['access_token'];
    }

    /**
     * Clear the token cache
     */
    public static function clear(): void
    {
        self::$token = null;
    }
}
