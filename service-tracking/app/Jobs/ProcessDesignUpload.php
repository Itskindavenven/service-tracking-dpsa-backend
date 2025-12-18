<?php

namespace App\Jobs;

use App\Models\Design;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProcessDesignUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $designId;
    protected $tempPath;
    protected $finalPath;

    public function __construct($designId, $tempPath, $finalPath)
    {
        $this->designId = $designId;
        $this->tempPath = $tempPath;
        $this->finalPath = $finalPath;
    }

    public function handle()
    {
        try {
            $design = Design::findOrFail($this->designId);

            // Move file from temp to final (Simulated if using same disk, or copy/delete if across disks)
            // Ideally we assume standard storage mechanism
            if (Storage::disk('public')->exists($this->tempPath)) {
                Storage::disk('public')->move($this->tempPath, $this->finalPath);

                $design->update([
                    'file_path' => $this->finalPath,
                    'status' => 'ready' // ready for review
                ]);

                Log::info("Design {$this->designId} processed successfully.");
            } else {
                Log::error("Temp file for Design {$this->designId} not found at {$this->tempPath}");
                $design->update(['status' => 'failed']);
            }

        } catch (\Exception $e) {
            Log::error("Failed to process design upload: " . $e->getMessage());
            // Optional: $design->update(['status' => 'failed']);
            $this->fail($e);
        }
    }
}
