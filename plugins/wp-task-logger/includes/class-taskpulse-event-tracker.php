<?php

if (!defined('ABSPATH')) {
    exit;
}

class TaskPulse_Event_Tracker {

    private TaskPulse_Dispatcher $dispatcher;
    private static array $processed_events = [];

    public function __construct(TaskPulse_Dispatcher $dispatcher) {
        $this->dispatcher = $dispatcher;
        $this->register_event_hooks();
    }

    private function register_event_hooks(): void {
        // 1. Core Post, Page & Custom Post Type Human Saves
        add_action('save_post', [$this, 'on_save_post'], 10, 3);
        add_action('transition_post_status', [$this, 'on_post_status_change'], 10, 3);
        add_action('wp_trash_post', [$this, 'on_trash_post'], 10, 1);
        add_action('untrashed_post', [$this, 'on_untrash_post'], 10, 1);

        // 2. Navigation Menus
        add_action('wp_update_nav_menu', [$this, 'on_nav_menu_updated'], 10, 2);

        // 3. Taxonomies (Categories, Tags, Property locations)
        add_action('created_term', [$this, 'on_term_created'], 10, 3);
        add_action('edited_term', [$this, 'on_term_edited'], 10, 3);

        // 4. Media Library additions
        add_action('add_attachment', [$this, 'on_attachment_added'], 10, 1);

        // 5. User Sync hooks
        add_action('user_register', [$this, 'on_user_updated'], 10, 1);
        add_action('profile_update', [$this, 'on_user_updated'], 10, 1);

        // 6. Elementor Editor Save
        add_action('elementor/editor/after_save', [$this, 'on_elementor_saved'], 10, 2);
    }

    /**
     * Check if the current action is initiated by a real logged-in user (not cron / bot / background process)
     */
    private function isValidHumanAction(): bool {
        // Ignore WP Cron, XML-RPC, REST API non-authenticated calls
        if (defined('DOING_CRON') && DOING_CRON) {
            return false;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return false;
        }

        $currentUser = wp_get_current_user();
        return ($currentUser && $currentUser->ID > 0);
    }

    /**
     * Helper: Get current active user info
     */
    private function getCurrentUserContext(): ?array {
        $currentUser = wp_get_current_user();
        if (!$currentUser || $currentUser->ID === 0) {
            return null;
        }

        $roles = (array) $currentUser->roles;
        return [
            'user_id'     => $currentUser->ID,
            'user_name'   => $currentUser->display_name ?: $currentUser->user_login,
            'user_email'  => $currentUser->user_email,
            'user_role'   => !empty($roles) ? reset($roles) : 'team_member',
            'user_avatar' => get_avatar_url($currentUser->ID, ['size' => 96]),
        ];
    }

    /**
     * Prevent duplicate logs in same request cycle
     */
    private function isDuplicate(string $key): bool {
        if (isset(self::$processed_events[$key])) {
            return true;
        }
        self::$processed_events[$key] = true;
        return false;
    }

    /**
     * Triggered on saving any post, page, property, unit, or custom post type.
     */
    public function on_save_post(int $post_id, WP_Post $post, bool $update): void {
        if (!$this->isValidHumanAction()) {
            return;
        }

        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        // Exclude system post types
        if (in_array($post->post_type, ['revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request'], true)) {
            return;
        }

        // Ignore auto-drafts
        if ($post->post_status === 'auto-draft') {
            return;
        }

        $eventKey = "save_post_{$post_id}_{$post->post_modified}";
        if ($this->isDuplicate($eventKey)) {
            return;
        }

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) {
            return;
        }

        $typeLabel = ucwords(str_replace(['_', '-'], ' ', $post->post_type));
        $actionVerb = $update ? 'Updated' : 'Created';
        $title = $post->post_title ? $post->post_title : "ID #{$post_id}";
        $permalink = get_permalink($post_id) ?: home_url("/?p={$post_id}");
        $adminEditUrl = admin_url("post.php?post={$post_id}&action=edit");

