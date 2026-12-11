<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\PaymentMethod;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/register-kemitraan', function () {
        $areas = \App\Models\Area::pluck('name');
        return Inertia::render('Auth/RegisterKemitraan', [
            'areas' => $areas,
        ]);
    })->name('register.kemitraan');

    Route::post('/register-kemitraan', function (Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:255',
            'alamat' => 'required|string|max:1000',
            'paket' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);
        
        $user = \App\Models\User::create([
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'password' => \Illuminate\Support\Facades\Hash::make($request->password),
            'role' => 'kemitraan',
        ]);

        // Otomatis buat booking kemitraan dari data pendaftaran
        DB::table('kemitraan_bookings')->insert([
            'user_id' => $user->id,
            'nama_pelanggan' => $request->name,
            'no_hp' => $request->phone,
            'alamat' => $request->alamat,
            'paket' => $request->paket,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Buat profil kemitraan default agar bandwidth yang dipilih tersimpan
        DB::table('kemitraan_profiles')->insert([
            'user_id' => $user->id,
            'status_akun' => 'Pending',
            'status_history' => json_encode(['Pending' => date('Y-m-d H:i:s')]),
            'tipe_kemitraan' => 'Reseller ISP',
            'metro' => 'Belum ada metro',
            'bandwidth' => $request->paket,
            'no_wa' => $request->phone,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return redirect()->route('login')->with('status', 'Pendaftaran kemitraan berhasil! Silakan masuk dengan email dan kata sandi Anda.');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::middleware(\App\Http\Middleware\EnsureKemitraanRole::class)->group(function () {
    // KEMITRAAN DASHBOARD
    Route::get('/kemitraan', function () {
        $user = auth()->user();
        if ($user->role !== 'kemitraan') {
            return redirect()->route('kemitraan.invoice');
        }
        return redirect()->route('kemitraan.datasaya');
    })->name('kemitraan.index');

    Route::get('/kemitraan/booking', function () {
        $bookings = DB::table('kemitraan_bookings')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($b) {
                $b->tanggal = \Carbon\Carbon::parse($b->created_at)->format('d M Y');
                $b->bast = DB::table('kemitraan_basts')->where('booking_id', $b->id)->first();
                if ($b->bast) {
                    $b->bast->data = json_decode($b->bast->data, true);
                }
                $dataSaya = DB::table('kemitraan_profiles')->where('user_id', $b->user_id)->first();
                $b->status_akun = $dataSaya ? $dataSaya->status_akun : 'Pending';
                $b->status_history = $dataSaya && $dataSaya->status_history ? json_decode($dataSaya->status_history, true) : [];
                $b->nama_usaha = $dataSaya ? $dataSaya->nama_usaha : '';
                return $b;
            });
        return Inertia::render('Kemitraan/Booking', [
            'bookings' => $bookings,
        ]);
    })->name('kemitraan.booking');

    Route::post('/kemitraan/booking', function (Request $request) {
        // Placeholder: store booking logic here
        return redirect()->route('kemitraan.booking');
    })->name('kemitraan.booking.store');

    Route::patch('/kemitraan/booking/{id}/tanggal-daftar', function (Request $request, $id) {
        if (auth()->user()->role === 'kemitraan') abort(403);

        $data = $request->validate([
            'tanggal_daftar' => ['required', 'date_format:Y-m-d'],
        ]);

        $booking = DB::table('kemitraan_bookings')->where('id', $id)->first();
        if (!$booking) abort(404);

        // Pertahankan jam pendaftaran lama agar urutan data pada tanggal yang sama tetap konsisten.
        $oldCreatedAt = \Carbon\Carbon::parse($booking->created_at);
        $newCreatedAt = \Carbon\Carbon::createFromFormat('Y-m-d', $data['tanggal_daftar'])
            ->setTime($oldCreatedAt->hour, $oldCreatedAt->minute, $oldCreatedAt->second);

        DB::transaction(function () use ($id, $newCreatedAt) {
            DB::table('kemitraan_bookings')->where('id', $id)->update([
                'created_at' => $newCreatedAt,
                'updated_at' => now(),
            ]);

            // Jika BAST sudah pernah disimpan, tanggal Booking di dokumen ikut disinkronkan.
            $bast = DB::table('kemitraan_basts')->where('booking_id', $id)->first();
            $bastData = $bast ? json_decode($bast->data, true) : null;
            if (is_array($bastData)) {
                $bastData['layanan_tanggal_booking'] = $newCreatedAt->format('d M Y');

                DB::table('kemitraan_basts')->where('id', $bast->id)->update([
                    'data' => json_encode($bastData),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->back()->with('success', 'Tanggal daftar dan tanggal Booking pada BAST berhasil diperbarui.');
    })->name('kemitraan.booking.date.update');

    Route::post('/kemitraan/booking/{id}/bast', function (Request $request, $id) {
        $booking = DB::table('kemitraan_bookings')->where('id', $id)->first();
        if (!$booking) abort(404);

        $data = $request->input('data');
        $nomor = $data['nomor'] ?? null;

        DB::table('kemitraan_basts')->updateOrInsert(
            ['booking_id' => $id],
            [
                'nomor' => $nomor,
                'data' => json_encode($data),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return redirect()->back()->with('message', 'BAST berhasil disimpan.');
    })->name('kemitraan.booking.bast.store');

    Route::get('/kemitraan/booking/{id}/bast/pdf', function ($id) {
        if (auth()->user()->role === 'kemitraan') abort(403);

        $booking = DB::table('kemitraan_bookings')->where('id', $id)->first();
        if (!$booking) abort(404);

        $bast = DB::table('kemitraan_basts')->where('booking_id', $id)->first();
        if (!$bast) {
            return redirect()->route('kemitraan.booking')
                ->with('error', 'Simpan Draft BAST terlebih dahulu sebelum mengunduh PDF.');
        }

        $data = json_decode($bast->data, true);
        if (!is_array($data)) abort(422, 'Data BAST tidak dapat dibaca.');

        $imageDataUri = function (string $filename): ?string {
            $path = public_path('images/' . $filename);
            if (!is_file($path) || !is_readable($path)) return null;

            $mime = mime_content_type($path) ?: 'application/octet-stream';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        };

        $formatDate = function ($value): string {
            if (!$value) return '-';

            try {
                return \Carbon\Carbon::parse($value)->locale('id')->translatedFormat('d F Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        };

        $filename = trim((string) preg_replace('/[^A-Za-z0-9._-]/', '-', $data['nomor'] ?? ''));
        $filename = $filename !== '' ? $filename : ('BAST-' . $booking->id);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('kemitraan.bast-pdf', [
            'data' => $data,
            'headerImage' => $imageDataUri('kop-surat-atas.jpg'),
            'footerImage' => $imageDataUri('kop-surat-bawah.jpg'),
            'capImage' => $imageDataUri('bast-cap-viruzs.png'),
            'signatureImage' => $imageDataUri('bast-ttd-direktur.png'),
            'formatDate' => $formatDate,
        ])->setPaper('a4', 'portrait')->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'defaultFont' => 'DejaVu Serif',
        ])->download($filename . '.pdf');
    })->name('kemitraan.booking.bast.pdf');

    Route::delete('/kemitraan/booking/{id}', function ($id) {
        if (auth()->user()->role === 'kemitraan') abort(403);
        DB::table('kemitraan_bookings')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Booking berhasil dihapus.');
    })->name('kemitraan.booking.destroy');
    
    // Add route to view a specific booking's Data Saya
    Route::get('/kemitraan/booking/{id}/datasaya', function ($id) {
        $currentUser = auth()->user();
        if ($currentUser->role === 'kemitraan') abort(403); // only admin can access this

        $targetUser = \App\Models\User::where('role', 'kemitraan')->findOrFail($id);
        
        $profile = DB::table('kemitraan_profiles')->where('user_id', $targetUser->id)->first();
        if (!$profile) {
            $profile = (object)[];
        }
        if (($profile->status_akun ?? null) !== 'Aktif') {
            unset($profile->ip_public);
        }

        return Inertia::render('Kemitraan/DataSaya', [
            'profile' => $profile,
            'devices' => $currentUser->role === 'admin' && ($profile->status_akun ?? null) === 'Aktif'
                ? DB::table('kemitraan_devices')->where('user_id', $targetUser->id)->orderBy('name')->get() : [],
            'targetUser' => [
                'id' => $targetUser->id,
                'name' => $targetUser->name,
                'email' => $targetUser->email,
                'created_at' => $targetUser->created_at,
            ],
            'isAdminViewingMitra' => true,
        ]);
    })->name('kemitraan.booking.datasaya');

    Route::get('/kemitraan/legalitas', [\App\Http\Controllers\LegalitasController::class, 'index'])->name('kemitraan.legalitas.index');
    Route::post('/kemitraan/legalitas', [\App\Http\Controllers\LegalitasController::class, 'store'])->name('kemitraan.legalitas.store');
    Route::delete('/kemitraan/legalitas/{id}', [\App\Http\Controllers\LegalitasController::class, 'destroy'])->name('kemitraan.legalitas.destroy');

    Route::get('/kemitraan/bast', function () {
        $user = auth()->user();
        if ($user->role !== 'kemitraan') {
            $bastList = DB::table('kemitraan_basts')
                ->join('users', 'kemitraan_basts.user_id', '=', 'users.id')
                ->select('kemitraan_basts.*', 'users.name as mitra_name')
                ->orderBy('kemitraan_basts.id', 'desc')
                ->get();
            $mitras = DB::table('users')->where('role', 'kemitraan')->get(['id', 'name']);
        } else {
            $bastList = DB::table('kemitraan_basts')->where('user_id', $user->id)->orderBy('id', 'desc')->get();
            $mitras = [];
        }

        return Inertia::render('Kemitraan/Bast', [
            'bastList' => $bastList,
            'mitras' => $mitras,
            'isAdmin' => $user->role !== 'kemitraan'
        ]);
    })->name('kemitraan.bast');

    Route::post('/kemitraan/bast', function (Request $request) {
        $user = auth()->user();
        if ($user->role === 'kemitraan') abort(403);
        
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'tanggal' => 'required|date',
            'judul' => 'required|string',
            'keterangan' => 'nullable|string',
            'status' => 'required|string'
        ]);
        
        if ($request->hasFile('file_bast')) {
            $data['file_bast'] = $request->file('file_bast')->store('kemitraan/bast', 'public');
        }

        if ($request->id) {
            DB::table('kemitraan_basts')->where('id', $request->id)->update($data);
        } else {
            $data['created_at'] = now();
            $data['updated_at'] = now();
            DB::table('kemitraan_basts')->insert($data);
        }
        return redirect()->back()->with('success', 'BAST berhasil disimpan.');
    })->name('kemitraan.bast.store');

    Route::delete('/kemitraan/bast/{id}', function ($id) {
        if (auth()->user()->role === 'kemitraan') abort(403);
        DB::table('kemitraan_basts')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'BAST berhasil dihapus.');
    })->name('kemitraan.bast.destroy');

    Route::get('/kemitraan/data-saya', function () {
        $user = auth()->user();
        
        $profile = DB::table('kemitraan_profiles')->where('user_id', $user->id)->first();
        if (!$profile) {
            $profile = (object)[]; // pass empty object
        }
        if (($profile->status_akun ?? null) !== 'Aktif') {
            unset($profile->ip_public);
        }
        return Inertia::render('Kemitraan/DataSaya', [
            'profile' => $profile,
            'devices' => $user->role === 'kemitraan' && ($profile->status_akun ?? null) === 'Aktif'
                ? DB::table('kemitraan_devices')->where('user_id', $user->id)->orderBy('name')->get() : [],
            'targetUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
            ],
            'isAdminViewingMitra' => false,
        ]);
    })->name('kemitraan.datasaya');

    Route::post('/kemitraan/data-saya/{id?}', function (Request $request, $id = null) {
        try {
            $currentUser = auth()->user();
            
            if ($id && $currentUser->role !== 'kemitraan') {
                $targetUser = \App\Models\User::findOrFail($id);
            } else {
                $targetUser = $currentUser;
            }

            $targetUser->name = $request->name;
            $targetUser->email = $request->email;
            $targetUser->save();

            // Handle file uploads if any
            $data = $request->except(['name', 'email', 'file_ktp', 'file_nib', 'file_npwp', 'file_lokasi', 'foto', 'foto_tambahan', '_method', 'ip_public']);
            
            // Prevent non-admins from changing their status or tipe
            if ($currentUser->role === 'kemitraan') {
                unset($data['status_akun']);
                unset($data['tipe_kemitraan']);
                unset($data['metro']);
                unset($data['bandwidth']);
            }

            $files = ['file_ktp', 'file_nib', 'file_npwp', 'file_lokasi', 'foto'];
            foreach ($files as $fileKey) {
                if ($request->hasFile($fileKey)) {
                    $path = $request->file($fileKey)->store('kemitraan/dokumen', 'public');
                    $data[$fileKey] = $path;
                }
            }

            // Handle multiple Foto Tambahan
            if ($request->has('foto_tambahan')) {
                $fotoTambahan = $request->foto_tambahan;
                $processedFotoTambahan = [];
                
                if (is_array($fotoTambahan)) {
                    foreach ($fotoTambahan as $index => $item) {
                        $path = $item['path'] ?? null;
                        
                        // Check if a new file is uploaded
                        $fileKey = "foto_tambahan.{$index}.file";
                        if ($request->hasFile($fileKey)) {
                            $path = $request->file($fileKey)->store('kemitraan/dokumen', 'public');
                        }
                        
                        if ($path) {
                            $processedFotoTambahan[] = [
                                'nama' => $item['nama'] ?? 'Foto ' . ($index + 1),
                                'path' => $path
                            ];
                        }
                    }
                }
                $data['foto_tambahan'] = json_encode($processedFotoTambahan);
            }
            
            if ($request->has('tim_teknisi')) {
                $data['tim_teknisi'] = is_array($request->tim_teknisi) ? json_encode($request->tim_teknisi) : $request->tim_teknisi;
            }

            // Convert empty strings to null for integer fields just in case
            if (isset($data['estimasi_pelanggan']) && $data['estimasi_pelanggan'] === '') {
                $data['estimasi_pelanggan'] = null;
            }
            if (isset($data['jumlah_teknisi']) && $data['jumlah_teknisi'] === '') {
                $data['jumlah_teknisi'] = null;
            }

            if (isset($data['status_akun'])) {
                $existingProfile = DB::table('kemitraan_profiles')->where('user_id', $targetUser->id)->first();
                if ($existingProfile && $existingProfile->status_akun !== $data['status_akun']) {
                    $history = $existingProfile->status_history ? json_decode($existingProfile->status_history, true) : [];
                    $history[$data['status_akun']] = date('Y-m-d H:i:s');
                    $data['status_history'] = json_encode($history);
                }
            }

            DB::table('kemitraan_profiles')->updateOrInsert(
                ['user_id' => $targetUser->id],
                $data
            );

            return redirect()->back();
        } catch (\Exception $e) {
            \Log::error('DataSaya Update Error: ' . $e->getMessage() . ' - ' . $e->getTraceAsString());
            throw $e;
        }
    })->name('kemitraan.datasaya.update');

    Route::patch('/kemitraan/booking/{id}/ip-public', function (Request $request, $id) {
        abort_unless(auth()->user()->role === 'admin', 403);
        $targetUser = \App\Models\User::where('role', 'kemitraan')->findOrFail($id);
        $profile = DB::table('kemitraan_profiles')->where('user_id', $targetUser->id)->first();
        abort_unless($profile && $profile->status_akun === 'Aktif', 422, 'IP Public hanya dapat diatur untuk mitra aktif.');

        $data = $request->validate([
            'ip_public' => ['nullable', 'ip', 'max:45'],
        ], [
            'ip_public.ip' => 'Masukkan alamat IPv4 atau IPv6 yang valid.',
        ]);
        DB::table('kemitraan_profiles')->where('user_id', $targetUser->id)->update([
            'ip_public' => $data['ip_public'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'IP Public berhasil diperbarui.');
    })->name('kemitraan.booking.ip-public.update');

    Route::post('/kemitraan/booking/{id}/devices', function (Request $request, $id) {
        abort_unless(auth()->user()->role === 'admin', 403);
        $target = \App\Models\User::where('role', 'kemitraan')->findOrFail($id);
        abort_unless(DB::table('kemitraan_profiles')->where('user_id', $target->id)->where('status_akun', 'Aktif')->exists(), 422);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'type' => 'nullable|string|max:100',
            'brand' => 'nullable|string|max:100', 'model' => 'nullable|string|max:150', 'serial_number' => 'nullable|string|max:150',
            'location' => 'nullable|string|max:255', 'status' => 'required|in:Aktif,Nonaktif', 'notes' => 'nullable|string|max:2000',
        ]);
        DB::table('kemitraan_devices')->insert(array_merge($data, ['user_id' => $target->id, 'created_at' => now(), 'updated_at' => now()]));
        return redirect()->back()->with('success', 'Perangkat berhasil ditambahkan.');
    })->name('kemitraan.devices.store');

    Route::put('/kemitraan/booking/{id}/devices/{device}', function (Request $request, $id, $device) {
        abort_unless(auth()->user()->role === 'admin', 403);
        $target = \App\Models\User::where('role', 'kemitraan')->findOrFail($id);
        abort_unless(DB::table('kemitraan_profiles')->where('user_id', $target->id)->where('status_akun', 'Aktif')->exists(), 422);
        $query = DB::table('kemitraan_devices')->where('user_id', $target->id)->where('id', $device);
        abort_unless((clone $query)->exists(), 404);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'type' => 'nullable|string|max:100',
            'brand' => 'nullable|string|max:100', 'model' => 'nullable|string|max:150', 'serial_number' => 'nullable|string|max:150',
            'location' => 'nullable|string|max:255', 'status' => 'required|in:Aktif,Nonaktif', 'notes' => 'nullable|string|max:2000',
        ]);
        $query->update(array_merge($data, ['updated_at' => now()]));
        return redirect()->back()->with('success', 'Perangkat berhasil diperbarui.');
    })->name('kemitraan.devices.update');

    Route::delete('/kemitraan/booking/{id}/devices/{device}', function ($id, $device) {
        abort_unless(auth()->user()->role === 'admin', 403);
        $target = \App\Models\User::where('role', 'kemitraan')->findOrFail($id);
        abort_unless(DB::table('kemitraan_profiles')->where('user_id', $target->id)->where('status_akun', 'Aktif')->exists(), 422);
        $deleted = DB::table('kemitraan_devices')->where('user_id', $target->id)->where('id', $device)->delete();
        abort_unless($deleted, 404);
        return redirect()->back()->with('success', 'Perangkat berhasil dihapus.');
    })->name('kemitraan.devices.destroy');

    Route::get('/kemitraan/estimasi-harga', function (Request $request) {
        abort_unless(auth()->user()->role !== 'kemitraan', 403);

        $search = trim((string) $request->input('search', ''));
        $latestPrices = DB::table('kemitraan_price_estimates')
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        $mitraQuery = DB::table('users')
            ->where('role', 'kemitraan')
            ->select('id', 'name', 'email');

        if ($search !== '') {
            $mitraQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $mitras = $mitraQuery->orderBy('name')->get()->map(function ($mitra) use ($latestPrices) {
            $latest = $latestPrices->get($mitra->id);

            return [
                'id' => $mitra->id,
                'name' => $mitra->name,
                'email' => $mitra->email,
                'latest_id' => $latest->id ?? null,
                'monthly_price' => $latest->monthly_price ?? null,
                'effective_date' => $latest->effective_date ?? null,
                'last_action' => $latest->action ?? null,
                'notes' => $latest->notes ?? null,
            ];
        });

        $historyQuery = DB::table('kemitraan_price_estimates')
            ->join('users', 'kemitraan_price_estimates.user_id', '=', 'users.id')
            ->select('kemitraan_price_estimates.*', 'users.name as mitra_name');

        if ($search !== '') {
            $historyQuery->where('users.name', 'like', "%{$search}%");
        }

        return Inertia::render('Kemitraan/EstimasiHarga', [
            'mitras' => $mitras,
            'histories' => $historyQuery
                ->orderByDesc('kemitraan_price_estimates.effective_date')
                ->orderByDesc('kemitraan_price_estimates.id')
                ->paginate(12)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    })->name('kemitraan.estimasi-harga');

    Route::post('/kemitraan/estimasi-harga', function (Request $request) {
        abort_unless(auth()->user()->role !== 'kemitraan', 403);

        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'monthly_price' => 'required|numeric|min:0',
            'effective_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $mitraExists = DB::table('users')
            ->where('id', $data['user_id'])
            ->where('role', 'kemitraan')
            ->exists();
        abort_unless($mitraExists, 422);

        $previous = DB::table('kemitraan_price_estimates')
            ->where('user_id', $data['user_id'])
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();

        $previousPrice = $previous?->monthly_price;
        $action = 'Penetapan Harga';
        if ($previousPrice !== null) {
            $action = (float) $data['monthly_price'] > (float) $previousPrice
                ? 'Upgrade'
                : ((float) $data['monthly_price'] < (float) $previousPrice ? 'Downgrade' : 'Penyesuaian Harga');
        }

        DB::table('kemitraan_price_estimates')->insert([
            'user_id' => $data['user_id'],
            'previous_price' => $previousPrice,
            'monthly_price' => $data['monthly_price'],
            'action' => $action,
            'effective_date' => $data['effective_date'],
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', "Harga bulanan mitra berhasil disimpan sebagai {$action}.");
    })->name('kemitraan.estimasi-harga.store');

    Route::put('/kemitraan/estimasi-harga/{id}', function (Request $request, $id) {
        abort_unless(auth()->user()->role !== 'kemitraan', 403);

        $record = DB::table('kemitraan_price_estimates')->where('id', $id)->first();
        abort_unless($record, 404);

        $latest = DB::table('kemitraan_price_estimates')
            ->where('user_id', $record->user_id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();
        abort_unless($latest && $latest->id === $record->id, 422, 'Hanya harga aktif yang dapat diedit.');

        $data = $request->validate([
            'monthly_price' => 'required|numeric|min:0',
            'effective_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $previous = DB::table('kemitraan_price_estimates')
            ->where('user_id', $record->user_id)
            ->where('id', '!=', $record->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();
        $previousPrice = $previous?->monthly_price;
        $action = 'Penyesuaian Harga';
        if ($previousPrice !== null) {
            $action = (float) $data['monthly_price'] > (float) $previousPrice
                ? 'Upgrade'
                : ((float) $data['monthly_price'] < (float) $previousPrice ? 'Downgrade' : 'Penyesuaian Harga');
        }

        DB::table('kemitraan_price_estimates')->where('id', $record->id)->update([
            'previous_price' => $previousPrice,
            'monthly_price' => $data['monthly_price'],
            'effective_date' => $data['effective_date'],
            'notes' => $data['notes'] ?? null,
            'action' => $action,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Harga bulanan mitra berhasil diperbarui.');
    })->name('kemitraan.estimasi-harga.update');

    Route::delete('/kemitraan/estimasi-harga/{id}', function ($id) {
        abort_unless(auth()->user()->role !== 'kemitraan', 403);

        $record = DB::table('kemitraan_price_estimates')->where('id', $id)->first();
        abort_unless($record, 404);

        $latest = DB::table('kemitraan_price_estimates')
            ->where('user_id', $record->user_id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();
        abort_unless($latest && $latest->id === $record->id, 422, 'Hanya harga aktif yang dapat dihapus.');

        DB::table('kemitraan_price_estimates')->where('id', $record->id)->delete();

        return redirect()->back()->with('success', 'Harga aktif dihapus. Harga sebelumnya akan digunakan bila tersedia.');
    })->name('kemitraan.estimasi-harga.destroy');

    Route::get('/kemitraan/invoice', function (Request $request) {
        $user = auth()->user();
        $isAdmin = $user->role !== 'kemitraan';

        $unpaidMonth = $request->input('unpaid_month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $unpaidMonth)) {
            $unpaidMonth = null;
        }

        $paidMonth = $request->input('paid_month');
        $paymentMonth = $request->input('payment_month');
        $reportMonth = $request->input('report_month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $reportMonth)) {
            $reportMonth = now()->format('Y-m');
        }
        $invoiceSearch = trim((string) $request->input('invoice_search', ''));
        $paymentSearch = trim((string) $request->input('payment_search', ''));
        $invoiceMitraId = $isAdmin ? $request->input('invoice_mitra_id') : null;
        $paymentMitraId = $isAdmin ? $request->input('payment_mitra_id') : null;

        $invoiceBaseQuery = DB::table('kemitraan_invoices')
            ->join('users', 'kemitraan_invoices.user_id', '=', 'users.id')
            ->select('kemitraan_invoices.*', 'users.name as mitra_name');

        if (!$isAdmin) {
            $invoiceBaseQuery->where('kemitraan_invoices.user_id', $user->id);
        }

        $unpaidInvoices = (clone $invoiceBaseQuery)
            ->where(function ($query) {
                $query->whereNull('kemitraan_invoices.status')
                    ->orWhere('kemitraan_invoices.status', '!=', 'Lunas');
            });

        // Tunggakan dan pembayaran sebagian tetap perlu terlihat. Periode hanya
        // membatasi daftar bila pengguna secara sadar memilih bulan tertentu.
        if ($unpaidMonth) {
            $unpaidInvoices->whereRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) >= ?', [$unpaidMonth . '-01'])
                ->whereRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) < ?', [date('Y-m-d', strtotime($unpaidMonth . '-01 +1 month'))]);
        }

        if ($invoiceMitraId) {
            $unpaidInvoices->where('kemitraan_invoices.user_id', $invoiceMitraId);
        }
        if ($invoiceSearch !== '') {
            $unpaidInvoices->where(function ($query) use ($invoiceSearch) {
                $query->where('kemitraan_invoices.nomor_invoice', 'like', "%{$invoiceSearch}%")
                    ->orWhere('kemitraan_invoices.judul', 'like', "%{$invoiceSearch}%")
                    ->orWhere('users.name', 'like', "%{$invoiceSearch}%");
            });
        }

        $paidInvoices = (clone $invoiceBaseQuery)
            ->where('kemitraan_invoices.status', 'Lunas');

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $paidMonth)) {
            $paidInvoices->whereRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) >= ?', [$paidMonth . '-01'])
                ->whereRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) < ?', [date('Y-m-d', strtotime($paidMonth . '-01 +1 month'))]);
        }
        if ($invoiceMitraId) {
            $paidInvoices->where('kemitraan_invoices.user_id', $invoiceMitraId);
        }
        if ($invoiceSearch !== '') {
            $paidInvoices->where(function ($query) use ($invoiceSearch) {
                $query->where('kemitraan_invoices.nomor_invoice', 'like', "%{$invoiceSearch}%")
                    ->orWhere('kemitraan_invoices.judul', 'like', "%{$invoiceSearch}%")
                    ->orWhere('users.name', 'like', "%{$invoiceSearch}%");
            });
        }

        $payments = DB::table('kemitraan_payments')
            ->join('kemitraan_invoices', 'kemitraan_payments.invoice_id', '=', 'kemitraan_invoices.id')
            ->join('users', 'kemitraan_invoices.user_id', '=', 'users.id')
            ->select('kemitraan_payments.*', 'kemitraan_invoices.nomor_invoice', 'kemitraan_invoices.judul', 'users.name as mitra_name');

        if (!$isAdmin) {
            $payments->where('kemitraan_invoices.user_id', $user->id);
        }
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $paymentMonth)) {
            $payments->whereBetween('kemitraan_payments.tanggal_bayar', [
                $paymentMonth . '-01',
                date('Y-m-t', strtotime($paymentMonth . '-01')),
            ]);
        }
        if ($paymentMitraId) {
            $payments->where('kemitraan_invoices.user_id', $paymentMitraId);
        }
        if ($paymentSearch !== '') {
            $payments->where(function ($query) use ($paymentSearch) {
                $query->where('kemitraan_invoices.nomor_invoice', 'like', "%{$paymentSearch}%")
                    ->orWhere('kemitraan_invoices.judul', 'like', "%{$paymentSearch}%")
                    ->orWhere('users.name', 'like', "%{$paymentSearch}%");
            });
        }

        $reportStart = $reportMonth . '-01';
        $reportEnd = date('Y-m-d', strtotime($reportStart . ' +1 month'));
        $reportInvoices = (clone $invoiceBaseQuery)
            ->whereRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) >= ?', [$reportStart])
            ->whereRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) < ?', [$reportEnd]);
        $reportPayments = DB::table('kemitraan_payments')
            ->join('kemitraan_invoices', 'kemitraan_payments.invoice_id', '=', 'kemitraan_invoices.id')
            ->where('kemitraan_payments.tanggal_bayar', '>=', $reportStart)
            ->where('kemitraan_payments.tanggal_bayar', '<', $reportEnd);
        if (!$isAdmin) {
            $reportPayments->where('kemitraan_invoices.user_id', $user->id);
        }
        $report = (clone $reportInvoices)->select([])->selectRaw("COUNT(*) as invoice_count, COALESCE(SUM(kemitraan_invoices.nominal), 0) as billed, COALESCE(SUM(COALESCE(kemitraan_invoices.terbayar, 0)), 0) as paid_on_invoices, SUM(CASE WHEN kemitraan_invoices.status = 'Lunas' THEN 1 ELSE 0 END) as paid_count")->first();
        $report->received = $reportPayments->sum('kemitraan_payments.nominal_bayar');
        $report->outstanding = (clone $reportInvoices)->select([])->selectRaw('COALESCE(SUM(CASE WHEN kemitraan_invoices.nominal > COALESCE(kemitraan_invoices.terbayar, 0) THEN kemitraan_invoices.nominal - COALESCE(kemitraan_invoices.terbayar, 0) ELSE 0 END), 0) as total')->first()->total;

        return Inertia::render('Kemitraan/Invoice', [
            'unpaidInvoices' => $unpaidInvoices
                ->orderBy('kemitraan_invoices.jatuh_tempo')
                ->orderByDesc('kemitraan_invoices.id')
                ->paginate(15, ['*'], 'unpaid_page')
                ->withQueryString(),
            'paidInvoices' => $paidInvoices
                ->orderByDesc('kemitraan_invoices.updated_at')
                ->orderByDesc('kemitraan_invoices.id')
                ->paginate(15, ['*'], 'paid_page')
                ->withQueryString(),
            'payments' => $payments
                ->orderByDesc('kemitraan_payments.tanggal_bayar')
                ->orderByDesc('kemitraan_payments.id')
                ->paginate(15, ['*'], 'payment_page')
                ->withQueryString(),
            'mitras' => $isAdmin ? DB::table('users')->where('role', 'kemitraan')->orderBy('name')->get(['id', 'name']) : [],
            'report' => $report,
            'reportInvoices' => (clone $reportInvoices)
                ->select('kemitraan_invoices.id', 'kemitraan_invoices.nomor_invoice', 'kemitraan_invoices.judul', 'kemitraan_invoices.tanggal_tagihan', 'kemitraan_invoices.created_at', 'kemitraan_invoices.jatuh_tempo', 'kemitraan_invoices.nominal', 'kemitraan_invoices.terbayar', 'kemitraan_invoices.status', 'users.name as mitra_name')
                ->orderByRaw('COALESCE(kemitraan_invoices.tanggal_tagihan, kemitraan_invoices.created_at) ASC')
                ->orderBy('kemitraan_invoices.id')
                ->get(),
            'filters' => [
                'unpaid_month' => $unpaidMonth,
                'paid_month' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $paidMonth) ? $paidMonth : '',
                'payment_month' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $paymentMonth) ? $paymentMonth : '',
                'report_month' => $reportMonth,
                'invoice_search' => $invoiceSearch,
                'payment_search' => $paymentSearch,
                'invoice_mitra_id' => $invoiceMitraId ? (string) $invoiceMitraId : '',
                'payment_mitra_id' => $paymentMitraId ? (string) $paymentMitraId : '',
                'active_tab' => $request->input('active_tab', 'tagihan'),
            ],
            'isAdmin' => $isAdmin,
        ]);
    })->name('kemitraan.invoice');

    Route::post('/kemitraan/invoice', function (Request $request) {
        $user = auth()->user();
        if ($user->role === 'kemitraan') abort(403);
        
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'kategori' => 'nullable|string',
            'tipe_pembayaran' => 'required|string',
            'tanggal_tagihan' => 'nullable|date',
            'jatuh_tempo' => 'nullable|date',
            'nominal' => 'required|numeric',
            'judul' => 'required|string',
            'keterangan' => 'nullable|string',
            'status' => 'required|string'
        ]);
        
        if ($request->id) {
            $existingInvoice = DB::table('kemitraan_invoices')->where('id', $request->id)->first();
            $data['is_recurring_template'] = $existingInvoice?->recurring_source_id
                ? false
                : ($data['tipe_pembayaran'] === 'Bulanan');
            DB::table('kemitraan_invoices')->where('id', $request->id)->update($data);
        } else {
            // Generate nomor_invoice automatically
            $datePrefix = date('Ymd');
            $lastInvoice = DB::table('kemitraan_invoices')
                ->where('nomor_invoice', 'like', 'INV-' . $datePrefix . '-%')
                ->orderBy('nomor_invoice', 'desc')
                ->first();
                
            $sequence = 1;
            if ($lastInvoice) {
                $lastSequence = (int) substr($lastInvoice->nomor_invoice, -3);
                $sequence = $lastSequence + 1;
            }
            $data['nomor_invoice'] = 'INV-' . $datePrefix . '-' . str_pad($sequence, 3, '0', STR_PAD_LEFT);
            $data['is_recurring_template'] = $data['tipe_pembayaran'] === 'Bulanan';
            $data['recurring_source_id'] = null;
            $data['terbayar'] = 0;
            
            $data['created_at'] = now();
            $data['updated_at'] = now();
            DB::table('kemitraan_invoices')->insert($data);
        }
        return redirect()->back()->with('success', 'Invoice berhasil disimpan.');
    })->name('kemitraan.invoice.store');

    Route::delete('/kemitraan/invoice/{id}', function ($id) {
        if (auth()->user()->role === 'kemitraan') abort(403);
        // Optionally delete payments related to this invoice first to prevent foreign key errors if there are constraints
        DB::table('kemitraan_payments')->where('invoice_id', $id)->delete();
        DB::table('kemitraan_invoices')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Invoice berhasil dihapus.');
    })->name('kemitraan.invoice.destroy');

    Route::post('/kemitraan/invoice/pay', function (Request $request) {
        $user = auth()->user();
        if ($user->role === 'kemitraan') abort(403);
        
        $data = $request->validate([
            'invoice_id' => 'required|exists:kemitraan_invoices,id',
            'nominal_bayar' => 'required|numeric|min:1',
            'tanggal_bayar' => 'required|date',
            'metode_pembayaran' => 'nullable|string',
            'keterangan' => 'nullable|string',
        ]);
        
        DB::beginTransaction();
        try {
            DB::table('kemitraan_payments')->insert(array_merge($data, [
                'created_at' => now(),
                'updated_at' => now()
            ]));
            
            $invoice = DB::table('kemitraan_invoices')->where('id', $data['invoice_id'])->first();
            $newTerbayar = $invoice->terbayar + $data['nominal_bayar'];
            
            $status = $invoice->status;
            if ($newTerbayar >= $invoice->nominal) {
                $status = 'Lunas';
            }
            
            DB::table('kemitraan_invoices')->where('id', $data['invoice_id'])->update([
                'terbayar' => $newTerbayar,
                'status' => $status
            ]);
            
            DB::commit();
            return redirect()->back()->with('success', 'Pembayaran berhasil disimpan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Gagal menyimpan pembayaran.']);
        }
    })->name('kemitraan.invoice.pay');

    });

    Route::get('/dashboard', fn () => redirect()->route('kemitraan.index'))->name('dashboard');

    // Notifications API
    Route::get('/api/notifications', function (Request $request) {
        return response()->json([
            'notifications' => $request->user()->unreadNotifications
        ]);
    })->name('api.notifications.index');

    Route::post('/api/notifications/{id}/read', function (Request $request, $id) {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
        }
        return response()->json(['success' => true]);
    })->name('api.notifications.read');

    // PENGATURAN (Profile & Payment Methods)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/app-logo', [ProfileController::class, 'updateAppLogo'])->name('profile.app-logo.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/payment-methods', function (Request $request) {
        $request->validate(['name' => 'required|string|max:100']);
        PaymentMethod::create(['name' => $request->name]);
        return back()->with('success', 'Metode pembayaran ditambahkan.');
    })->name('payment-methods.store');

    Route::delete('/payment-methods/{paymentMethod}', function (PaymentMethod $paymentMethod) {
        $paymentMethod->delete();
        return back()->with('success', 'Metode dihapus.');
    })->name('payment-methods.destroy');

    Route::post('/users', function (Request $request) {
        if (!$request->user()->can('manajemen_pengguna')) abort(403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|string|exists:roles,name',
        ]);

        $user = \App\Models\User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'role' => $data['role']
        ]);

        $user->syncRoles([$data['role']]);

        return back()->with('success', 'Akun berhasil dibuat.');
    })->name('users.store');

    Route::put('/users/{user}', function (Request $request, \App\Models\User $user) {
        if (!$request->user()->can('manajemen_pengguna')) abort(403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'required|string|exists:roles,name',
        ]);

        if (!empty($data['password'])) {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        $user->syncRoles([$data['role']]);
        return back()->with('success', 'Akun berhasil diperbarui.');
    })->name('users.update');

    Route::delete('/users/{user}', function (Request $request, \App\Models\User $user) {
        if (!$request->user()->can('manajemen_pengguna')) abort(403);
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa menghapus akun Anda sendiri.');
        }

        $user->delete();
        return back()->with('success', 'Akun dihapus.');
    })->name('users.destroy');


    Route::put('/roles/{role}', function (Request $request, \Spatie\Permission\Models\Role $role) {
        if (!$request->user()->can('manajemen_role') && !$request->user()->can('manajemen_pengguna')) abort(403);
        
        $data = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name'
        ]);

        $role->syncPermissions($data['permissions'] ?? []);
        return back()->with('success', 'Hak akses role berhasil diperbarui.');
    })->name('roles.update');

});
require __DIR__.'/auth.php';
