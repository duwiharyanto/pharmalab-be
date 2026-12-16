# API Pembagian Periode

Semua endpoint di bawah ini berada di dalam middleware `auth`, sehingga perlu mengirim token pada header `Authorization` sesuai mekanisme autentikasi aplikasi.

Base path: `/pembagian-periode`. Request body menggunakan JSON (`Content-Type: application/json`).

## Daftar periode pembagian

`GET /pembagian-periode`

Mengambil semua periode aktif, diurutkan berdasarkan tanggal mulai terbaru. Respons berupa array (tanpa pagination).

### Parameter query

| Nama | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `search` | string | Tidak | Filter `nama_periode` dengan pencarian substring. |
| `uuid` | string | Tidak | Filter satu periode berdasarkan UUID. |

Filter `search` dan `uuid` dapat digunakan bersama.

### Respons berhasil (`200`)

Setiap elemen `data` memuat field periode (`id`, `uuid`, `nama_periode`, `tgl_mulai_periode`, `tgl_selesai_periode`) serta ringkasan pembagian instrumen, sewa laboratorium, dan `khusus`. Field ringkasan yang dapat bernilai `null` jika aturannya belum ada: `uuid_pembagian_instrumen`, `persentase_pembagian_instrumen`, `uuid_pembagian_sewa_lab`, `jenis_pembagian_sewa_lab`, dan persentase sewa lab. `jumlah_instrumen_khusus` adalah jumlah aturan khusus. `periode_pembayaran` adalah label periode dalam format tanggal Indonesia; `persentase_pembagian_sewa_lab` dan `keterangan_pembagian_sewa_lab` adalah label presentasi. `khusus` berisi array objek dengan `id`, `uuid`, `id_pembagian_instrumen`, `id_instrumen`, `id_laboratorium`, dan `persentase_pembagian`.

```json
{
  "status": 200,
  "data": [
    {
      "uuid": "periode-uuid",
      "nama_periode": "2027 1",
      "tgl_mulai_periode": "2027-01-01",
      "tgl_selesai_periode": "2027-06-30",
      "uuid_pembagian_instrumen": "instrumen-uuid",
      "persentase_pembagian_instrumen": 10,
      "jumlah_instrumen_khusus": 0,
      "uuid_pembagian_sewa_lab": "sewa-uuid",
      "jenis_pembagian_sewa_lab": "rata",
      "persentase_pembagian_total": 25,
      "persentase_pembagian_laboran": null,
      "persentase_pembagian_kalab": null,
      "periode_pembayaran": "2027 1 (1 Januari - 30 Juni)",
      "persentase_pembagian_sewa_lab": "25%",
      "keterangan_pembagian_sewa_lab": "Persentase dibagi rata antara laboran dan kepala laboratorium.",
      "khusus": []
    }
  ],
  "info": "Berhasil get data periode pembagian"
}
```

## Buat periode dan aturan pembagian

`POST /pembagian-periode`

Membuat periode baru dan menyimpan aturan pembagian instrumen serta sewa laboratorium. Saat periode baru dibuat, data penerima fee aktif disalin sebagai snapshot periode; nilai aktivitas dan jasa dihitung untuk rentang tanggal periode tersebut.

## Ubah periode dan aturan pembagian

`PUT /pembagian-periode`

Mengubah periode yang sudah ada. Payload sama dengan POST dan wajib menyertakan `uuid`. UUID yang tidak ditemukan menghasilkan `404`. Update aturan instrumen/sewa lab tidak membuat ulang snapshot penerima fee.

### Body untuk POST dan PUT

| Nama | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `uuid` | string | Wajib untuk PUT, opsional untuk POST | UUID periode yang akan diubah. Jika dikirim pada POST, operasi diperlakukan sebagai update. |
| `nama_periode` | string, maks. 255 | Ya | Nama periode. |
| `tgl_mulai_periode` | tanggal | Ya | Tanggal mulai periode. |
| `tgl_selesai_periode` | tanggal | Ya | Tanggal akhir periode. |
| `pembagian_instrumen.persentase_pembagian` | integer 0–100 | Ya | Persentase pembagian instrumen umum. |
| `pembagian_instrumen.khusus` | array | Tidak | Aturan persentase khusus per instrumen; dapat berupa `[]`. |
| `pembagian_instrumen.khusus[].id_instrumen` | integer | Ya jika elemen khusus dikirim | ID instrumen. |
| `pembagian_instrumen.khusus[].persentase_pembagian` | integer 0–100 | Ya jika elemen khusus dikirim | Persentase instrumen tersebut. |
| `pembagian_sewa_lab.jenis_pembagian` | string: `rata` atau `masing` | Ya | Menentukan bentuk persentase sewa lab. |
| `pembagian_sewa_lab.persentase_pembagian_total` | integer 0–100 | Wajib jika `jenis_pembagian=rata` | Persentase total untuk pembagian rata. Dilarang jika jenis `masing`. |
| `pembagian_sewa_lab.persentase_pembagian_laboran` | integer 0–100 | Wajib jika `jenis_pembagian=masing` | Persentase untuk laboran. Dilarang jika jenis `rata`. |
| `pembagian_sewa_lab.persentase_pembagian_kalab` | integer 0–100 | Wajib jika `jenis_pembagian=masing` | Persentase untuk kepala laboratorium. Dilarang jika jenis `rata`. |