        $payload = [
            'event_type'  => 'post_saved',
            'type'        => 'auto_log',
            'priority'    => 'low',
            'title'       => "[Auto Log] {$typeLabel} {$actionVerb}: {$title}",
            'description' => "{$typeLabel} '{$title}' was {$actionVerb} by {$userContext['user_name']} ({$userContext['user_email']}). Status: {$post->post_status}.",
            'source_url'  => $permalink,
            'payload_data' => array_merge($userContext, [
                'post_id'        => $post_id,
                'post_type'      => $post->post_type,
                'post_status'    => $post->post_status,
                'admin_edit_url' => $adminEditUrl,
                'modified_date'  => $post->post_modified,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered on post status transitions (e.g. Draft -> Publish).
     */
    public function on_post_status_change(string $new_status, string $old_status, WP_Post $post): void {
        if (!$this->isValidHumanAction()) {
            return;
        }

        if ($new_status === $old_status || wp_is_post_revision($post->ID) || $new_status === 'auto-draft' || $old_status === 'auto-draft' || $old_status === 'new') {
            return;
        }

        if (in_array($post->post_type, ['revision', 'nav_menu_item'], true)) {
            return;
        }

        // Only log meaningful transitions (publish, trash, draft)
        if ($new_status !== 'publish' && $new_status !== 'draft' && $new_status !== 'trash') {
            return;
        }

        $eventKey = "status_change_{$post->ID}_{$old_status}_{$new_status}";
        if ($this->isDuplicate($eventKey)) {
            return;
        }

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) {
            return;
        }

        $typeLabel = ucwords(str_replace(['_', '-'], ' ', $post->post_type));
        $title = $post->post_title ? $post->post_title : "ID #{$post->ID}";
        $permalink = get_permalink($post->ID) ?: home_url("/?p={$post->ID}");

        $priority = ($new_status === 'publish') ? 'medium' : 'low';

        $payload = [
            'event_type'  => 'post_status_changed',
            'type'        => 'auto_log',
            'priority'    => $priority,
            'title'       => "[Auto Log] {$typeLabel} Status Changed: {$title} ({$old_status} &rarr; {$new_status})",
            'description' => "Status transitioned from '{$old_status}' to '{$new_status}' by {$userContext['user_name']}.",
            'source_url'  => $permalink,
            'payload_data' => array_merge($userContext, [
                'post_id'    => $post->ID,
                'post_type'  => $post->post_type,
                'old_status' => $old_status,
                'new_status' => $new_status,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered when a post is sent to trash.
     */
    public function on_trash_post(int $post_id): void {
        if (!$this->isValidHumanAction()) return;
        $post = get_post($post_id);
        if (!$post || wp_is_post_revision($post_id)) return;

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) return;

        $typeLabel = ucwords(str_replace(['_', '-'], ' ', $post->post_type));
        $title = $post->post_title ?: "ID #{$post_id}";

        $payload = [
            'event_type'  => 'post_trashed',
            'type'        => 'auto_log',
            'priority'    => 'medium',
            'title'       => "[Auto Log] {$typeLabel} Moved to Trash: {$title}",
            'description' => "{$typeLabel} '{$title}' (ID #{$post_id}) was sent to trash by {$userContext['user_name']}.",
            'source_url'  => admin_url("edit.php?post_type={$post->post_type}&post_status=trash"),
            'payload_data' => array_merge($userContext, [
                'post_id'   => $post_id,
                'post_type' => $post->post_type,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered when a post is restored from trash.
     */
    public function on_untrash_post(int $post_id): void {
        if (!$this->isValidHumanAction()) return;
        $post = get_post($post_id);
        if (!$post) return;

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) return;

        $typeLabel = ucwords(str_replace(['_', '-'], ' ', $post->post_type));
        $title = $post->post_title ?: "ID #{$post_id}";

        $payload = [
            'event_type'  => 'post_restored',
            'type'        => 'auto_log',
            'priority'    => 'low',
            'title'       => "[Auto Log] {$typeLabel} Restored from Trash: {$title}",
            'description' => "{$typeLabel} '{$title}' was restored by {$userContext['user_name']}.",
            'source_url'  => get_permalink($post_id),
            'payload_data' => array_merge($userContext, [
                'post_id'   => $post_id,
                'post_type' => $post->post_type,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered when navigation menus or links are edited.
     */
    public function on_nav_menu_updated(int $menu_id, array $menu_data = []): void {
        if (!$this->isValidHumanAction()) return;
        $term = get_term($menu_id, 'nav_menu');
        $menuName = $term ? $term->name : "Menu #{$menu_id}";
        $userContext = $this->getCurrentUserContext();
        if (!$userContext) return;

        $payload = [
            'event_type'  => 'menu_updated',
            'type'        => 'auto_log',
            'priority'    => 'medium',
            'title'       => "[Auto Log] Navigation Menu Updated: {$menuName}",
            'description' => "Website navigation structure / links modified in '{$menuName}' by {$userContext['user_name']}.",
            'source_url'  => admin_url("nav-menus.php?action=edit&menu={$menu_id}"),
            'payload_data' => array_merge($userContext, [
                'menu_id'   => $menu_id,
                'menu_name' => $menuName,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered when taxonomy terms (Categories, Tags, Locations) are modified.
     */
    public function on_term_created(int $term_id, int $tt_id, string $taxonomy): void {
        $this->handle_term_event($term_id, $taxonomy, 'Created');
    }

    public function on_term_edited(int $term_id, int $tt_id, string $taxonomy): void {
        $this->handle_term_event($term_id, $taxonomy, 'Updated');
    }

    private function handle_term_event(int $term_id, string $taxonomy, string $action): void {
        if (!$this->isValidHumanAction()) return;
        $term = get_term($term_id, $taxonomy);
        if (!$term || is_wp_error($term)) return;

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) return;

        $termLink = get_term_link($term, $taxonomy);
        $sourceUrl = !is_wp_error($termLink) ? $termLink : admin_url("term.php?taxonomy={$taxonomy}&tag_ID={$term_id}");

        $payload = [
            'event_type'  => 'taxonomy_updated',
            'type'        => 'auto_log',
            'priority'    => 'low',
            'title'       => "[Auto Log] {$taxonomy} {$action}: {$term->name}",
            'description' => "Taxonomy term '{$term->name}' in {$taxonomy} was {$action} by {$userContext['user_name']}.",
            'source_url'  => $sourceUrl,
            'payload_data' => array_merge($userContext, [
                'term_id'   => $term_id,
                'term_name' => $term->name,
                'taxonomy'  => $taxonomy,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered on media upload.
     */
    public function on_attachment_added(int $post_id): void {
        if (!$this->isValidHumanAction()) return;
        $post = get_post($post_id);
        if (!$post) return;

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) return;

        $payload = [
            'event_type'  => 'media_uploaded',
            'type'        => 'auto_log',
            'priority'    => 'low',
            'title'       => "[Auto Log] Media Uploaded: " . ($post->post_title ?: basename(get_attached_file($post_id))),
            'description' => "New media file added to library by {$userContext['user_name']}.",
            'source_url'  => wp_get_attachment_url($post_id) ?: admin_url("upload.php"),
            'payload_data' => array_merge($userContext, [
                'attachment_id' => $post_id,
                'mime_type'     => $post->post_mime_type,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered on Elementor editor save.
     */
    public function on_elementor_saved(int $post_id, $editor_data): void {
        if (!$this->isValidHumanAction()) return;
        $post = get_post($post_id);
        if (!$post) return;

        $eventKey = "elementor_save_{$post_id}";
        if ($this->isDuplicate($eventKey)) return;

        $userContext = $this->getCurrentUserContext();
        if (!$userContext) return;

        $payload = [
            'event_type'  => 'elementor_page_saved',
            'type'        => 'auto_log',
            'priority'    => 'low',
            'title'       => "[Auto Log] Elementor Page Saved: " . ($post->post_title ?: "Page #{$post_id}"),
            'description' => "Visual layout & content updated with Elementor by {$userContext['user_name']}.",
            'source_url'  => get_permalink($post_id) ?: home_url("/?p={$post_id}"),
            'payload_data' => array_merge($userContext, [
                'post_id'   => $post_id,
                'post_type' => $post->post_type,
            ]),
        ];

        $this->dispatcher->dispatch($payload);
    }

    /**
     * Triggered when a WordPress user is registered or profile updated.
     */
    public function on_user_updated(int $user_id): void {
        $user = get_userdata($user_id);
        if (!$user) return;

        $roles = (array) $user->roles;
        $roleLabel = !empty($roles) ? reset($roles) : 'team_member';

        $payload = [
            'users' => [
                [
                    'name'   => $user->display_name ?: $user->user_login,
                    'email'  => $user->user_email,
                    'role'   => $roleLabel,
                    'avatar' => get_avatar_url($user_id, ['size' => 96]),
                ]
            ]
        ];

        // Non-blocking sync
        $apiUrl = get_option(TaskPulse_Dispatcher::OPTION_API_URL, 'https://crm.example.com/api/v1');
        if (!empty($apiUrl)) {
            $endpoint = rtrim($apiUrl, '/') . '/sync/wordpress-users';
            wp_remote_post($endpoint, [
                'body'        => wp_json_encode($payload),
                'headers'     => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
                'blocking'    => false,
                'timeout'     => 2,
                'sslverify'   => false,
            ]);
        }
    }
}
