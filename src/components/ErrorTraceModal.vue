<template>
  <div v-if="task" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white w-full max-w-3xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Modal Header -->
      <div class="flex items-center justify-between p-5 bg-gradient-to-r from-red-50 to-slate-50 border-b border-red-100">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-red-100 border border-red-200 flex items-center justify-center text-red-600 shadow-sm">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-red-100 text-red-800 border border-red-200">
                {{ task.priority }} Priority Exception
              </span>
              <span class="text-xs text-slate-500 font-mono">Task #{{ task.id }}</span>
            </div>
            <h3 class="text-base font-bold text-taskpulse-navy mt-0.5 line-clamp-1">
              {{ task.title }}
            </h3>
          </div>
        </div>

        <button
          type="button"
          @click="$emit('close')"
          class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Modal Body -->
      <div class="flex-1 p-6 overflow-y-auto space-y-5 text-sm bg-white">
        <!-- Error Highlights Card -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
          <div>
            <label class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Exception Class</label>
            <p class="text-sm font-mono text-red-700 font-bold mt-1">
              {{ task.error_trace?.exception_class || 'PHP Runtime Error' }}
            </p>
          </div>

          <div>
            <label class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Source Origin URL</label>
            <div class="mt-1">
              <a
                v-if="task.url"
                :href="task.url"
                target="_blank"
                rel="noopener noreferrer"
                class="text-xs text-taskpulse-blue hover:underline flex items-center gap-1 truncate font-mono"
              >
                <span class="truncate">{{ task.url }}</span>
                <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
              </a>
              <span v-else class="text-xs text-slate-400">Not specified</span>
            </div>
          </div>

          <div class="md:col-span-2">
            <label class="text-xs text-slate-500 font-semibold uppercase tracking-wider">File & Line Location</label>
            <p class="text-xs font-mono text-slate-800 mt-1 bg-white px-3 py-2 rounded border border-slate-200 shadow-sm">
              {{ task.error_trace?.file || 'N/A' }} : <strong class="text-red-600 font-bold">{{ task.error_trace?.line || 'N/A' }}</strong>
            </p>
          </div>
        </div>

        <!-- Exception Message -->
        <div>
          <label class="text-xs text-slate-500 font-semibold uppercase tracking-wider block mb-1.5">Error Message</label>
          <div class="bg-red-50 border border-red-200 text-red-900 p-3.5 rounded-xl font-mono text-xs leading-relaxed break-words font-medium">
            {{ task.error_trace?.message || task.description }}
          </div>
        </div>

        <!-- Stack Trace Viewer (Crisp dark viewer for code clarity) -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Stack Trace</label>
            <button
              type="button"
              @click="copyToClipboard(formattedTraceText)"
              class="text-xs text-slate-600 hover:text-taskpulse-blue flex items-center gap-1 font-mono transition-colors font-semibold"
            >
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
              </svg>
              <span>{{ copyStatusText }}</span>
            </button>
          </div>
          <pre class="bg-slate-900 p-4 rounded-xl border border-slate-800 text-xs font-mono text-slate-200 overflow-x-auto max-h-60 leading-relaxed">{{ formattedTraceText }}</pre>
        </div>

        <!-- Raw JSON Payload Data -->
        <div v-if="task.payload_data">
          <label class="text-xs text-slate-500 font-semibold uppercase tracking-wider block mb-1.5">Contextual Webhook Payload</label>
          <pre class="bg-slate-900 p-3.5 rounded-xl border border-slate-800 text-xs font-mono text-emerald-300 overflow-x-auto">{{ JSON.stringify(task.payload_data, null, 2) }}</pre>
        </div>
      </div>

      <!-- Modal Footer Actions -->
      <div class="flex items-center justify-between p-4 bg-slate-50 border-t border-slate-200">
        <div class="flex items-center gap-2">
          <span class="text-xs text-slate-500 font-medium">Current Status:</span>
          <span class="px-2 py-0.5 rounded text-xs font-bold uppercase tracking-wider bg-slate-200 text-slate-800">
            {{ task.status.replace('_', ' ') }}
          </span>
        </div>

        <div class="flex items-center gap-3">
          <button
            v-if="task.status !== 'done'"
            type="button"
            @click="markResolved"
            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition-colors flex items-center gap-1.5"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            Mark as Resolved (Done)
          </button>
          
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
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  task: {
    type: Object,
    default: null
  }
});

const emit = defineEmits(['close', 'resolve-task']);

const copyStatusText = ref('Copy Trace');

const formattedTraceText = computed(() => {
  if (!props.task || !props.task.error_trace) return 'No stack trace provided.';
  const trace = props.task.error_trace.trace;
  if (Array.isArray(trace)) {
    return trace.join('\n');
  }
  if (typeof trace === 'string') {
    return trace;
  }
  return JSON.stringify(props.task.error_trace, null, 2);
});

const copyToClipboard = async (text) => {
  try {
    await navigator.clipboard.writeText(text);
    copyStatusText.value = 'Copied!';
    setTimeout(() => {
      copyStatusText.value = 'Copy Trace';
    }, 2000);
  } catch (err) {
    copyStatusText.value = 'Failed to copy';
  }
};

const markResolved = () => {
  emit('resolve-task', props.task.id);
  emit('close');
};
</script>
