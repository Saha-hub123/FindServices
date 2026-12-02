<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReportActionNotification extends Notification implements ShouldQueue
{
    use Queueable;
    public $report; // Bisa berupa Object Report atau Array data (jika deleted)
    public $action; // 'updated' atau 'deleted'
    public $actorName;
    public $reportSubject;

    public function __construct($report, $action)
    {
        $this->report = $report;
        $this->action = $action;
        $this->actorName = auth()->user()?->name ?? 'Pelapor';
        $this->reportSubject = $report->subject ?? $report['subject'] ?? 'Tanpa Judul';
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable)
    {
        // Ambil subject & actorName yang sudah di-capture agar aman saat dijalankan oleh queue worker
        $subject = $this->reportSubject ?? $this->report->subject ?? $this->report['subject'] ?? 'Tanpa Judul';
        $userName = $this->actorName ?? auth()->user()?->name ?? 'Pelapor';

        if ($this->action === 'deleted') {
            return [
                'message' => "Laporan <b>{$subject}</b> dibatalkan oleh pelapor ({$userName}).",
                'icon_type' => 'cross', // Menampilkan icon silang merah (fas fa-times-circle)
                'link' => route('admin.reports.index'),
                'created_at' => now(),
            ];
        }

        // Action: Updated
        return [
            'message' => "Revisi data masuk pada laporan <b>{$subject}</b>.",
            'icon_type' => 'tools', // Menampilkan icon obeng (fas fa-tools)
            'link' => route('admin.reports.index', ['status' => 'pending']),
            'created_at' => now(),
        ];
    }
}