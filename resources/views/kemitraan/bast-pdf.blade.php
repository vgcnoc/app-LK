<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 12mm 11mm 22mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font-family: "Times New Roman", DejaVu Serif, serif; font-size: 10.2pt; line-height: 1.35; }
        .letterhead { width: 100%; margin: 0 0 4mm; }
        .letterhead img { display: block; width: 100%; height: auto; }
        footer { position: fixed; bottom: -15mm; left: 0; right: 0; height: 13mm; }
        footer img { display: block; width: 100%; height: auto; }
        main { width: 100%; }
        .document-title { margin: 0 0 5mm; text-align: center; font-weight: bold; }
        .document-title h1 { margin: 0; font-size: 13pt; line-height: 1.1; }
        .document-title p { margin: 1.5mm 0 0; font-size: 10pt; }
        .intro { margin: 0 0 4mm; text-align: justify; }
        .section-label { margin: 0 0 2mm; }
        .detail-table { width: 100%; margin: 0 0 4mm; border-collapse: collapse; page-break-inside: avoid; }
        .detail-table td { border: .25mm solid #1f2937; padding: 2.1mm 2.6mm; vertical-align: top; }
        .detail-table td:first-child { width: 26%; font-weight: bold; background: #f8fafc; }
        .service-table td:first-child { width: 34%; }
        .service-table { margin-bottom: 5mm; }
        .party-caption { margin: 0 0 4mm; font-weight: bold; }
        .closing { margin: 0 0 5mm; text-align: justify; }
        .signature-section { width: 100%; margin-top: 7mm; page-break-inside: avoid; }
        .signature-section td { width: 50%; text-align: center; vertical-align: top; }
        .signature-label { margin: 0; }
        .signature-art { position: relative; width: 64mm; height: 29mm; margin: 1mm auto 1mm; }
        .stamp { position: absolute; z-index: 1; top: 2mm; left: -1mm; width: 46mm; opacity: .48; transform: rotate(-10deg); }
        .signature { position: absolute; z-index: 2; bottom: 0; left: 18mm; width: 42mm; }
        .signer { margin: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
        .signer-meta { margin: 1mm 0 0; text-transform: uppercase; }
        .disclaimer { margin: 4mm 0 0; font-size: 8.5pt; font-weight: bold; }
        .muted { color: #374151; }
    </style>
</head>
<body>
    <div class="letterhead">
        @if ($headerImage)<img src="{{ $headerImage }}" alt="Kop surat PT Viruzs Global Connection">@endif
    </div>
    <footer>
        @if ($footerImage)<img src="{{ $footerImage }}" alt="">@endif
    </footer>

    <main>
        <div class="document-title">
            <h1>BERITA ACARA SERAH TERIMA</h1>
            <p>{{ $data['nomor'] ?? '-' }}</p>
        </div>

        <p class="intro">
            Pada hari ini: {{ $data['hari_tanggal'] ?? '-' }}, bertempat di: {{ $data['lokasi'] ?? '-' }}, telah diterbitkan Berita Acara Serah Terima antara:
        </p>

        <p class="section-label">Kami yang bertandatangan di bawah ini:</p>
        <table class="detail-table">
            <tr><td>Nama</td><td>{{ $data['pihak1_nama'] ?? '-' }}</td></tr>
            <tr><td>Jabatan</td><td>{{ $data['pihak1_jabatan'] ?? '-' }}</td></tr>
            <tr><td>Perusahaan</td><td>{{ $data['pihak1_perusahaan'] ?? '-' }}</td></tr>
            <tr><td>Alamat</td><td>{!! nl2br(e($data['pihak1_alamat'] ?? '-')) !!}</td></tr>
        </table>
        <p class="party-caption">Selanjutnya disebut Penyedia Jasa Internet</p>

        <table class="detail-table">
            <tr><td>Nama</td><td><strong>{{ $data['pihak2_nama'] ?? '-' }}</strong></td></tr>
            <tr><td>Jabatan</td><td>{{ $data['pihak2_jabatan'] ?? '-' }}</td></tr>
            <tr><td>Perusahaan</td><td><strong>{{ $data['pihak2_perusahaan'] ?? '-' }}</strong></td></tr>
            <tr><td>Alamat</td><td>{!! nl2br(e($data['pihak2_alamat'] ?? '-')) !!}</td></tr>
        </table>
        <p class="party-caption">Selanjutnya disebut {{ strtoupper($data['sebutan_pihak2'] ?? 'PELANGGAN/RESELLER') }}</p>

        <p class="section-label">Menyatakan bahwa sebagai berikut:</p>
        <table class="detail-table service-table">
            <tr><td>Atas Nama Perusahaan</td><td><strong>{{ $data['layanan_atas_nama'] ?? '-' }}</strong></td></tr>
            <tr><td>Jenis Pekerjaan</td><td>{{ $data['layanan_jenis_pekerjaan'] ?? '-' }}</td></tr>
            <tr><td>Jenis Layanan</td><td>{{ $data['layanan_jenis'] ?? '-' }}</td></tr>
            <tr><td>Kapasitas</td><td>{{ $data['layanan_kapasitas'] ?? '-' }}</td></tr>
            <tr><td>Lokasi Asal</td><td>{{ $data['layanan_lokasi_asal'] ?? '-' }}</td></tr>
            <tr><td>Lokasi Tujuan</td><td><strong>{{ $data['layanan_lokasi_tujuan'] ?? '-' }}</strong></td></tr>
            <tr><td>Tanggal Booking</td><td>{{ $data['layanan_tanggal_booking'] ?? '-' }}</td></tr>
            <tr><td>Tanggal Instalasi</td><td>{{ $formatDate($data['layanan_tanggal_instalasi'] ?? null) }}</td></tr>
            <tr><td>Tanggal Aktivasi</td><td>{{ $formatDate($data['layanan_tanggal_aktivasi'] ?? null) }}</td></tr>
            <tr><td>Tanggal Aktif Berlangganan</td><td>{{ $formatDate($data['layanan_tanggal_aktif'] ?? null) }}</td></tr>
        </table>

        <p class="closing">Telah selesai dilakukan instalasi dan aktivasi serta diuji dengan hasil baik, begitupun dinyatakan SIAP DIGUNAKAN DIOPERASIKAN, terhitung sejak tanggal aktif berlangganan.</p>
        <p class="closing">Demikian berita acara ini dibuat dengan sebenar-benarnya dan sesuai dengan keadaan di lapangan agar dapat digunakan sebagaimana mestinya.</p>

        <table class="signature-section">
            <tr>
                <td>
                    <p class="signature-label">Hormat Kami,</p>
                    <div class="signature-art">
                        @if ($capImage)<img src="{{ $capImage }}" class="stamp" alt="Cap PT Viruzs Global Connection">@endif
                        @if ($signatureImage)<img src="{{ $signatureImage }}" class="signature" alt="Tanda tangan Direktur">@endif
                    </div>
                    <p class="signer">{{ $data['pihak1_nama'] ?? '-' }}</p>
                    <p class="signer-meta">{{ $data['pihak1_jabatan'] ?? '-' }}</p>
                    <p class="signer-meta">{{ $data['pihak1_perusahaan'] ?? '-' }}</p>
                </td>
                <td>
                    <p class="signature-label">Menyetujui</p>
                    <div class="signature-art"></div>
                    <p class="signer">{{ $data['penandatangan_nama_pihak2'] ?? '-' }}</p>
                    <p class="signer-meta">{{ $data['pihak2_jabatan'] ?? '-' }}</p>
                    <p class="signer-meta">{{ $data['pihak2_perusahaan'] ?? '-' }}</p>
                </td>
            </tr>
        </table>

        <p class="disclaimer">*Disclaimer: Apabila selama 5 hari kerja BAST tidak ditandatangani maka kami anggap setuju.</p>
    </main>
</body>
</html>
