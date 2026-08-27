<?php

if (!defined('ABSPATH')) {
    exit;
}

class TaskPulse_Admin {

    private TaskPulse_Dispatcher $dispatcher;

    public function __construct(TaskPulse_Dispatcher $dispatcher) {
        $this->dispatcher = $dispatcher;
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('wp_ajax_taskpulse_ping_crm', [$this, 'ajax_ping_crm']);
        add_action('wp_ajax_taskpulse_sync_users', [$this, 'ajax_sync_users']);
    }

    public function add_admin_menu(): void {
        add_options_page(
            'TaskPulse CRM Logger Settings',
            'TaskPulse CRM Logger',
            'manage_options',
            'taskpulse-crm-logger',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings(): void {
        register_setting('taskpulse_crm_logger_group', TaskPulse_Dispatcher::OPTION_API_URL);
        register_setting('taskpulse_crm_logger_group', TaskPulse_Dispatcher::OPTION_API_TOKEN);
        register_setting('taskpulse_crm_logger_group', TaskPulse_Dispatcher::OPTION_ENABLED_EVENTS);
    }

    public function ajax_ping_crm(): void {
        check_ajax_referer('taskpulse_ping_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $result = $this->dispatcher->ping();
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    public function ajax_sync_users(): void {
        check_ajax_referer('taskpulse_ping_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $result = $this->dispatcher->sync_users();
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    public function render_settings_page(): void {
        $apiUrl = get_option(TaskPulse_Dispatcher::OPTION_API_URL, 'https://crm.example.com/api/v1');
        $apiToken = get_option(TaskPulse_Dispatcher::OPTION_API_TOKEN, '');
        $nonce = wp_create_nonce('taskpulse_ping_nonce');
        ?>
        <div class="wrap" style="max-width: 900px;">
            <h1 style="display:flex; align-items:center; gap: 10px;">
                <span style="display:inline-block; width:14px; height:14px; background:#16a34a; border-radius:50%;"></span>
                TaskPulse Task Management & CRM Integration
            </h1>
            <p>Configure automated webhook synchronization and team member integration between your WordPress website and the standalone TaskPulse CRM.</p>

            <form method="post" action="options.php" style="background:#fff; padding:24px; border:1px solid #ccd0d4; border-radius:8px; margin-top:20px;">
                <?php settings_fields('taskpulse_crm_logger_group'); ?>
                <?php do_settings_sections('taskpulse_crm_logger_group'); ?>

                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">CRM API Base URL</th>
                        <td>
                            <input type="url" name="<?php echo esc_attr(TaskPulse_Dispatcher::OPTION_API_URL); ?>" value="<?php echo esc_attr($apiUrl); ?>" class="regular-text" style="width: 100%; max-width: 480px;" placeholder="https://crm.example.com/api/v1" required />
                            <p class="description">The base endpoint URL of your Laravel CRM API (e.g. <code>https://crm.example.com/api/v1</code>).</p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Sanctum Bearer Token</th>
                        <td>
                            <input type="password" name="<?php echo esc_attr(TaskPulse_Dispatcher::OPTION_API_TOKEN); ?>" value="<?php echo esc_attr($apiToken); ?>" class="regular-text" style="width: 100%; max-width: 480px;" placeholder="1|abc123456789..." />
                            <p class="description">Optional Laravel Sanctum Personal Access Token for authenticated webhook operations.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save CRM Settings'); ?>
            </form>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top:24px;">
                <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:20px; border-radius:8px;">
                    <h3 style="margin-top:0; font-size:15px;">🔌 Connection Diagnostics</h3>
                    <p style="font-size:13px; color:#64748b;">Verify live network connectivity with the TaskPulse CRM server.</p>
                    <button type="button" id="taskpulse-test-ping-btn" class="button button-secondary" style="height:36px; padding: 0 14px;">
                        Send Test Webhook Ping
                    </button>
                    <span id="taskpulse-ping-spinner" class="spinner" style="float:none; margin:0 8px;"></span>
                    <div id="taskpulse-ping-result" style="margin-top:14px; display:none; padding:10px; border-radius:6px; font-size:12px;"></div>
                </div>

                <div style="background:#f0f9ff; border:1px solid #bae6fd; padding:20px; border-radius:8px;">
                    <h3 style="margin-top:0; font-size:15px; color:#0369a1;">👥 Sync WordPress Users to CRM</h3>
                    <p style="font-size:13px; color:#0284c7;">Push all WordPress authors, editors, and admins to CRM as assignable team members.</p>
                    <button type="button" id="taskpulse-sync-users-btn" class="button button-primary" style="height:36px; padding: 0 14px; background:#0284c7; border-color:#0284c7;">
                        Sync Users to CRM Now
                    </button>
                    <span id="taskpulse-sync-spinner" class="spinner" style="float:none; margin:0 8px;"></span>
                    <div id="taskpulse-sync-result" style="margin-top:14px; display:none; padding:10px; border-radius:6px; font-size:12px;"></div>
                </div>
            </div>
        </div>

        <script>
        // Test Ping Handler
        document.getElementById('taskpulse-test-ping-btn').addEventListener('click', function() {
            var btn = this;
            var spinner = document.getElementById('taskpulse-ping-spinner');
            var resultDiv = document.getElementById('taskpulse-ping-result');
            
            btn.disabled = true;
            spinner.classList.add('is-active');
            resultDiv.style.display = 'none';

            var formData = new FormData();
            formData.append('action', 'taskpulse_ping_crm');
            formData.append('security', '<?php echo esc_js($nonce); ?>');

            fetch(ajaxurl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                spinner.classList.remove('is-active');
                btn.disabled = false;
                resultDiv.style.display = 'block';
                if (data.success) {
                    resultDiv.style.background = '#dcfce7';
                    resultDiv.style.color = '#15803d';
                    resultDiv.style.border = '1px solid #86efac';
                    resultDiv.innerHTML = '<strong>✅ Connection Successful!</strong> ' + (data.data.message || 'Connected.');
                } else {
                    resultDiv.style.background = '#fee2e2';
                    resultDiv.style.color = '#b91c1c';
                    resultDiv.style.border = '1px solid #fca5a5';
                    resultDiv.innerHTML = '<strong>❌ Connection Failed:</strong> ' + (data.data.message || 'Error occurred.');
                }
            })
            .catch(err => {
                spinner.classList.remove('is-active');
                btn.disabled = false;
                resultDiv.style.display = 'block';
                resultDiv.style.background = '#fee2e2';
                resultDiv.style.color = '#b91c1c';
                resultDiv.innerHTML = '<strong>❌ Network Error:</strong> ' + err.message;
            });
        });

        // Sync Users Handler
        document.getElementById('taskpulse-sync-users-btn').addEventListener('click', function() {
            var btn = this;
            var spinner = document.getElementById('taskpulse-sync-spinner');
            var resultDiv = document.getElementById('taskpulse-sync-result');
            
            btn.disabled = true;
            spinner.classList.add('is-active');
            resultDiv.style.display = 'none';

            var formData = new FormData();
            formData.append('action', 'taskpulse_sync_users');
            formData.append('security', '<?php echo esc_js($nonce); ?>');

            fetch(ajaxurl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                spinner.classList.remove('is-active');
                btn.disabled = false;
                resultDiv.style.display = 'block';
                if (data.success) {
                    resultDiv.style.background = '#dcfce7';
                    resultDiv.style.color = '#15803d';
                    resultDiv.style.border = '1px solid #86efac';
                    resultDiv.innerHTML = '<strong>✅ Users Synced!</strong> ' + (data.data.message || 'Team members updated in CRM.');
                } else {
                    resultDiv.style.background = '#fee2e2';
                    resultDiv.style.color = '#b91c1c';
                    resultDiv.style.border = '1px solid #fca5a5';
                    resultDiv.innerHTML = '<strong>❌ Sync Failed:</strong> ' + (data.data.message || 'Error occurred.');
                }
            })
            .catch(err => {
                spinner.classList.remove('is-active');
                btn.disabled = false;
                resultDiv.style.display = 'block';
                resultDiv.style.background = '#fee2e2';
                resultDiv.style.color = '#b91c1c';
                resultDiv.innerHTML = '<strong>❌ Network Error:</strong> ' + err.message;
            });
        });
        </script>
        <?php
    }
}
