<template>
  <div
    class="flex flex-col flex-1 min-w-[320px] max-w-md bg-slate-100/75 rounded-2xl border transition-all duration-200"
    :class="[
      isDraggingOver ? 'border-taskpulse-blue bg-blue-50/60 ring-2 ring-taskpulse-blue/30' : 'border-slate-200/80 shadow-corporate-sm'
    ]"
    @dragover.prevent="onDragOver"
    @dragleave="onDragLeave"
    @drop="onDrop"
  >
    <!-- Column Header -->
    <div class="flex items-center justify-between p-4 border-b border-slate-200/80 bg-white/70 rounded-t-2xl">
      <div class="flex items-center gap-2.5">
        <span
          class="w-3 h-3 rounded-full"
          :class="{
            'bg-amber-500 shadow-[0_0_6px_rgba(245,158,11,0.4)]': status === 'todo',
            'bg-taskpulse-blue shadow-[0_0_6px_rgba(0,115,225,0.4)]': status === 'in_progress',
            'bg-emerald-500 shadow-[0_0_6px_rgba(16,185,129,0.4)]': status === 'done'
          }"
        ></span>
        <h3 class="font-bold text-sm text-taskpulse-navy uppercase tracking-wider">
          {{ title }}
        </h3>
        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
          {{ tasks.length }}
        </span>
      </div>

      <!-- Quick Add Task for this column -->
      <button
        type="button"
        @click="$emit('quick-add', status)"
        class="p-1.5 text-slate-500 hover:text-taskpulse-navy hover:bg-slate-200/70 rounded-lg transition-colors"
        title="Add task to column"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
      </button>
    </div>

    <!-- Cards Container -->
    <div class="flex-1 p-3 space-y-3 overflow-y-auto min-h-[500px] max-h-[calc(100vh-280px)]">
      <div v-if="tasks.length === 0" class="h-40 flex flex-col items-center justify-center text-center p-4 border-2 border-dashed border-slate-200 rounded-xl text-slate-400 bg-white/40">
        <svg class="w-8 h-8 mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
        </svg>
        <p class="text-xs font-medium text-slate-500">No tasks in this stage</p>
        <p class="text-[11px] text-slate-400 mt-0.5">Drag items here or add new</p>
      </div>

      <TaskCard
        v-for="task in tasks"
        :key="task.id"
        :task="task"
        :users="users"
        @drag-start="$emit('drag-start', $event)"
        @assign-user="$emit('assign-user', $event)"
        @inspect-error="$emit('inspect-error', $event)"
        @delete-task="$emit('delete-task', $event)"
      />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import TaskCard from './TaskCard.vue';

const props = defineProps({
  title: {
    type: String,
    required: true
  },
  status: {
    type: String,
    required: true
  },
  tasks: {
    type: Array,
    default: () => []
  },
  users: {
    type: Array,
    default: () => []
  }
});

const emit = defineEmits([
  'drag-start',
  'drop-task',
  'assign-user',
  'inspect-error',
  'delete-task',
  'quick-add'
]);

const isDraggingOver = ref(false);

const onDragOver = () => {
  isDraggingOver.value = true;
};

const onDragLeave = () => {
  isDraggingOver.value = false;
};

const onDrop = (event) => {
  isDraggingOver.value = false;
  const taskId = event.dataTransfer.getData('taskId');
  if (taskId) {
    emit('drop-task', {
      taskId: Number(taskId),
      newStatus: props.status
    });
  }
};
</script>
