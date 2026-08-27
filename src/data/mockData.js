export const INITIAL_USERS = [
  {
    id: 1,
    name: 'Alex Morgan',
    email: 'alex@example.com',
    role: 'Lead Developer',
    avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80',
  },
  {
    id: 2,
    name: 'Ahmed Mansour',
    email: 'sam.dev@example.com',
    role: 'Senior Backend Engineer',
    avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&auto=format&fit=crop&q=80',
  },
  {
    id: 3,
    name: 'Sara Khalil',
    email: 'sara.tech@example.com',
    role: 'Full Stack Developer',
    avatar: 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=150&auto=format&fit=crop&q=80',
  },
  {
    id: 4,
    name: 'Omar Farouk',
    email: 'omar.qa@example.com',
    role: 'QA & WordPress Specialist',
    avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=150&auto=format&fit=crop&q=80',
  }
];

export const INITIAL_TASKS = [
  {
    id: 101,
    title: '[Error] Uncaught TypeError: Cannot read property "price" of undefined in single-property.php',
    description: 'Uncaught TypeError in /wp-content/plugins/sample-ecommerce/templates/single-property.php:42 on line 88.',
    status: 'todo',
    priority: 'critical',
    type: 'error',
    url: 'https://example.com/properties/palm-hills-villa-402',
    source: 'wp_web',
    error_trace: {
      exception_class: 'TypeError',
      message: 'Cannot read property "price" of undefined in single-property.php:42',
      file: '/wp-content/plugins/sample-ecommerce/templates/single-property.php',
      line: 42,
      trace: [
        '#0 /wp-content/themes/custom-theme/functions.php(120): render_property_details()',
        '#1 /wp-includes/template-loader.php(106): include()',
        '#2 /wp-blog-header.php(19): require_once()',
        '#3 /index.php(17): require()'
      ]
    },
    payload_data: {
      property_id: 402,
      user_ip: '197.34.12.89',
      http_user_agent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)'
    },
    assigned_to: null,
    created_at: new Date(Date.now() - 1000 * 60 * 35).toISOString(), // 35 mins ago
  },
  {
    id: 102,
    title: '[Error] MySQL Connection Timeout during Lead Form Submission',
    description: 'SQLSTATE[HY000] [2002] Connection timed out when attempting to store property inquiry lead.',
    status: 'todo',
    priority: 'high',
    type: 'error',
    url: 'https://example.com/contact-sales',
    source: 'wp_web',
    error_trace: {
      exception_class: 'PDOException',
      message: 'SQLSTATE[HY000] [2002] Connection timed out after 3000ms',
      file: '/wp-content/plugins/wp-task-logger/includes/lead-handler.php',
      line: 114,
      trace: [
        '#0 [internal function]: PDO->__construct()',
        '#1 /wp-content/plugins/wp-task-logger/includes/lead-handler.php(114): wpdb->query()',
        '#2 /wp-includes/class-wp-hook.php(324): taskpulse_handle_lead_ajax()'
      ]
    },
    payload_data: {
      form_id: 'lead_contact_header',
      submitted_name: 'Dr. Tarek Mostafa'
    },
    assigned_to: null,
    created_at: new Date(Date.now() - 1000 * 60 * 90).toISOString(), // 1.5 hrs ago
  },
  {
    id: 103,
    title: 'Optimize Image Lazy-loading on Luxury Villas Catalog',
    description: 'Refactor the WordPress media query script on the property archive page to serve modern WebP formats and defer offscreen thumbnails.',
    status: 'in_progress',
    priority: 'medium',
    type: 'manual',
    url: 'https://example.com/properties/luxury-villas',
    source: 'crm_manual',
    error_trace: null,
    payload_data: null,
    assigned_to: 2, // Ahmed Mansour
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 4).toISOString(),
  },
  {
    id: 104,
    title: '[Error] 502 Bad Gateway on REST API endpoint /wp-json/taskpulse/v1/sync',
    description: 'Upstream cURL timeout when pulling dynamic unit availability from ERP.',
    status: 'in_progress',
    priority: 'high',
    type: 'error',
    url: 'https://example.com/wp-json/taskpulse/v1/sync',
    source: 'wp_web',
    error_trace: {
      exception_class: 'WP_Error',
      message: 'cURL error 28: Operation timed out after 5001 milliseconds with 0 bytes received',
      file: '/wp-includes/Requests/src/Transport/Curl.php',
      line: 195,
      trace: [
        '#0 /wp-includes/Requests/src/Requests.php(469): WpOrg\\Requests\\Transport\\Curl->request()',
        '#1 /wp-includes/class-wp-http.php(395): WpOrg\\Requests\\Requests::request()',
        '#2 /wp-content/plugins/sample-erp/includes/sync.php(82): wp_remote_get()'
      ]
    },
    payload_data: {
      endpoint: '/wp-json/taskpulse/v1/sync',
      erp_host: 'erp.example.internal'
    },
    assigned_to: 3, // Sara Khalil
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 6).toISOString(),
  },
  {
    id: 105,
    title: '[Auto Log] Property Price Updated: Marassi Chalet #B-14',
    description: 'Automated event: Marassi Chalet #B-14 price updated from 8,900,000 EGP to 8,650,000 EGP by broker.',
    status: 'done',
    priority: 'low',
    type: 'auto_log',
    url: 'https://example.com/properties/marassi-chalet-b14',
    source: 'wp_web',
    error_trace: null,
    payload_data: {
      property_id: 1092,
      old_price: 8900000,
      new_price: 8650000,
      currency: 'EGP',
      updated_by_user_id: 15
    },
    assigned_to: null,
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 8).toISOString(),
    resolved_at: new Date(Date.now() - 1000 * 60 * 60 * 8).toISOString(),
  },
  {
    id: 106,
    title: '[Auto Log] New Property Listing Published: New Cairo Twinhouse #T8',
    description: 'Automated log: New property listing approved and published live to website.',
    status: 'done',
    priority: 'low',
    type: 'auto_log',
    url: 'https://example.com/properties/new-cairo-twinhouse-t8',
    source: 'wp_web',
    error_trace: null,
    payload_data: {
      property_id: 1104,
      area_sqm: 320,
      compound: 'Mivida'
    },
    assigned_to: null,
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 12).toISOString(),
    resolved_at: new Date(Date.now() - 1000 * 60 * 60 * 12).toISOString(),
  }
];
