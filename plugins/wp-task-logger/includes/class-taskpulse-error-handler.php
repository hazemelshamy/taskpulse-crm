<?php

if (!defined('ABSPATH')) {
    exit;
}

class TaskPulse_Error_Handler {

    private TaskPulse_Dispatcher $dispatcher;
    private static bool $is_handling = false;

    public function __construct(TaskPulse_Dispatcher $dispatcher) {
        $this->dispatcher = $dispatcher;
        $this->register_error_handlers();
    }

    private function register_error_handlers(): void {
        // Uncaught Exception Handler
        set_exception_handler([$this, 'handle_uncaught_exception']);

        // PHP Fatal Shutdown Handler
        register_shutdown_function([$this, 'handle_shutdown_fatal']);

        // Filter WP Die Handler
        add_filter('wp_die_handler', [$this, 'filter_wp_die_handler']);
    }

    /**
     * Rate limiter: Check if this specific error was already reported in the last 15 minutes
     */
    private function shouldThrottleError(string $errorSignature): bool {
        $transientKey = 'taskpulse_err_' . md5($errorSignature);
        if (get_transient($transientKey)) {
            return true; // Throttle / ignore duplicate
        }
        set_transient($transientKey, 1, 15 * MINUTE_IN_SECONDS);
        return false;
    }

    /**
     * Handle uncaught PHP Throwable / Exception.
     */
    public function handle_uncaught_exception(\Throwable $exception): void {
        if (self::$is_handling) {
            return;
        }
        self::$is_handling = true;

        $sig = $exception->getFile() . ':' . $exception->getLine() . ':' . $exception->getMessage();
        if ($this->shouldThrottleError($sig)) {
            return;
        }

        $sourceUrl = $this->getCurrentUrl();

        $payload = [
            'event_type' => 'uncaught_exception',
            'type' => 'error',
            'priority' => 'critical',
            'title' => "[Error] " . get_class($exception) . ": " . substr($exception->getMessage(), 0, 80),
            'description' => $exception->getMessage(),
            'source_url' => $sourceUrl,
            'error_trace' => [
                'exception_class' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'code' => $exception->getCode(),
                'trace' => explode("\n", $exception->getTraceAsString()),
            ],
            'payload_data' => [
                'server_ip' => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'http_method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            ]
        ];

        // Send non-blocking payload
        $this->dispatcher->dispatch($payload, false);
    }

    /**
     * Check for fatal errors on shutdown.
     */
    public function handle_shutdown_fatal(): void {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            $sig = $error['file'] . ':' . $error['line'] . ':' . $error['message'];
            if ($this->shouldThrottleError($sig)) {
                return;
            }

            $sourceUrl = $this->getCurrentUrl();

            $payload = [
                'event_type' => 'php_fatal_error',
                'type' => 'error',
                'priority' => 'critical',
                'title' => "[Fatal Error] " . substr($error['message'], 0, 80),
                'description' => $error['message'],
                'source_url' => $sourceUrl,
                'error_trace' => [
                    'type' => $error['type'],
                    'message' => $error['message'],
                    'file' => $error['file'],
                    'line' => $error['line'],
                ],
                'payload_data' => [
                    'http_method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                ]
            ];

            $this->dispatcher->dispatch($payload, false);
        }
    }

    /**
     * Custom wp_die handler wrapper.
     */
    public function filter_wp_die_handler(callable $handler): callable {
        return function ($message, $title = '', $args = []) use ($handler) {
            $cleanMsg = is_wp_error($message) ? $message->get_error_message() : (is_string($message) ? $message : 'wp_die called');
            
            $sig = 'wp_die:' . substr(strip_tags($cleanMsg), 0, 100);
            if (!$this->shouldThrottleError($sig)) {
                $payload = [
                    'event_type' => 'wp_die_halt',
                    'type' => 'error',
                    'priority' => 'high',
                    'title' => "[Error] wp_die: " . substr(strip_tags($cleanMsg), 0, 80),
                    'description' => strip_tags($cleanMsg),
                    'source_url' => $this->getCurrentUrl(),
                    'error_trace' => [
                        'message' => $cleanMsg,
                        'title' => $title,
                        'args' => $args,
                    ]
                ];

                $this->dispatcher->dispatch($payload, false);
            }

            // Execute original handler
            if (is_callable($handler)) {
                call_user_func($handler, $message, $title, $args);
            }
        };
    }

    private function getCurrentUrl(): string {
        if (isset($_SERVER['HTTP_HOST']) && isset($_SERVER['REQUEST_URI'])) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            return $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        }
        return home_url();
    }
}
