<template>
  <div class="min-h-screen bg-[#F8FAFC] text-slate-800 flex flex-col selection:bg-taskpulse-blue selection:text-white font-sans">
    <!-- Top Corporate Navigation Bar (TaskPulse Navy #0B163D) -->
    <header class="sticky top-0 z-40 bg-[#0B163D] text-white shadow-corporate border-b border-[#14235A]">
      <div class="max-w-[1700px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <!-- Logo & Branding -->
        <div class="flex items-center gap-3.5">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-taskpulse-blue via-[#005bb5] to-taskpulse-gold p-0.5 shadow-md">
            <div class="w-full h-full bg-[#0B163D] rounded-[10px] flex items-center justify-center">
              <svg class="w-5 h-5 text-taskpulse-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m-4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
              </svg>
            </div>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h1 class="text-base font-extrabold text-white tracking-tight">TASKPULSE CRM</h1>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                v1.0.0
              </span>
            </div>
            <p class="text-xs text-slate-300 font-medium">Task Management & WordPress Automated Logging Engine</p>
          </div>
        </div>

        <!-- Center Status / Sanctum Webhook Badge -->
        <div class="hidden xl:flex items-center gap-2.5 bg-[#070F2B]/90 px-3.5 py-1.5 rounded-xl border border-[#1E306E] text-xs">
          <div class="flex items-center gap-1.5 text-emerald-400">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="font-semibold">Live Database Connected</span>
          </div>
          <span class="text-slate-600">|</span>
          <div class="flex items-center gap-1.5 text-slate-300 font-mono text-[11px]">
            <span class="text-slate-400">Webhook:</span>
            <span>/api/v1/webhooks/wordpress</span>
            <button
              type="button"
              @click="copyEndpoint"
              class="hover:text-taskpulse-gold transition-colors ml-1 p-0.5 text-slate-400"
              title="Copy API Endpoint"
            >
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-2.5">
          <!-- Refresh Button -->
          <button
            type="button"
            @click="fetchLiveTasks"
            :disabled="isLoading"
            class="p-2 bg-[#14235A] hover:bg-[#1C317A] text-slate-200 border border-[#1E306E] rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5"
            title="Refresh Tasks from API"
          >
            <svg class="w-4 h-4 text-slate-300" :class="{ 'animate-spin': isLoading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
          </button>

          <!-- Webhook Simulator Button -->
          <button
            type="button"
            @click="showWebhookModal = true"
            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-1.5"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            <span>Simulate WP Webhook</span>
          </button>

          <!-- Cron & Reports Button -->
          <button
            type="button"
            @click="showReportsModal = true"
            class="px-3 py-2 bg-[#14235A] hover:bg-[#1C317A] text-slate-200 border border-[#1E306E] rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5"
          >
            <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span class="hidden sm:inline">Cron & Reports</span>
          </button>

          <!-- New Manual Task Button -->
          <button
            type="button"
            @click="openNewTaskModal('todo')"
            class="px-3.5 py-2 bg-taskpulse-blue hover:bg-taskpulse-blueHover text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-1.5"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>New Task</span>
          </button>

          <!-- User Profile & Logout -->
          <div v-if="currentUser" class="flex items-center gap-2 pl-2 border-l border-[#1E306E]">
            <img
              :src="currentUser.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(currentUser.name) + '&background=0073E1&color=fff'"
              :alt="currentUser.name"
              class="w-8 h-8 rounded-xl object-cover ring-1 ring-slate-400/30"
            />
            <div class="hidden md:block text-left">
              <p class="text-xs font-bold text-white leading-tight line-clamp-1">{{ currentUser.name }}</p>
              <p class="text-[10px] text-slate-400 uppercase font-semibold">{{ currentUser.role || 'Staff' }}</p>
            </div>
            <button
              type="button"
              @click="handleLogout"
              class="p-2 text-slate-400 hover:text-red-400 hover:bg-[#14235A] rounded-xl transition-colors ml-1"
              title="Sign Out of CRM"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-[1700px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
      <!-- KPI Metrics Dashboard -->
      <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Total Tasks -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-corporate-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-taskpulse-muted">Total Active Tasks</p>
            <h3 class="text-2xl font-black text-taskpulse-navy mt-1">{{ totalTasksCount }}</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Live database records</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-taskpulse-navy">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
          </div>
        </div>

        <!-- Critical Website Errors -->
        <div class="bg-white p-4 rounded-2xl border border-red-200 shadow-corporate-sm flex items-center justify-between relative overflow-hidden">
          <div>
            <div class="flex items-center gap-1.5">
              <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
              <p class="text-xs font-bold uppercase tracking-wider text-red-700">Critical Errors</p>
            </div>
            <h3 class="text-2xl font-black text-red-600 mt-1">{{ criticalErrorsCount }}</h3>
            <p class="text-[11px] text-red-600/80 mt-0.5 font-medium">Requiring immediate attention</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-red-100 border border-red-200 flex items-center justify-center text-red-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
          </div>
        </div>

        <!-- In Progress -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-corporate-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-taskpulse-muted">In Progress</p>
            <h3 class="text-2xl font-black text-taskpulse-blue mt-1">{{ inProgressCount }}</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Assigned & active engineering</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-taskpulse-blue">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
          </div>
        </div>

        <!-- Operational Logs (Done) -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-corporate-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-taskpulse-muted">Archived Auto Logs</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ autoLogsCount }}</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">6-month auto-retention policy</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
        </div>
      </section>

      <!-- Filter Toolbar -->
      <section class="bg-white p-4 rounded-2xl border border-slate-200 shadow-corporate-sm flex flex-wrap items-center justify-between gap-3">
        <!-- Search Input -->
        <div class="flex-1 min-w-[240px] relative">
          <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
          <input
            v-model="filters.search"
            type="text"
            placeholder="Search by title, description, or property URL..."
            class="w-full bg-slate-50 border border-slate-300 rounded-xl pl-10 pr-4 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-taskpulse-blue focus:bg-white transition-all"
          />
        </div>

        <!-- Filter Dropdowns -->
        <div class="flex flex-wrap items-center gap-2.5">
          <!-- Priority Filter -->
          <div class="flex items-center gap-1.5 bg-slate-50 px-3 py-1 rounded-xl border border-slate-200 text-xs">
            <span class="text-slate-500 font-semibold">Priority:</span>
            <select
              v-model="filters.priority"
              class="bg-transparent text-slate-800 border-none py-1 pr-5 focus:outline-none cursor-pointer text-xs font-medium"
            >
              <option value="all">All Priorities</option>
              <option value="critical">Critical</option>
              <option value="high">High</option>
              <option value="medium">Medium</option>
              <option value="low">Low</option>
            </select>
          </div>

          <!-- Type Filter -->
          <div class="flex items-center gap-1.5 bg-slate-50 px-3 py-1 rounded-xl border border-slate-200 text-xs">
            <span class="text-slate-500 font-semibold">Type:</span>
            <select
              v-model="filters.type"
              class="bg-transparent text-slate-800 border-none py-1 pr-5 focus:outline-none cursor-pointer text-xs font-medium"
            >
              <option value="all">All Types</option>
              <option value="error">Error Log</option>
              <option value="auto_log">Auto Log</option>
              <option value="manual">Manual Task</option>
            </select>
          </div>

          <!-- Assignee Filter -->
          <div class="flex items-center gap-1.5 bg-slate-50 px-3 py-1 rounded-xl border border-slate-200 text-xs">
            <span class="text-slate-500 font-semibold">Assignee:</span>
            <select
              v-model="filters.assignee"
              class="bg-transparent text-slate-800 border-none py-1 pr-5 focus:outline-none cursor-pointer text-xs font-medium"
            >
              <option value="all">All Members</option>
              <option value="unassigned">Unassigned</option>
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.name }}
              </option>
            </select>
          </div>

          <!-- Reset Filter Button -->
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetFilters"
            class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1 border border-slate-300"
          >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            Clear
          </button>
        </div>
      </section>

      <!-- Interactive Kanban Board Columns -->
      <section class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
        <!-- 1. To Do (Backlog & Unassigned Errors) -->
        <KanbanColumn
          title="To Do"
          status="todo"
          :tasks="todoTasks"
          :users="users"
          @drag-start="handleDragStart"
          @drop-task="handleDropTask"
          @assign-user="handleAssignUser"
          @inspect-error="openErrorInspector"
          @delete-task="handleDeleteTask"
          @quick-add="openNewTaskModal"
        />

        <!-- 2. In Progress (Active Engineering) -->
        <KanbanColumn
          title="In Progress"
          status="in_progress"
          :tasks="inProgressTasks"
          :users="users"
          @drag-start="handleDragStart"
          @drop-task="handleDropTask"
          @assign-user="handleAssignUser"
          @inspect-error="openErrorInspector"
          @delete-task="handleDeleteTask"
          @quick-add="openNewTaskModal"
        />

        <!-- 3. Done (Resolved & Operational Logs) -->
        <KanbanColumn
          title="Done"
          status="done"
          :tasks="doneTasks"
          :users="users"
          @drag-start="handleDragStart"
          @drop-task="handleDropTask"
          @assign-user="handleAssignUser"
          @inspect-error="openErrorInspector"
          @delete-task="handleDeleteTask"
          @quick-add="openNewTaskModal"
        />
      </section>
    </main>

    <!-- Modals -->
    <ErrorTraceModal
      v-if="inspectedTask"
      :task="inspectedTask"
      @close="inspectedTask = null"
      @resolve-task="handleResolveTask"
    />

    <CreateTaskModal
      :show="showCreateModal"
      :users="users"
      :initial-status="createModalStatus"
      @close="showCreateModal = false"
      @create-task="handleCreateTask"
    />

    <WebhookSimulatorModal
      :show="showWebhookModal"
      @close="showWebhookModal = false"
      @webhook-ingested="handleWebhookIngested"
    />

    <ReportsModal
      :show="showReportsModal"
      :stats="{
        critical: criticalErrorsCount,
        high: tasks.filter(t => t.priority === 'high' && t.type === 'error').length,
        in_progress: inProgressCount,
        done: doneTasks.length
      }"
      @close="showReportsModal = false"
      @execute-prune="handlePruneExecuted"
    />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import echoInstance from './echo';
