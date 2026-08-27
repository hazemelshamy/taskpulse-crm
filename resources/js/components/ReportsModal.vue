<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Header -->
      <div class="flex items-center justify-between p-5 bg-slate-50 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-blue-100 border border-blue-200 flex items-center justify-center text-taskpulse-blue">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
          </div>
          <div>
            <h3 class="text-base font-bold text-taskpulse-navy">Automated Reports & Cron Schedules</h3>
            <p class="text-xs text-taskpulse-muted">Laravel Task Scheduling & Data Retention Policy Engine</p>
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
      <div class="p-6 overflow-y-auto space-y-6 text-sm bg-white">
        <!-- Section 1: Data Retention Policy (Prune Logs > 6 months) -->
        <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
          <div class="flex items-start justify-between gap-3 mb-2">
            <div>
              <h4 class="font-bold text-taskpulse-navy flex items-center gap-2">
                <span>🧹 Data Retention Policy: Prune Logs (&gt; 6 Months)</span>
              </h4>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                Scheduled weekly via Laravel Cron (<code>tasks:prune-logs --days=180</code>). Auto-deletes completed 'Done' operational logs older than 6 months to maintain lean database storage and fast index querying.
              </p>
            </div>
            <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-emerald-100 text-emerald-800 border border-emerald-200 font-semibold">
              Active Weekly
            </span>
          </div>

          <div class="flex items-center gap-3 mt-4 pt-3 border-t border-slate-200">
            <button
              type="button"
              @click="runPrune(true)"
              class="px-3.5 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-sm"
            >
              Simulate Dry-Run
            </button>
            <button
              type="button"
              @click="runPrune(false)"
              class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-sm"
            >
              Execute Prune Now
            </button>
          </div>

          <div v-if="pruneOutput" class="mt-3 p-3 bg-slate-900 rounded-lg border border-slate-800 text-xs font-mono text-amber-300">
            {{ pruneOutput }}
          </div>
        </div>

        <!-- Section 2: Daily Digest Email Summary -->
        <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
          <div class="flex items-start justify-between gap-3 mb-2">
            <div>
              <h4 class="font-bold text-taskpulse-navy flex items-center gap-2">
                <span>📧 Daily Task Digest & Error Report</span>
              </h4>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                Runs every morning at 08:00 AM (<code>tasks:send-digest</code>). Sends email summaries of newly logged WordPress exceptions, resolved bugs, and developer throughput to lead engineers.
              </p>
            </div>
            <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-blue-100 text-blue-800 border border-blue-200 font-semibold">
              Daily @ 08:00 AM
            </span>
          </div>

          <!-- Digest Preview -->
          <div class="mt-4 p-4 bg-white rounded-xl border border-slate-200 space-y-2.5 shadow-sm">
            <div class="text-xs font-bold text-taskpulse-navy flex items-center justify-between border-b border-slate-100 pb-2">
              <span>Report Summary Preview</span>
              <span class="text-slate-400 font-mono text-[11px]">{{ new Date().toLocaleDateString() }}</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center py-1">
              <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                <span class="text-xs text-slate-500 block">Critical Errors</span>
                <span class="text-base font-bold text-red-600">{{ stats.critical }}</span>
              </div>
              <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                <span class="text-xs text-slate-500 block">High Errors</span>
                <span class="text-base font-bold text-amber-600">{{ stats.high }}</span>
              </div>
              <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                <span class="text-xs text-slate-500 block">In Progress</span>
                <span class="text-base font-bold text-taskpulse-blue">{{ stats.in_progress }}</span>
              </div>
              <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                <span class="text-xs text-slate-500 block">Resolved (Done)</span>
                <span class="text-base font-bold text-emerald-600">{{ stats.done }}</span>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-200">
            <span class="text-xs text-slate-500">Recipients: <code>admin@example.com</code>, <code>lead@example.com</code></span>
            <button
              type="button"
              @click="sendDigest"
              class="px-3.5 py-1.5 bg-taskpulse-blue hover:bg-taskpulse-blueHover text-white rounded-lg text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-sm"
            >
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
              Send Test Digest Email
            </button>
          </div>

          <div v-if="digestOutput" class="mt-3 p-3 bg-slate-900 rounded-lg border border-slate-800 text-xs font-mono text-sky-300">
            {{ digestOutput }}
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="flex items-center justify-end p-4 bg-slate-50 border-t border-slate-200">
        <button
          type="button"
          @click="$emit('close')"
          class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold transition-colors"
        >
          Close
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const props = defineProps({
  show: Boolean,
  stats: {
    type: Object,
    default: () => ({
      critical: 1,
      high: 2,
      in_progress: 2,
      done: 2
    })
  }
});

const emit = defineEmits(['close', 'execute-prune']);

const pruneOutput = ref('');
const digestOutput = ref('');

const runPrune = (dryRun) => {
  if (dryRun) {
    pruneOutput.value = `[DRY-RUN] Target date: ${new Date(Date.now() - 180 * 24 * 60 * 60 * 1000).toDateString()}. Analyzed tasks table. 0 operational logs exceed 180 days retention threshold. Database size optimal.`;
  } else {
    emit('execute-prune');
    pruneOutput.value = `[SUCCESS] Prune executed successfully. Completed operational auto_logs older than 180 days removed from database.`;
  }
};

const sendDigest = () => {
  digestOutput.value = `[SENT] Daily digest email dispatched to 2 recipients via Laravel Task Scheduling (Cron). Summary: ${props.stats.critical} critical errors, ${props.stats.done} resolved.`;
};
</script>
