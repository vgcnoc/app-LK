<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KemitraanInvoiceReportTest extends TestCase
{
    public function test_monthly_report_includes_partial_payments_and_scopes_mitra_data(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('role');
        });
        Schema::create('kemitraan_invoices', function (Blueprint $table) {
            $table->id(); $table->integer('user_id'); $table->string('nomor_invoice');
            $table->string('judul')->nullable(); $table->date('tanggal_tagihan')->nullable();
            $table->date('jatuh_tempo')->nullable(); $table->decimal('nominal', 15, 2);
            $table->decimal('terbayar', 15, 2)->default(0); $table->string('status'); $table->timestamps();
        });
        Schema::create('kemitraan_payments', function (Blueprint $table) {
            $table->id(); $table->integer('invoice_id'); $table->decimal('nominal_bayar', 15, 2); $table->date('tanggal_bayar');
        });
        DB::table('users')->insert([['id' => 1, 'name' => 'Mitra A', 'role' => 'kemitraan'], ['id' => 2, 'name' => 'Mitra B', 'role' => 'kemitraan']]);
        DB::table('kemitraan_invoices')->insert([
            ['id' => 1, 'user_id' => 1, 'nomor_invoice' => 'A', 'tanggal_tagihan' => '2026-11-01', 'nominal' => 100, 'terbayar' => 40, 'status' => 'Belum Bayar', 'created_at' => '2026-11-01 10:00:00'],
            ['id' => 2, 'user_id' => 1, 'nomor_invoice' => 'B', 'tanggal_tagihan' => null, 'nominal' => 50, 'terbayar' => 50, 'status' => 'Lunas', 'created_at' => '2026-11-15 10:00:00'],
            ['id' => 3, 'user_id' => 1, 'nomor_invoice' => 'C', 'tanggal_tagihan' => '2026-10-01', 'nominal' => 20, 'terbayar' => 20, 'status' => 'Lunas', 'created_at' => '2026-10-01 10:00:00'],
            ['id' => 4, 'user_id' => 2, 'nomor_invoice' => 'D', 'tanggal_tagihan' => '2026-11-01', 'nominal' => 900, 'terbayar' => 0, 'status' => 'Belum Bayar', 'created_at' => '2026-11-01 10:00:00'],
        ]);
        DB::table('kemitraan_payments')->insert([
            ['invoice_id' => 1, 'nominal_bayar' => 40, 'tanggal_bayar' => '2026-11-10'],
            ['invoice_id' => 2, 'nominal_bayar' => 50, 'tanggal_bayar' => '2026-12-01'],
            ['invoice_id' => 3, 'nominal_bayar' => 20, 'tanggal_bayar' => '2026-11-10'],
        ]);
        $user = new User(); $user->id = 1; $user->role = 'kemitraan';
        Auth::setUser($user);
        $request = Request::create('/kemitraan/invoice', 'GET', ['report_month' => '2026-11', 'paid_month' => '2026-11']);
        $request->headers->set('X-Inertia', 'true');
        $response = (Route::getRoutes()->getByName('kemitraan.invoice')->getAction('uses'))($request)->toResponse($request);
        $props = $response->getData(true)['props'];
        $this->assertEquals(2, $props['report']['invoice_count']);
        $this->assertEquals(150, $props['report']['billed']);
        $this->assertEquals(90, $props['report']['paid_on_invoices']);
        $this->assertEquals(60, $props['report']['outstanding']);
        $this->assertEquals(60, $props['report']['received']);
        $this->assertEquals(1, $props['paidInvoices']['total']);
        $this->assertEquals(['A', 'B'], array_column($props['reportInvoices'], 'nomor_invoice'));
        $this->assertEquals(40, $props['reportInvoices'][0]['terbayar']);
    }
}
