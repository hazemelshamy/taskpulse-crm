<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
      <!-- Header -->
      <div class="flex items-center justify-between p-5 bg-slate-50 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-blue-100 border border-blue-200 flex items-center justify-center text-taskpulse-blue">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
          </div>
          <h3 class="text-base font-bold text-taskpulse-navy">Create New CRM Task</h3>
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

      <!-- Form -->
      <form @submit.prevent="handleSubmit" class="p-6 space-y-4 text-sm bg-white">
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
            Task Title <span class="text-red-500">*</span>
          </label>
          <input
            v-model="form.title"
            type="text"
            required
            placeholder="e.g. Fix property gallery pagination on mobile"
            class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-taskpulse-blue focus:ring-1 focus:ring-taskpulse-blue text-sm shadow-sm"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
            Description
          </label>
          <textarea
            v-model="form.description"
            rows="3"
            placeholder="Describe the issue, requirements, or steps to reproduce..."
            class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-taskpulse-blue focus:ring-1 focus:ring-taskpulse-blue text-sm shadow-sm"
          ></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
              Status
            </label>
            <select
              v-model="form.status"
              class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-taskpulse-blue text-sm shadow-sm"
            >
              <option value="todo">To Do</option>
              <option value="in_progress">In Progress</option>
              <option value="done">Done</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
              Priority
            </label>
            <select
              v-model="form.priority"
              class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-taskpulse-blue text-sm shadow-sm"
            >
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="critical">Critical</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
              Type
            </label>
            <select
              v-model="form.type"
              class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-taskpulse-blue text-sm shadow-sm"
            >
              <option value="manual">Manual Task</option>
              <option value="auto_log">Auto Log</option>
              <option value="error">Error Log</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
              Assignee
            </label>
            <select
              v-model="form.assigned_to"
              class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-taskpulse-blue text-sm shadow-sm"
            >
              <option :value="null">Unassigned</option>
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.name }} ({{ user.role }})
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
              Related URL
            </label>
            <input
              v-model="form.url"
              type="url"
              placeholder="https://example.com/items/..."
              class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-taskpulse-blue text-sm font-mono shadow-sm"
            />
          </div>
        </div>

        <!-- Footer -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
          <button
            type="button"
            @click="$emit('close')"
            class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold transition-colors"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="px-5 py-2 bg-taskpulse-blue hover:bg-taskpulse-blueHover text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-1.5"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Create Task
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';

const props = defineProps({
  show: Boolean,
  users: {
    type: Array,
    default: () => []
  },
  initialStatus: {
    type: String,
    default: 'todo'
  }
});

const emit = defineEmits(['close', 'create-task']);

const form = reactive({
  title: '',
  description: '',
  status: 'todo',
  priority: 'medium',
  type: 'manual',
  assigned_to: null,
  url: ''
});

watch(() => props.initialStatus, (newVal) => {
  if (newVal) form.status = newVal;
});

const handleSubmit = () => {
  if (!form.title.trim()) return;

  emit('create-task', {
    ...form,
    assigned_to: form.assigned_to ? Number(form.assigned_to) : null,
    created_at: new Date().toISOString()
  });

  // Reset form
  form.title = '';
  form.description = '';
  form.status = 'todo';
  form.priority = 'medium';
  form.type = 'manual';
  form.assigned_to = null;
  form.url = '';

  emit('close');
};
</script>