### Contoh request membuat periode

```http
POST /pembagian-periode
Authorization: Bearer {token}
Content-Type: application/json
```

```json
{
  "nama_periode": "2027 1",
  "tgl_mulai_periode": "2027-01-01",
  "tgl_selesai_periode": "2027-06-30",
  "pembagian_instrumen": {
    "persentase_pembagian": 10,
    "khusus": [
      { "id_instrumen": 12, "persentase_pembagian": 15 }
    ]
  },
  "pembagian_sewa_lab": {
    "jenis_pembagian": "masing",
    "persentase_pembagian_laboran": 20,
    "persentase_pembagian_kalab": 5
  }
}
```

Untuk PUT, sertakan misalnya `"uuid": "periode-uuid"` pada body. Gunakan body berikut untuk mode rata:

```json
"pembagian_sewa_lab": {
  "jenis_pembagian": "rata",
  "persentase_pembagian_total": 25
}
```

### Respons berhasil

- `201 Created` untuk periode baru.
- `200 OK` untuk update.

`data` berisi `periode`, `pembagian_instrumen`, array `khusus`, dan `pembagian_sewa_lab` yang tersimpan. Struktur respons mengikuti data record basis data.

```json
{
  "status": 201,
  "data": {
    "periode": { "uuid": "periode-uuid", "nama_periode": "2027 1" },
    "pembagian_instrumen": { "uuid": "instrumen-uuid", "persentase_pembagian": 10 },
    "khusus": [],
    "pembagian_sewa_lab": { "uuid": "sewa-uuid", "jenis_pembagian": "rata", "persentase_pembagian_total": 25 }
  },
  "info": "Data pembagian fee lab berhasil disimpan"
}
```

`400` dikembalikan jika validasi payload gagal, `404` jika UUID update tidak ditemukan, dan `500` jika terjadi kegagalan penyimpanan. Kesalahan validasi disertakan pada properti `info`; kegagalan server mengembalikan pesan exception pada properti yang sama.

## Detail pembagian periode

`GET /pembagian-periode/detail?uuid={uuid_periode}`

Mengambil detail periode yang masih aktif berdasarkan UUID periode.

### Parameter query

| Nama | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `uuid` | string | Ya | UUID dari `pembagian_periode`. |

### Contoh request

```http
GET /pembagian-periode/detail?uuid=periode-uuid
Authorization: Bearer {token}
```

### Respons berhasil (`200`)

`data` berisi:

| Field | Isi |
| --- | --- |
| `periode` | Data periode beserta `periode_pembayaran` dalam format nama dan rentang tanggal. |
| `pembagian_instrumen` | Aturan pembagian instrumen aktif, atau `null` jika belum ada. |
| `khusus` | Array aturan persentase khusus per instrumen. |
| `pembagian_sewa_lab` | Aturan pembagian sewa laboratorium aktif, atau `null` jika belum ada. |
| `penerima` | Array snapshot penerima fee periode, termasuk data dasar penerima, `nama_laboratorium`, `nama_role`, dan status pembayaran hasil join ke `status_pembayaran`. |

Contoh bentuk respons:

```json
{
  "status": 200,
  "data": {
    "periode": {
      "uuid": "periode-uuid",
      "nama_periode": "2027 1",
      "periode_pembayaran": "2027 1 (1 Januari 2027 - 30 Juni 2027)"
    },
    "pembagian_instrumen": {
      "persentase_pembagian": 10
    },
    "khusus": [],
    "pembagian_sewa_lab": {
      "jenis_pembagian": "rata",
      "persentase_pembagian_total": 25
    },
    "penerima": [
      {
        "uuid": "penerima-uuid",
        "nama_laboratorium": "Mikrobiologi Farmasi",
        "nama_role": "Laboran",
        "id_status_pembayaran": 1,
        "status_pembayaran_id": 1,
        "status_pembayaran": "Belum transfer"
      }
    ]
  },
  "info": "Berhasil get detail pembagian periode"
}
```

Respons `400` diberikan jika `uuid` tidak dikirim atau bukan string. Respons `404` diberikan jika periode tidak ditemukan atau tidak aktif.

## Tandai penerima sudah transfer

`PUT /pembagian-periode/transfer`

Menandai satu atau beberapa penerima fee sebagai sudah transfer dengan mengubah `id_status_pembayaran` menjadi `3`.

### Payload

| Nama | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `uuid_penerima` | array of string | Ya | Daftar UUID penerima fee periode yang akan ditandai. Minimal satu UUID. |

### Contoh request

```http
PUT /pembagian-periode/transfer
Authorization: Bearer {token}
Content-Type: application/json
```

```json
{
  "uuid_penerima": [
    "penerima-uuid-1",
    "penerima-uuid-2"
  ]
}
```

### Respons berhasil (`200`)

```json
{
  "status": 200,
  "data": {
    "uuid_penerima": [
      "penerima-uuid-1",
      "penerima-uuid-2"
    ],
    "id_status_pembayaran": 3
  },
  "info": "Status transfer penerima pembagian fee berhasil diperbarui"
}
```

### Respons error

- `400`: `uuid_penerima` tidak dikirim, bukan array, kosong, atau ada elemen yang bukan string.
- `404`: minimal satu UUID tidak cocok dengan penerima fee yang masih aktif. Tidak ada data yang diperbarui.
- `500`: terjadi kegagalan saat memperbarui data.
