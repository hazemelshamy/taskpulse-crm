<?php
/**
 * Plugin Name: TaskPulse WP Task Logger
 * Plugin URI: https://example.com
 * Description: Lightweight operational event and PHP runtime exception logger for WordPress. Streams events asynchronously to TaskPulse CRM with zero frontend latency.
 * Version: 1.0.0
 * Author: TaskPulse Open-Source Contributors
 * Author URI: https://example.com
 * License: GPL-2.0+
 * Text Domain: wp-task-logger
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

define('TASKPULSE_LOGGER_VERSION', '1.0.0');
define('TASKPULSE_LOGGER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TASKPULSE_LOGGER_PLUGIN_URL', plugin_dir_url(__FILE__));

// Require Core Modules
require_once TASKPULSE_LOGGER_PLUGIN_DIR . 'includes/class-taskpulse-dispatcher.php';
require_once TASKPULSE_LOGGER_PLUGIN_DIR . 'includes/class-taskpulse-event-tracker.php';
require_once TASKPULSE_LOGGER_PLUGIN_DIR . 'includes/class-taskpulse-error-handler.php';
require_once TASKPULSE_LOGGER_PLUGIN_DIR . 'includes/class-taskpulse-webhook-receiver.php';
require_once TASKPULSE_LOGGER_PLUGIN_DIR . 'admin/class-taskpulse-admin.php';

/**
 * Main Plugin Bootstrap Class
 */
class TaskPulse_Task_Logger {

    private static ?TaskPulse_Task_Logger $instance = null;
    public TaskPulse_Dispatcher $dispatcher;
    public TaskPulse_Event_Tracker $event_tracker;
    public TaskPulse_Error_Handler $error_handler;
    public TaskPulse_Webhook_Receiver $webhook_receiver;
    public TaskPulse_Admin $admin;

    public static function instance(): TaskPulse_Task_Logger {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->dispatcher = new TaskPulse_Dispatcher();
        $this->event_tracker = new TaskPulse_Event_Tracker($this->dispatcher);
        $this->error_handler = new TaskPulse_Error_Handler($this->dispatcher);
        $this->webhook_receiver = new TaskPulse_Webhook_Receiver($this->dispatcher);
        $this->admin = new TaskPulse_Admin($this->dispatcher);

        $this->init_hooks();
    }

    private function init_hooks(): void {
        add_action('init', [$this, 'on_init']);
    }

    public function on_init(): void {
        // Initialization if needed
    }
}

// Instantiate plugin
function taskpulse_task_logger(): TaskPulse_Task_Logger {
    return TaskPulse_Task_Logger::instance();
}

taskpulse_task_logger();
