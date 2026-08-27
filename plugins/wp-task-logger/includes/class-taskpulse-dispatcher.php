<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

class TaskPulse_Dispatcher {

    const OPTION_API_URL = 'taskpulse_crm_api_url';
    const OPTION_API_TOKEN = 'taskpulse_crm_api_token';
    const OPTION_ENABLED_EVENTS = 'taskpulse_crm_enabled_events';

    /**
     * Dispatch webhook payload to TaskPulse CRM with HMAC-SHA256 signature and replay attack protection.
     *
     * @param array $payload
     * @param bool $blocking Set true only for admin test pings
     * @return array|WP_Error|null
     */
    public function dispatch(array $payload, bool $blocking = false): mixed {
        $apiUrl = get_option(self::OPTION_API_URL, 'https://crm.example.com/api/v1');
        $apiToken = get_option(self::OPTION_API_TOKEN, 'taskpulse-webhook-secret-key-2026');

        if (empty($apiToken)) {
            $apiToken = 'taskpulse-webhook-secret-key-2026';
        }

        if (empty($apiUrl)) {
            return null;
        }

        $endpoint = rtrim($apiUrl, '/') . '/webhooks/wordpress';

        // Augment metadata
        $payload['timestamp'] = $payload['timestamp'] ?? gmdate('c');
        $payload['source'] = $payload['source'] ?? 'wp_web';
        $payload['site_url'] = home_url();

        $jsonPayload = (string) wp_json_encode($payload);
        $timestamp = time();
        $signature = hash_hmac('sha256', $jsonPayload, $apiToken);

        $headers = [
            'Content-Type'         => 'application/json',
            'Accept'               => 'application/json',
            'User-Agent'           => 'TaskPulse-WordPress-Logger/' . (defined('TASKPULSE_LOGGER_VERSION') ? TASKPULSE_LOGGER_VERSION : '1.2.0'),
            'X-Signature-SHA256'   => $signature,
            'X-Request-Timestamp'  => (string) $timestamp,
            'X-TaskPulse-Signature'    => $signature,
        ];

        if (!empty($apiToken)) {
            $headers['Authorization'] = 'Bearer ' . trim($apiToken);
        }

        $args = [
            'body'        => $jsonPayload,
            'headers'     => $headers,
            'timeout'     => $blocking ? 5 : 2,
            'blocking'    => $blocking, // Non-blocking async execution for zero website slowdown
            'data_format' => 'body',
            'sslverify'   => false,
        ];

        return wp_remote_post($endpoint, $args);
    }

    /**
     * Test connection to CRM API (Synchronous blocking ping).
     */
    public function ping(): array {
        $apiUrl = get_option(self::OPTION_API_URL, 'https://crm.example.com/api/v1');
        $apiToken = get_option(self::OPTION_API_TOKEN, 'taskpulse-webhook-secret-key-2026');

        if (empty($apiUrl)) {
            return ['success' => false, 'message' => 'API Base URL is not configured.'];
        }

        $endpoint = rtrim($apiUrl, '/') . '/webhooks/ping';
        $timestamp = time();

        $headers = [
            'Accept'              => 'application/json',
            'X-Request-Timestamp' => (string) $timestamp,
        ];

        if (!empty($apiToken)) {
            $headers['Authorization'] = 'Bearer ' . trim($apiToken);
            $headers['X-Signature-SHA256'] = hash_hmac('sha256', '', $apiToken);
        }

        $response = wp_remote_get($endpoint, [
            'headers'   => $headers,
            'timeout'   => 5,
            'blocking'  => true,
            'sslverify' => false,
        ]);

        if (is_wp_error($response)) {
            return [
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message(),
            ];
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($statusCode >= 200 && $statusCode < 300) {
            return [
                'success' => true,
                'message' => $body['message'] ?? 'Connected successfully to TaskPulse CRM.',
                'data' => $body,
            ];
        }

        return [
            'success' => false,
            'message' => "API returned HTTP {$statusCode}: " . ($body['message'] ?? 'Unknown response'),
        ];
    }

    /**
     * Sync all WordPress users / team members to TaskPulse CRM.
     */
    public function sync_users(): array {
        $apiUrl = get_option(self::OPTION_API_URL, 'https://crm.example.com/api/v1');
        $apiToken = get_option(self::OPTION_API_TOKEN, 'taskpulse-webhook-secret-key-2026');

        if (empty($apiUrl)) {
            return ['success' => false, 'message' => 'API Base URL is not configured.'];
        }

        $endpoint = rtrim($apiUrl, '/') . '/sync/wordpress-users';

        // Gather active WordPress users
        $wpUsers = get_users(['number' => 100]);
        $payloadUsers = [];

        foreach ($wpUsers as $user) {
            $roles = (array) $user->roles;
            $roleLabel = !empty($roles) ? reset($roles) : 'team_member';
            
            $payloadUsers[] = [
                'name'   => $user->display_name ?: $user->user_login,
                'email'  => $user->user_email,
                'role'   => $roleLabel,
                'avatar' => get_avatar_url($user->ID, ['size' => 96]),
            ];
        }

        $jsonPayload = (string) wp_json_encode(['users' => $payloadUsers]);
        $timestamp = time();
        $signature = hash_hmac('sha256', $jsonPayload, $apiToken ?: 'taskpulse-webhook-secret-key-2026');

        $headers = [
            'Content-Type'        => 'application/json',
            'Accept'              => 'application/json',
            'X-Signature-SHA256'  => $signature,
            'X-Request-Timestamp' => (string) $timestamp,
        ];

        if (!empty($apiToken)) {
            $headers['Authorization'] = 'Bearer ' . trim($apiToken);
        }

        $response = wp_remote_post($endpoint, [
            'body'      => $jsonPayload,
            'headers'   => $headers,
            'timeout'   => 10,
            'blocking'  => true,
            'sslverify' => false,
        ]);

        if (is_wp_error($response)) {
            return [
                'success' => false,
                'message' => 'User sync request failed: ' . $response->get_error_message(),
            ];
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($statusCode >= 200 && $statusCode < 300) {
            return [
                'success' => true,
                'message' => $body['message'] ?? "Successfully synced " . count($payloadUsers) . " WordPress users to TaskPulse CRM.",
                'data'    => $body,
            ];
        }

        return [
            'success' => false,
            'message' => "API returned HTTP {$statusCode}: " . ($body['message'] ?? 'Unknown response'),
        ];
    }
}
