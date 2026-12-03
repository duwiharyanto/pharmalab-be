<head>
    <style>
    /* CSS untuk style email */
    body {
        font-family: Arial, sans-serif;
    }
    .underline {
        border-bottom: 1px solid #BAC0C6;
        margin-bottom: 20px;
    }
    .title {
        text-align: center;
        font-size: 15px;
        font-weight: bold;
        margin-bottom: 10px;
    }
    .greeting {
        margin-bottom: 20px;
    }
    .content {
        margin-bottom: 20px;
    }
    .table {
        width: 100%;
        border-collapse: collapse;
    }
    .table th,
    .table td {
        padding: 10px;
        border: 1px solid #000;
    }
    .cta-button {
        display: inline-block;
        padding: 10px 20px;
        background-color: #0499b7;
        color: #fff;
        text-decoration: none;
        font-weight: bold;
    }
    td {
        font-size: 13px;
    }
    </style>
</head>
<body>
    <table width="100%">
    <tr>
        <td class="underline">
        <div style="text-align: center;">
            <img src="header_image.png" alt="Header Image" style="max-width: 100%;">
        </div>
        </td>
    </tr>
    <tr>
        <td class="title">Pengajuan penggunaan</td>
    </tr>
    <tr>
        <td class="title">Lab {{ $research->lab->nama_laboratorium }}</td> 
    </tr>
    <tr>
        <td class="greeting">
        <p>Kepada</p>
        <p>Yth. Ketua Lab {{ $research->lab->nama_laboratorium }}</p>
        <p>di tempat</p>
        </td>
    </tr>
    <tr>
        <td class="content">
        <i>Assalamu'alaikum warahmatullahi wabarakatuh,</i>
        <p>Bersama email ini kami sampaikan bahwa terdapat pengajuan penggunaan Lab {{ $research->lab->nama_laboratorium }}. Mohon untuk segera melakukan verifikasi pengajuan penggunaan lab. Berikut kami lampirkan data pengajuan pendaftar, yaitu:</p>
        </td>
    </tr>
    <tr>
        <td style="background: #EBF0F5; padding: 20px;">
        <table class="table">
        <tr>
            <th>ID</th>
            <th>NIK/NIM</th>
            <th>Nama</th>
            <th>Status</th>
            <th>Jenis Penggunaan</th>
            <th>Judul</th>
            <th>Tanggal Penggunaan</th>
        </tr>
        <tr>
            <td>221129001</td>
            <td>22222222</td>
            <td>Zulfa Shania</td>
            <td>Mahasiswa</td>
            <td>Penelitian - Penelitian Laboratorium</td>
            <td>UJI EFEK ANTIPERETIK PERASAN UMBI LOBAK CINA (RAPHANUS SATIVUS L) PADA TIKUS PUTIH JANTAN GALUR WISTAR</td>
            <td>01 Januari 2024 - 31 Maret 2024</td>
        </tr>
        </table>
        </td>
    </tr>
    <tr>
        <td>
        <div style="margin-top: 20px;">
            <a class="cta-button" href="https://example.com" style="background-color: #0499b7; color: #fff; text-decoration: none; padding: 10px 20px; font-weight: bold; border-radius: 4px;">Masuk SIM Pharmlab UII</a>
        </div>
        </td>
    </tr>
    <tr>
        <td>
        <p>Demikian atas perhatian dan kerjasamanya disampaikan terimakasih.</p>
        </td>
    </tr>
    <tr>
        <td>
        <i>Wassalaamu'alaikum warahmatullahi wabarakatuh</i>
        </td>
    </tr>
    </table>
</body>