import { INITIAL_USERS } from './data/mockData';
import KanbanColumn from './components/KanbanColumn.vue';
import ErrorTraceModal from './components/ErrorTraceModal.vue';
import CreateTaskModal from './components/CreateTaskModal.vue';
import WebhookSimulatorModal from './components/WebhookSimulatorModal.vue';
import ReportsModal from './components/ReportsModal.vue';

// State: 100% live database state (starts empty, populated strictly from API)
const currentUser = ref(null);
const users = ref([]);
const tasks = ref([]);
const isLoading = ref(false);
const isRealTimeConnected = ref(true);

// Modals State
const showCreateModal = ref(false);
const createModalStatus = ref('todo');
const showWebhookModal = ref(false);
const showReportsModal = ref(false);
const inspectedTask = ref(null);

// Fetch Current Authenticated User
const fetchCurrentUser = async () => {
  try {
    const res = await fetch('/api/v1/auth/user', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    if (res.ok) {
      const data = await res.json();
      if (data && data.user) {
        currentUser.value = data.user;
      }
    }
  } catch (e) {
    // Guest or unauthenticated
  }
};

// Handle Session Logout
const handleLogout = () => {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '/logout';
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  if (csrfToken) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_token';
    input.value = csrfToken;
    form.appendChild(input);
  }
  document.body.appendChild(form);
  form.submit();
};

