# API Pembagian Periode

Semua endpoint di bawah ini berada di dalam middleware `auth`, sehingga perlu mengirim token pada header `Authorization` sesuai mekanisme autentikasi aplikasi.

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
