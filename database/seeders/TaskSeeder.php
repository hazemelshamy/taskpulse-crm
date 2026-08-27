<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Team Users
        $lead = User::firstOrCreate(
            ['email' => 'alex@example.com'],
            [
                'name' => 'Alex Morgan',
                'password' => Hash::make('password123'),
                'role' => 'lead_developer',
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80',
            ]
        );

        $dev1 = User::firstOrCreate(
            ['email' => 'sam.dev@example.com'],
            [
                'name' => 'Sam Taylor',
                'password' => Hash::make('password123'),
                'role' => 'developer',
                'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&auto=format&fit=crop&q=80',
            ]
        );

        $dev2 = User::firstOrCreate(
            ['email' => 'sara.tech@example.com'],
            [
                'name' => 'Sara Jenkins',
                'password' => Hash::make('password123'),
                'role' => 'developer',
                'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=150&auto=format&fit=crop&q=80',
            ]
        );

        // 2. Seed Tasks: To Do, In Progress, and Done
        $tasksData = [
            [
                'title' => '[Error] Uncaught TypeError: Cannot read property "price" of undefined in PropertyFilter.php',
                'description' => 'Uncaught TypeError in /wp-content/plugins/sample-ecommerce/templates/single-item.php:42 on line 88.',
                'status' => Task::STATUS_TODO,
                'priority' => Task::PRIORITY_CRITICAL,
                'type' => Task::TYPE_ERROR,
                'url' => 'https://example.com/properties/palm-hills-villa-402',
                'source' => 'wp_web',
                'error_trace' => [
                    'exception_class' => 'TypeError',
                    'message' => 'Cannot read property "price" of undefined in single-property.php:42',
                    'file' => '/wp-content/plugins/sample-ecommerce/templates/single-item.php',
                    'line' => 42,
                    'trace' => [
                        '#0 /wp-content/themes/custom-theme/functions.php(120): render_property_details()',
                        '#1 /wp-includes/template-loader.php(106): include()',
                        '#2 /wp-blog-header.php(19): require_once()',
                        '#3 /index.php(17): require()'
                    ]
                ],
                'payload_data' => [
                    'property_id' => 402,
                    'user_ip' => '197.34.12.89',
                    'http_user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                ],
                'assigned_to' => null,
                'created_by' => null,
            ],
            [
                'title' => '[Error] MySQL Connection Timeout during Lead Form Submission',
                'description' => 'SQLSTATE[HY000] [2002] Connection timed out when attempting to store property inquiry lead.',
                'status' => Task::STATUS_TODO,
                'priority' => Task::PRIORITY_HIGH,
                'type' => Task::TYPE_ERROR,
                'url' => 'https://example.com/contact-sales',
                'error_trace' => [
                    'exception_class' => 'PDOException',
                    'message' => 'SQLSTATE[HY000] [2002] Connection timed out after 3000ms',
                    'file' => '/wp-content/plugins/wp-task-logger/includes/lead-handler.php',
                    'line' => 114,
                    'trace' => [
                        '#0 [internal function]: PDO->__construct()',
                        '#1 /wp-content/plugins/wp-task-logger/includes/lead-handler.php(114): wpdb->query()',
                        '#2 /wp-includes/class-wp-hook.php(324): taskpulse_handle_lead_ajax()'
                    ]
                ],
                'payload_data' => [
                    'form_id' => 'lead_contact_header',
                    'submitted_name' => 'Dr. Tarek Mostafa',
                ],
                'assigned_to' => null,
                'created_by' => null,
            ],
            [
                'title' => 'Optimize Image Lazy-loading on Luxury Villas Catalog',
                'description' => 'Refactor the WordPress media query script on the property archive page to serve modern WebP formats and defer offscreen thumbnails.',
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_MEDIUM,
                'type' => Task::TYPE_MANUAL,
                'url' => 'https://example.com/properties/luxury-villas',
                'source' => 'crm_manual',
                'error_trace' => null,
                'payload_data' => null,
                'assigned_to' => $dev1->id,
                'created_by' => $lead->id,
            ],
            [
                'title' => '[Error] 502 Bad Gateway on REST API endpoint /wp-json/taskpulse/v1/sync',
                'description' => 'Upstream cURL timeout when pulling dynamic unit availability from ERP.',
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_HIGH,
                'type' => Task::TYPE_ERROR,
                'url' => 'https://example.com/wp-json/taskpulse/v1/sync',
                'source' => 'wp_web',
                'error_trace' => [
                    'exception_class' => 'WP_Error',
                    'message' => 'cURL error 28: Operation timed out after 5001 milliseconds with 0 bytes received',
                    'file' => '/wp-includes/Requests/src/Transport/Curl.php',
                    'line' => 195,
                ],
                'payload_data' => ['endpoint' => '/wp-json/taskpulse/v1/sync', 'erp_host' => 'erp.example.internal'],
                'assigned_to' => $dev2->id,
                'created_by' => null,
            ],
            [
                'title' => '[Auto Log] Property Price Updated: Marassi Chalet #B-14',
                'description' => 'Automated event: Marassi Chalet #B-14 price updated from 8,900,000 EGP to 8,650,000 EGP by broker.',
                'status' => Task::STATUS_DONE,
                'priority' => Task::PRIORITY_LOW,
                'type' => Task::TYPE_AUTO_LOG,
                'url' => 'https://example.com/properties/marassi-chalet-b14',
                'source' => 'wp_web',
                'error_trace' => null,
                'payload_data' => [
                    'property_id' => 1092,
                    'old_price' => 8900000,
                    'new_price' => 8650000,
                    'currency' => 'EGP',
                    'updated_by_user_id' => 15,
                ],
                'assigned_to' => null,
                'created_by' => null,
                'resolved_at' => now()->subHours(4),
            ],
            [
                'title' => '[Auto Log] New Property Listing Published: New Cairo Twinhouse #T8',
                'description' => 'Automated log: New property listing approved and published live to website.',
                'status' => Task::STATUS_DONE,
                'priority' => Task::PRIORITY_LOW,
                'type' => Task::TYPE_AUTO_LOG,
                'url' => 'https://example.com/properties/new-cairo-twinhouse-t8',
                'source' => 'wp_web',
                'error_trace' => null,
                'payload_data' => [
                    'property_id' => 1104,
                    'area_sqm' => 320,
                    'compound' => 'Mivida',
                ],
                'assigned_to' => null,
                'created_by' => null,
                'resolved_at' => now()->subHours(2),
            ],
        ];

        foreach ($tasksData as $data) {
            Task::create($data);
        }
    }
}
