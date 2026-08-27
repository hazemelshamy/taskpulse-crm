<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Header -->
      <div class="flex items-center justify-between p-5 bg-slate-50 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-emerald-100 border border-emerald-200 flex items-center justify-center text-emerald-700">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
          </div>
          <div>
            <h3 class="text-base font-bold text-taskpulse-navy">WordPress Webhook Simulator</h3>
            <p class="text-xs text-taskpulse-muted">Simulate incoming non-blocking events from the TaskPulse WP Plugin</p>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg transition-colors"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Body -->
      <div class="p-6 overflow-y-auto space-y-4 text-sm bg-white">
        <!-- Preset Selector -->
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">
            Select Preset Event Payload
          </label>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
            <button
              v-for="(preset, key) in presets"
              :key="key"
              type="button"
              @click="loadPreset(key)"
              class="text-left p-3 rounded-xl border transition-all text-xs flex flex-col justify-between"
              :class="selectedPresetKey === key ? 'bg-blue-50/80 border-taskpulse-blue ring-1 ring-taskpulse-blue/30 text-taskpulse-navy' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-slate-300'"
            >
              <div class="flex items-center justify-between gap-1 mb-1">
                <span class="font-bold">{{ preset.name }}</span>
                <span
                  class="px-1.5 py-0.5 rounded text-[10px] uppercase font-bold"
                  :class="preset.payload.type === 'error' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700'"
                >
                  {{ preset.payload.type === 'error' ? 'Error' : 'Auto Log' }}
                </span>
              </div>
              <p class="text-[11px] text-slate-500 line-clamp-1">{{ preset.desc }}</p>
            </button>
          </div>
        </div>

        <!-- Payload JSON Editor -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="text-xs font-semibold uppercase tracking-wider text-slate-700">
              Webhook HTTP Request Body (JSON)
            </label>
            <span class="text-[11px] text-slate-500 font-mono">POST /api/v1/webhooks/wordpress</span>
          </div>
          <textarea
            v-model="rawPayload"
            rows="10"
            class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3.5 text-xs font-mono text-emerald-300 focus:outline-none focus:border-taskpulse-blue leading-relaxed"
          ></textarea>
        </div>

        <!-- Dispatch Status / Log -->
        <div v-if="dispatchResult" class="p-3.5 rounded-xl text-xs font-mono" :class="dispatchResult.success ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800'">
          <strong>{{ dispatchResult.success ? '✅ Webhook Ingested by Backend (201 Created)' : '❌ Webhook Ingestion Failed' }}</strong>
          <pre class="mt-1 text-[11px] overflow-x-auto">{{ JSON.stringify(dispatchResult.data, null, 2) }}</pre>
        </div>
      </div>

      <!-- Footer -->
      <div class="flex items-center justify-between p-4 bg-slate-50 border-t border-slate-200">
        <div class="text-xs text-slate-500 font-mono">
          Header: <code>Content-Type: application/json</code>
        </div>
        <div class="flex items-center gap-3">
          <button
            type="button"
            @click="$emit('close')"
            class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold transition-colors"
          >
            Close
          </button>
          <button
            type="button"
            @click="dispatchWebhook"
            :disabled="isDispatching"
            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-1.5"
          >
            <svg v-if="!isDispatching" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
            </svg>
            <svg v-else class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span>{{ isDispatching ? 'Dispatching...' : 'Send Webhook Payload' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const props = defineProps({
  show: Boolean
});

const emit = defineEmits(['close', 'webhook-ingested']);

const isDispatching = ref(false);

const presets = {
  property_price: {
    name: 'Property Price Modification',
    desc: 'Normal website event -> automatically logged as Done task for analytical archiving.',
    payload: {
      event_type: 'price_changed',
      type: 'auto_log',
      priority: 'medium',
      title: '[Auto Log] Price Modified: SODIC Villette Twinhouse #42',
      description: 'Property listing price changed from 14,500,000 to 13,800,000 EGP.',
      source_url: 'https://example.com/properties/villette-twinhouse-42',
      source: 'wp_web',
      payload_data: {
        property_id: 842,
        old_price: 14500000,
        new_price: 13800000,
        currency: 'EGP',
        modified_by: 'Broker Admin'
      }
    }
  },
  uncaught_exception: {
    name: 'Uncaught PHP TypeError in Villa Loop',
    desc: 'Website exception -> creates Critical priority task in To Do column with stack trace.',
    payload: {
      event_type: 'uncaught_exception',
      type: 'error',
      priority: 'critical',
      title: '[Error] TypeError: Return value must be of type array, null returned',
      description: 'Uncaught TypeError in /wp-content/plugins/sample-ecommerce/includes/class-property-sync.php:124',
      source_url: 'https://example.com/compounds/swan-lake-residences',
      source: 'wp_web',
      error_trace: {
        exception_class: 'TypeError',
        message: 'Return value must be of type array, null returned in class-property-sync.php:124',
        file: '/wp-content/plugins/sample-ecommerce/includes/class-property-sync.php',
        line: 124,
        trace: [
          '#0 /wp-content/plugins/sample-ecommerce/templates/compound-view.php(58): TaskPulse_Sync->get_unit_matrix()',
          '#1 /wp-includes/template-loader.php(106): include()',
          '#2 /wp-blog-header.php(19): require_once()',
          '#3 /index.php(17): require()'
        ]
      },
      payload_data: {
        compound_slug: 'swan-lake-residences',
        user_ip: '156.198.42.11'
      }
    }
  },
  db_timeout: {
    name: 'Database Connection Timeout',
    desc: 'High severity exception on booking form -> creates High priority task in To Do.',
    payload: {
      event_type: 'database_timeout',
      type: 'error',
      priority: 'high',
      title: '[Error] Database Connection Timeout during Unit Reservation',
      description: 'SQLSTATE[HY000] [2002] Operation timed out while locking unit row #918.',
      source_url: 'https://example.com/reservation/unit-918',
      source: 'wp_web',
      error_trace: {
        exception_class: 'PDOException',
        message: 'SQLSTATE[HY000] [2002] Operation timed out after 4000ms',
        file: '/wp-content/plugins/sample-booking/includes/booking-controller.php',
        line: 205
      },
      payload_data: {
        unit_id: 918,
        customer_email: 'client@example.com'
      }
    }
  },
  new_listing: {
    name: 'New Luxury Penthouse Published',
    desc: 'Operational log -> automatically logged as Done task.',
    payload: {
      event_type: 'property_published',
      type: 'auto_log',
      priority: 'low',
      title: '[Auto Log] New Listing Published: Marassi Sky Penthouse #P-02',
      description: 'New luxury property listing published live on the website.',
      source_url: 'https://example.com/properties/marassi-sky-penthouse-p02',
      source: 'wp_web',
      payload_data: {
        property_id: 1198,
        bedrooms: 4,
        area_sqm: 450,
        price: 26000000
      }
    }
  }
};

const selectedPresetKey = ref('uncaught_exception');
const rawPayload = ref(JSON.stringify(presets.uncaught_exception.payload, null, 2));
const dispatchResult = ref(null);

const loadPreset = (key) => {
  selectedPresetKey.value = key;
  rawPayload.value = JSON.stringify(presets[key].payload, null, 2);
  dispatchResult.value = null;
};

const dispatchWebhook = async () => {
  isDispatching.value = true;
  dispatchResult.value = null;
  try {
    const parsed = JSON.parse(rawPayload.value);

    // Call live backend endpoint
    const res = await fetch('/api/v1/webhooks/wordpress', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(parsed)
    });

    const data = await res.json();

    if (res.ok) {
      dispatchResult.value = {
        success: true,
        data: data
      };
      emit('webhook-ingested', data.task || null);
    } else {
      dispatchResult.value = {
        success: false,
        data: data
      };
    }
  } catch (err) {
    dispatchResult.value = {
      success: false,
      data: {
        status: 'error',
        message: 'Request Exception: ' + err.message
      }
    };
  } finally {
    isDispatching.value = false;
  }
};
</script>
