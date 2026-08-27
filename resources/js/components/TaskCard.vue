<template>
  <div
    class="bg-white rounded-xl p-4 transition-all duration-200 border relative group cursor-grab active:cursor-grabbing hover:border-slate-300 hover:shadow-card-hover shadow-corporate-sm"
    :class="[
      task.priority === 'critical' && task.status !== 'done' ? 'border-red-300 ring-1 ring-red-400/50 critical-glow' : 'border-slate-200',
      task.status === 'done' ? 'bg-slate-50/70 opacity-90' : 'bg-white'
    ]"
    draggable="true"
    @dragstart="onDragStart"
  >
    <!-- Card Header: Badges -->
    <div class="flex items-center justify-between gap-2 mb-2.5">
      <!-- Type Badge -->
      <div class="flex items-center gap-1.5">
        <span
          v-if="task.type === 'error'"
          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-red-50 text-red-700 border border-red-200"
        >
          <svg class="w-3 h-3 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          Error Log
        </span>
        <span
          v-else-if="task.type === 'auto_log'"
          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
        >
          <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Auto Log
        </span>
        <span
          v-else
          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200"
        >
          <svg class="w-3 h-3 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
          Manual
        </span>
      </div>

      <!-- Priority Badge -->
      <span
        class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider"
        :class="{
          'bg-red-100 text-red-800 border border-red-200': task.priority === 'critical',
          'bg-amber-100 text-amber-800 border border-amber-200': task.priority === 'high',
          'bg-blue-100 text-blue-800 border border-blue-200': task.priority === 'medium',
          'bg-slate-100 text-slate-700 border border-slate-200': task.priority === 'low'
        }"
      >
        {{ task.priority }}
      </span>
    </div>

    <!-- Title -->
    <h4 class="text-sm font-semibold text-taskpulse-navy group-hover:text-taskpulse-blue transition-colors line-clamp-2 mb-1.5 leading-snug">
      {{ task.title }}
    </h4>

    <!-- Description -->
    <p v-if="task.description" class="text-xs text-taskpulse-muted line-clamp-2 mb-3 leading-relaxed">
      {{ task.description }}
    </p>

    <!-- Source URL Link (if available) -->
    <div v-if="task.url" class="mb-3">
      <a
        :href="task.url"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 hover:text-taskpulse-blue transition-colors truncate max-w-full bg-slate-50 hover:bg-slate-100 px-2.5 py-1 rounded-md border border-slate-200"
        @click.stop
      >
        <svg class="w-3 h-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
        </svg>
        <span class="truncate font-mono">{{ cleanUrl(task.url) }}</span>
      </a>
    </div>

    <!-- Error Trace Trigger Button (if error) -->
    <div v-if="task.error_trace" class="mb-3">
      <button
        type="button"
        @click.stop="$emit('inspect-error', task)"
        class="w-full flex items-center justify-center gap-1.5 px-2.5 py-1.5 bg-red-50 hover:bg-red-100/80 border border-red-200 hover:border-red-300 text-red-700 rounded-lg text-xs font-semibold transition-all shadow-sm"
      >
        <svg class="w-3.5 h-3.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
        </svg>
        <span>Inspect Stack Trace (JSON)</span>
      </button>
    </div>

    <!-- Card Footer: Assignee & Time -->
    <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-xs">
      <!-- Assignee Selector -->
      <div class="relative" @click.stop>
        <div class="flex items-center gap-1.5">
          <img
            v-if="assignedUser"
            :src="assignedUser.avatar"
            :alt="assignedUser.name"
            class="w-6 h-6 rounded-full object-cover ring-1 ring-slate-200"
          />
          <div v-else class="w-6 h-6 rounded-full bg-slate-100 border border-slate-300 flex items-center justify-center text-[10px] text-slate-500 font-bold">
            ?
          </div>

          <select
            :value="task.assigned_to ? String(task.assigned_to) : ''"
            @change="handleAssigneeChange($event.target.value)"
            class="bg-transparent text-xs font-medium text-slate-700 hover:text-taskpulse-navy cursor-pointer focus:outline-none border-none py-0 pl-0 pr-4"
          >
            <option value="" class="bg-white text-slate-500">Unassigned</option>
            <option
              v-for="user in users"
              :key="user.id"
              :value="String(user.id)"
              class="bg-white text-slate-800"
            >
              {{ user.name }}
            </option>
            <!-- Fallback option if assignee exists on task but not yet in users list -->
            <option
              v-if="task.assignee && !users.some(u => Number(u.id) === Number(task.assignee.id))"
              :key="task.assignee.id"
              :value="String(task.assignee.id)"
              class="bg-white text-slate-800"
            >
              {{ task.assignee.name }}
            </option>
          </select>
        </div>
      </div>

      <!-- Quick Move / Delete Actions -->
      <div class="flex items-center gap-1">
        <span class="text-[11px] text-slate-400 font-mono">
          {{ formatTime(task.created_at) }}
        </span>
        
        <button
          type="button"
          @click.stop="$emit('delete-task', task.id)"
          class="opacity-0 group-hover:opacity-100 p-1 text-slate-400 hover:text-red-600 transition-all rounded hover:bg-slate-100"
          title="Delete Task"
        >
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  task: {
    type: Object,
    required: true
  },
  users: {
    type: Array,
    default: () => []
  }
});

const emit = defineEmits(['drag-start', 'assign-user', 'inspect-error', 'delete-task']);

const assignedUser = computed(() => {
  const targetId = props.task.assigned_to ? Number(props.task.assigned_to) : (props.task.assignee ? Number(props.task.assignee.id) : null);
  if (!targetId) return null;

  if (props.users && props.users.length > 0) {
    const found = props.users.find(u => Number(u.id) === targetId);
    if (found) return found;
  }
  return props.task.assignee || null;
});

const cleanUrl = (url) => {
  if (!url) return '';
  try {
    const parsed = new URL(url);
    return parsed.pathname || url;
  } catch (e) {
    return url.replace(/^https?:\/\/[^\/]+/, '') || url;
  }
};

const formatTime = (dateString) => {
  if (!dateString) return '';
  const date = new Date(dateString);
  const now = new Date();
  const diffMs = now - date;
  const diffMins = Math.floor(diffMs / (1000 * 60));
  const diffHours = Math.floor(diffMs / (1000 * 60 * 60));

  if (diffMins < 1) return 'just now';
  if (diffMins < 60) return `${diffMins}m ago`;
  if (diffHours < 24) return `${diffHours}h ago`;
  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
};

const onDragStart = (event) => {
  event.dataTransfer.setData('taskId', props.task.id.toString());
  emit('drag-start', props.task);
};

const handleAssigneeChange = (userId) => {
  const parsedId = (userId && userId !== 'unassigned') ? Number(userId) : null;
  emit('assign-user', {
    taskId: props.task.id,
    userId: parsedId
  });
};
</script>
