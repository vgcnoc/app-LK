<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Carbon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kemitraan:generate-monthly-invoices {--force : Jalankan meskipun bukan tanggal 1}', function () {
    if ((int) now()->day !== 1 && !$this->option('force')) {
        $this->warn('Invoice bulanan hanya dibuat otomatis pada tanggal 1.');
        return 0;
    }

    $periodStart = now()->startOfMonth();
    $templates = DB::table('kemitraan_invoices')
        ->where('tipe_pembayaran', 'Bulanan')
        ->where('is_recurring_template', true)
        ->get();
    $created = 0;

    foreach ($templates as $template) {
        $templateDate = $template->tanggal_tagihan ? Carbon::parse($template->tanggal_tagihan)->startOfMonth() : null;
        if ($templateDate && $templateDate->greaterThan($periodStart)) {
            continue;
        }

        // Jangan membuat dua invoice untuk template dan periode yang sama.
        $exists = DB::table('kemitraan_invoices')
            ->where('recurring_source_id', $template->id)
            ->whereDate('tanggal_tagihan', $periodStart->toDateString())
            ->exists();
        if ($exists || ($templateDate && $templateDate->equalTo($periodStart))) {
            continue;
        }

        $dueDate = null;
        if ($template->jatuh_tempo) {
            $dueDay = min(Carbon::parse($template->jatuh_tempo)->day, $periodStart->daysInMonth);
            $dueDate = $periodStart->copy()->setDay($dueDay)->toDateString();
        }

        // Harga Estimasi Harga yang aktif menjadi nominal tagihan periode baru.
        $priceEstimate = DB::table('kemitraan_price_estimates')
            ->where('user_id', $template->user_id)
            ->whereDate('effective_date', '<=', $periodStart->toDateString())
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();
        $monthlyPrice = $priceEstimate?->monthly_price ?? $template->nominal;

        DB::transaction(function () use ($template, $periodStart, $dueDate, $monthlyPrice, &$created) {
            $datePrefix = $periodStart->format('Ymd');
            $lastInvoice = DB::table('kemitraan_invoices')
                ->where('nomor_invoice', 'like', 'INV-' . $datePrefix . '-%')
                ->orderByDesc('nomor_invoice')
                ->first();
            $sequence = $lastInvoice ? ((int) substr($lastInvoice->nomor_invoice, -3) + 1) : 1;

            DB::table('kemitraan_invoices')->insert([
                'user_id' => $template->user_id,
                'nomor_invoice' => 'INV-' . $datePrefix . '-' . str_pad($sequence, 3, '0', STR_PAD_LEFT),
                'tanggal_tagihan' => $periodStart->toDateString(),
                'jatuh_tempo' => $dueDate,
                'nominal' => $monthlyPrice,
                'judul' => $template->judul,
                'keterangan' => $template->keterangan,
                'status' => 'Belum Bayar',
                'kategori' => $template->kategori,
                'tipe_pembayaran' => 'Bulanan',
                'is_recurring_template' => false,
                'recurring_source_id' => $template->id,
                'terbayar' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created++;
        });
    }

    $this->info("{$created} invoice bulanan dibuat untuk periode {$periodStart->format('F Y')}.");
})->purpose('Membuat invoice Kemitraan bulanan pada tanggal 1');

Schedule::command('kemitraan:generate-monthly-invoices')
    ->monthlyOn(1, '00:05')
    ->withoutOverlapping();
