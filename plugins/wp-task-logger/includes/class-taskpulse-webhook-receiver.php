<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

class TaskPulse_Webhook_Receiver {

    private TaskPulse_Dispatcher $dispatcher;
    private const MAX_DRIFT_SECONDS = 300;

    public function __construct(TaskPulse_Dispatcher $dispatcher) {
        $this->dispatcher = $dispatcher;
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    /**
     * Register two-way sync REST API routes in WordPress.
     */
    public function register_rest_routes(): void {
        // Primary route: /wp-json/wp-task-logger/v1/task-status
        register_rest_route('wp-task-logger/v1', '/task-status', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_task_status_sync'],
            'permission_callback' => [$this, 'verify_crm_signature'],
        ]);

        // Secondary alias: /wp-json/taskpulse/v1/task-status
        register_rest_route('taskpulse/v1', '/task-status', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_task_status_sync'],
            'permission_callback' => [$this, 'verify_crm_signature'],
        ]);
    }

    /**
     * Verify HMAC-SHA256 signature and prevent replay attacks on incoming CRM status syncs.
     */
    public function verify_crm_signature(WP_REST_Request $request): bool|WP_Error {
        $secret = (string) get_option(TaskPulse_Dispatcher::OPTION_API_TOKEN, 'taskpulse-webhook-secret-key-2026');

        if (empty($secret)) {
            $secret = 'taskpulse-webhook-secret-key-2026';
        }

        $timestampHeader = $request->get_header('x_request_timestamp') ?? $request->get_header('x-request-timestamp');
        $signatureHeader = $request->get_header('x_signature_sha256') 
            ?? $request->get_header('x-signature-sha256') 
            ?? $request->get_header('x_taskpulse_signature')
            ?? $request->get_header('x-taskpulse-signature');

        // 1. Replay attack defense
        if (empty($timestampHeader) || !is_numeric($timestampHeader)) {
            return new WP_Error('rest_forbidden', 'Missing X-Request-Timestamp header.', ['status' => 401]);
        }

        $timestamp = (int) $timestampHeader;
        if (abs(time() - $timestamp) > self::MAX_DRIFT_SECONDS) {
            return new WP_Error('rest_forbidden', 'Webhook request timestamp expired (> 300s).', ['status' => 401]);
        }

        // 2. HMAC-SHA256 signature verification
        if (empty($signatureHeader)) {
            return new WP_Error('rest_forbidden', 'Missing X-Signature-SHA256 header.', ['status' => 403]);
        }

        $providedSignature = str_starts_with($signatureHeader, 'sha256=')
            ? substr($signatureHeader, 7)
            : $signatureHeader;

        $rawBody = $request->get_body();
        $computedSignature = hash_hmac('sha256', $rawBody, $secret);

        if (!hash_equals($computedSignature, $providedSignature)) {
            return new WP_Error('rest_forbidden', 'Invalid HMAC-SHA256 signature.', ['status' => 403]);
        }

        return true;
    }

    /**
     * Handle incoming task status updates from TaskPulse CRM.
     */
    public function handle_task_status_sync(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params();

        $taskId = isset($data['task_id']) ? (int) $data['task_id'] : 0;
        $status = sanitize_text_field($data['status'] ?? 'done');
        $resolvedAt = sanitize_text_field($data['resolved_at'] ?? gmdate('c'));
        $assigneeName = sanitize_text_field($data['assignee_name'] ?? 'Unassigned');
        $externalPostId = isset($data['external_post_id']) ? (int) $data['external_post_id'] : 0;

        $cacheFlushed = false;

        // If this task is associated with an external WordPress Post / Page / Property
        if ($externalPostId > 0 && get_post($externalPostId)) {
            update_post_meta($externalPostId, '_taskpulse_crm_task_id', $taskId);
            update_post_meta($externalPostId, '_taskpulse_crm_task_status', $status);
            update_post_meta($externalPostId, '_taskpulse_crm_resolved_at', $resolvedAt);
            update_post_meta($externalPostId, '_taskpulse_crm_assignee', $assigneeName);

            // Invalidate Object & Page Caches
            clean_post_cache($externalPostId);
            wp_cache_delete((string) $externalPostId, 'posts');

            // Trigger third-party cache flush integrations
            if (function_exists('wp_cache_clear_cache')) {
                wp_cache_clear_cache(); // WP Super Cache
            }
            if (function_exists('w3tc_flush_post')) {
                w3tc_flush_post($externalPostId); // W3 Total Cache
            }
            if (function_exists('rocket_clean_post')) {
                rocket_clean_post($externalPostId); // WP Rocket
            }
            do_action('litespeed_purge_post', $externalPostId); // LiteSpeed Cache

            $cacheFlushed = true;
        }

        // Store sync audit record in WordPress options for administrative notices
        $recentLogs = (array) get_option('_taskpulse_crm_sync_audit_log', []);
        array_unshift($recentLogs, [
            'task_id'       => $taskId,
            'status'        => $status,
            'post_id'       => $externalPostId,
            'assignee'      => $assigneeName,
            'synced_at'     => current_time('mysql'),
            'cache_flushed' => $cacheFlushed,
        ]);
        update_option('_taskpulse_crm_sync_audit_log', array_slice($recentLogs, 0, 50));

        return new WP_REST_Response([
            'success'       => true,
            'message'       => "Task #{$taskId} status '{$status}' synchronized to WordPress successfully.",
            'task_id'       => $taskId,
            'status'        => $status,
            'cache_flushed' => $cacheFlushed,
            'timestamp'     => current_time('c'),
        ], 200);
    }
}