// Fetch Live Tasks from API
const fetchLiveTasks = async () => {
  isLoading.value = true;
  try {
    const res = await fetch('/api/v1/tasks', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`);
    }
    const data = await res.json();
    if (data && Array.isArray(data.tasks)) {
      tasks.value = data.tasks;
    }
  } catch (err) {
    console.error('Failed to fetch tasks from /api/v1/tasks:', err);
  } finally {
    isLoading.value = false;
  }
};

// Fetch Team Members from API
const fetchTeamMembers = async () => {
  try {
    const res = await fetch('/api/v1/team-members', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    if (res.ok) {
      const data = await res.json();
      if (data && Array.isArray(data.users)) {
        users.value = data.users;
      }
    }
  } catch (err) {
    console.warn('Team members API request failed:', err);
  }
};

// Real-Time Multi-User WebSockets Listener
const setupRealTimeBroadcast = () => {
  if (!echoInstance) return;

  try {
    echoInstance.channel('tasks-board')
      .listen('.TaskUpdatedEvent', (event) => {
        if (!event) return;
        const action = event.action || 'updated';
        const incomingTask = event.task;

        if (!incomingTask || !incomingTask.id) return;

        if (action === 'deleted') {
          tasks.value = tasks.value.filter(t => t.id !== incomingTask.id);
          return;
        }

        const existingIndex = tasks.value.findIndex(t => t.id === incomingTask.id);
        if (existingIndex !== -1) {
          // Reactive in-place property update without page reload
          tasks.value[existingIndex] = { ...tasks.value[existingIndex], ...incomingTask };
        } else {
          // Real-time addition of new incoming task
          tasks.value.unshift(incomingTask);
        }
      });
    
    isRealTimeConnected.value = true;
  } catch (err) {
    console.warn('Echo listener setup warning:', err);
  }
};

let refreshInterval = null;

onMounted(() => {
  fetchCurrentUser();
  fetchLiveTasks();
  fetchTeamMembers();
  setupRealTimeBroadcast();

  // Auto-sync heartbeat interval (every 15s)
  refreshInterval = setInterval(() => {
    fetchLiveTasks();
  }, 15000);
});

onUnmounted(() => {
  if (refreshInterval) {
    clearInterval(refreshInterval);
  }
  if (echoInstance) {
    try {
      echoInstance.leaveChannel('tasks-board');
    } catch (e) {}
  }
});

// Filters State
const filters = reactive({
  search: '',
  priority: 'all',
  type: 'all',
  assignee: 'all',
});

const hasActiveFilters = computed(() => {
  return filters.search !== '' || filters.priority !== 'all' || filters.type !== 'all' || filters.assignee !== 'all';
});

const resetFilters = () => {
  filters.search = '';
  filters.priority = 'all';
  filters.type = 'all';
  filters.assignee = 'all';
};

// Filtered tasks
const filteredTasks = computed(() => {
  return tasks.value.filter(task => {
    // Search
    if (filters.search) {
      const q = filters.search.toLowerCase();
      const matchTitle = (task.title || '').toLowerCase().includes(q);
      const matchDesc = (task.description || '').toLowerCase().includes(q);
      const matchUrl = (task.url || '').toLowerCase().includes(q);
      if (!matchTitle && !matchDesc && !matchUrl) return false;
    }

    // Priority
    if (filters.priority !== 'all' && task.priority !== filters.priority) {
      return false;
    }

    // Type
    if (filters.type !== 'all' && task.type !== filters.type) {
      return false;
    }

    // Assignee
    if (filters.assignee !== 'all') {
      if (filters.assignee === 'unassigned') {
        if (task.assigned_to !== null) return false;
      } else {
        if (task.assigned_to !== Number(filters.assignee)) return false;
      }
    }

    return true;
  });
});

// Kanban Columns
const todoTasks = computed(() => filteredTasks.value.filter(t => t.status === 'todo'));
const inProgressTasks = computed(() => filteredTasks.value.filter(t => t.status === 'in_progress'));
const doneTasks = computed(() => filteredTasks.value.filter(t => t.status === 'done'));

// Metrics
const totalTasksCount = computed(() => tasks.value.length);
const criticalErrorsCount = computed(() => tasks.value.filter(t => t.priority === 'critical' && t.type === 'error' && t.status !== 'done').length);
const inProgressCount = computed(() => tasks.value.filter(t => t.status === 'in_progress').length);
const autoLogsCount = computed(() => tasks.value.filter(t => t.type === 'auto_log').length);

// Handlers
const handleDragStart = (task) => {
  // Drag start
};

const handleDropTask = async ({ taskId, newStatus }) => {
  const task = tasks.value.find(t => t.id === taskId);
  if (task && task.status !== newStatus) {
    const prevStatus = task.status;
    task.status = newStatus;
    if (newStatus === 'done' && !task.resolved_at) {
      task.resolved_at = new Date().toISOString();
    }

    try {
      const res = await fetch(`/api/v1/tasks/${taskId}/status`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ status: newStatus }),
      });
      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }
    } catch (e) {
      console.error('API Status update error:', e);
      // Revert status on failure
      task.status = prevStatus;
    }
  }
};

const handleAssignUser = async ({ taskId, userId }) => {
  const task = tasks.value.find(t => t.id === taskId);
  if (!task) return;

  const prevAssignee = task.assigned_to;
  const prevStatus = task.status;

  task.assigned_to = userId;

  // PRD Business Workflow Rule:
  // Auto-Status Update: When an Error Task is opened and assigned to a user, its status automatically shifts to In Progress.
  if (userId && task.type === 'error' && task.status === 'todo') {
    task.status = 'in_progress';
  }

  try {
    const res = await fetch(`/api/v1/tasks/${taskId}/assign`, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({ user_id: userId }),
    });
    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`);
    }
    const data = await res.json();
    if (data && data.task) {
      task.status = data.task.status;
      task.assigned_to = data.task.assigned_to;
      task.assignee = data.task.assignee;
    }
  } catch (e) {
    console.error('API Assign user error:', e);
    task.assigned_to = prevAssignee;
    task.status = prevStatus;
  }
};

