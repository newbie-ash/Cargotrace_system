<?php

namespace App\Console\Commands;

use App\Services\EtaService;
use Illuminate\Console\Command;

class CheckShipmentDelays extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cargotrace:check-delays';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deterministic delay evaluation and automated alert dispatch for active shipments';

    /**
     * Execute the console command.
     */
    public function handle(EtaService $etaService): int
    {
        $this->info('Starting automated delay risk evaluation for active CargoTrace shipments...');

        $result = $etaService->checkAllActiveShipments();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Active Shipments Checked', $result['total_checked']],
                ['Newly Delayed (Auto-Alert & Incident Created)', $result['newly_delayed']],
                ['On-Time Shipments', $result['on_time']],
            ]
        );

        $this->info('Delay evaluation completed successfully.');

        return self::SUCCESS;
    }
}
