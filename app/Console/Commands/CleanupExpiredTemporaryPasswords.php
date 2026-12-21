<?php

namespace App\Console\Commands;

use App\Models\TemporaryPassword;
use Illuminate\Console\Command;

class CleanupExpiredTemporaryPasswords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'passwords:cleanup {--days=7 : Number of days to keep expired passwords}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove expired temporary passwords older than specified days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        
        if ($days < 1) {
            $this->error('Days must be at least 1');
            return self::FAILURE;
        }

        $this->info("Cleaning up expired temporary passwords older than {$days} days...");

        $cutoff = now()->subDays($days);
        // A coluna booleana é `is_used` (não `used`) e a data de uso é `used_at` só após a
        // migração respectiva; `usedTimestampColumn()` recorre a `updated_at` onde ela falta.
        $usedColumn = TemporaryPassword::usedTimestampColumn();

        $deletedCount = TemporaryPassword::where('expires_at', '<', $cutoff)
                                        ->orWhere(function ($query) use ($cutoff, $usedColumn) {
                                            $query->where('is_used', true)
                                                  ->where($usedColumn, '<', $cutoff);
                                        })
                                        ->delete();

        if ($deletedCount > 0) {
            $this->info("Successfully deleted {$deletedCount} expired temporary password(s)");
        } else {
            $this->info('No expired temporary passwords found to delete');
        }

        return self::SUCCESS;
    }
}