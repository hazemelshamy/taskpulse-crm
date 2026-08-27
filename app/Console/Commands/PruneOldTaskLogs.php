<?php

namespace App\Console\Commands;

use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PruneOldTaskLogs extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tasks:prune-logs 
                            {--days=180 : The number of days of history to retain (default: 180 days / 6 months)} 
                            {--force : Force delete without confirmation} 
                            {--dry-run : Simulate pruning without deleting records}';

    /**
     * The console command description.
     */
    protected $description = 'Data Retention Policy: Auto-prunes completed operational logs older than 6 months to optimize database performance.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $isDryRun = (bool) $this->option('dry-run');
        $cutoffDate = now()->subDays($days);

        $this->info("=== TaskPulse CRM Data Retention Engine ===");
        $this->info("Targeting 'done' operational logs created before: {$cutoffDate->toFormattedDateString()} ({$days} days ago)");

        $query = Task::where('type', Task::TYPE_AUTO_LOG)
            ->where('status', Task::STATUS_DONE)
            ->where('created_at', '<', $cutoffDate);

        $matchCount = $query->count();

        if ($matchCount === 0) {
            $this->info("✅ No obsolete logs found exceeding the {$days}-day retention threshold.");
            return Command::SUCCESS;
        }

        $this->warn("Found {$matchCount} completed operational log(s) eligible for pruning.");

        if ($isDryRun) {
            $this->info("🔎 [DRY-RUN] Would delete {$matchCount} task log records. No changes made.");
            return Command::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm("Are you sure you want to permanently prune {$matchCount} records?")) {
            $this->info("Operation cancelled.");
            return Command::SUCCESS;
        }

        // Perform chunked deletion to avoid database table lockups
        $deleted = 0;
        $query->chunkById(500, function ($tasks) use (&$deleted) {
            foreach ($tasks as $task) {
                $task->forceDelete();
                $deleted++;
            }
        });

        $this->info("✅ Successfully pruned {$deleted} old operational logs.");
        Log::info("Data Retention: Pruned {$deleted} operational logs older than {$days} days.");

        return Command::SUCCESS;
    }
}