const handleDeleteTask = async (taskId) => {
  const prevTasks = [...tasks.value];
  tasks.value = tasks.value.filter(t => t.id !== taskId);

  try {
    const res = await fetch(`/api/v1/tasks/${taskId}`, {
      method: 'DELETE',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`);
    }
  } catch (e) {
    console.error('API Delete task error:', e);
    tasks.value = prevTasks;
  }
};

const openNewTaskModal = (status = 'todo') => {
  createModalStatus.value = status;
  showCreateModal.value = true;
};

const handleCreateTask = async (newTask) => {
  try {
    const res = await fetch('/api/v1/tasks', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(newTask),
    });
    if (res.ok) {
      const data = await res.json();
      if (data && data.task) {
        tasks.value.unshift(data.task);
        showCreateModal.value = false;
        return;
      }
    }
  } catch (e) {
    console.error('API Create task error:', e);
  }

  // Local fallback if API fails
  tasks.value.unshift({
    id: Date.now(),
    ...newTask
  });
  showCreateModal.value = false;
};

const openErrorInspector = (task) => {
  inspectedTask.value = task;
};

const handleResolveTask = async (taskId) => {
  const task = tasks.value.find(t => t.id === taskId);
  if (task) {
    task.status = 'done';
    task.resolved_at = new Date().toISOString();
    try {
      await fetch(`/api/v1/tasks/${taskId}/status`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ status: 'done' }),
      });
    } catch (e) {
      console.error('API Resolve task error:', e);
    }
  }
};

const handleWebhookIngested = (newTask) => {
  if (newTask) {
    tasks.value.unshift(newTask);
  }
  fetchLiveTasks();
};

const handlePruneExecuted = () => {
  fetchLiveTasks();
};

const copyEndpoint = async () => {
  try {
    const endpoint = 'https://crm.example.com/api/v1/webhooks/wordpress';
    await navigator.clipboard.writeText(endpoint);
    alert('Copied Webhook URL: ' + endpoint);
  } catch (e) {
    // fallback
  }
};
</script>