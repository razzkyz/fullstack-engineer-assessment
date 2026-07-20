# Fullstack Engineer Assessment Test

Solusi untuk assessment test Fullstack Engineer yang terdiri dari 2 task:
- **Task 1**: Online Store API dengan penanganan race condition
- **Task 2**: Command-line game Hidden Item

## Requirement

- PHP 8.x
- Ekstensi PHP: `pdo_sqlite`, `curl`
- Tidak perlu instalasi database tambahan (pakai SQLite)

---

## Task 1: Online Store API

### Setup

Pertama, inisialisasi database SQLite:

```bash
php setup.php
```

Perintah ini akan membuat file `store.sqlite` dengan 1 produk flash sale (stok: 100).

### Jalankan Server

```bash
php -S 127.0.0.1:8000 index.php
```

### Endpoints

#### `GET /api/products`
Melihat daftar produk yang tersedia.

```bash
curl http://127.0.0.1:8000/api/products
```

Response:
```json
{
  "products": [
    {
      "id": 1,
      "name": "Flash Sale Item",
      "price": 10,
      "stock": 100
    }
  ]
}
```

---

#### `POST /api/orders`
Membuat order baru. Setiap order berisi minimal 1 item produk.

```bash
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Content-Type: application/json" \
  -d "{\"product_id\": 1, \"quantity\": 1}"
```

Response sukses (`201`):
```json
{
  "message": "Order berhasil dibuat",
  "order_id": 1
}
```

Response stok habis (`409`):
```json
{
  "error": "Stok tidak mencukupi"
}
```

---

### Race Condition Test

Script ini mensimulasikan 150 request order secara bersamaan ke produk dengan stok 100. Tujuannya membuktikan bahwa stok tidak akan pernah menjadi negatif.

Pastikan server sudah berjalan di terminal lain, lalu jalankan:

```bash
php test_race_condition.php
```

Hasil yang diharapkan:
```
=== Hasil Test ===
Total request   : 150
Berhasil (201)  : 100
Stok habis (409): 50
Error lain      : 0

=== Cek Database ===
Sisa stok       : 0
Total order     : 100

PASS: race condition berhasil ditangani, stok tidak negatif.
```

### Cara Kerja Penanganan Race Condition

Race condition dicegah menggunakan **atomic SQL update**:

```sql
UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty
```

Query ini hanya berhasil jika stok masih mencukupi. Pengecekan dan pengurangan stok terjadi dalam satu operasi database, sehingga tidak ada celah bagi dua request untuk sama-sama lolos ketika stok tinggal 1.

---

## Task 2: Hidden Item Game

Grid permainan:
```
########
#......#
#.###..#
#...#.##
#X#....#
########
```

- `#` = tembok / penghalang
- `.` = jalan terbuka
- `X` = posisi awal pemain

### Jalankan

```bash
php hidden_item.php
```

### Cara Kerja

Program mencoba semua kemungkinan jalur navigasi dari posisi `X`:
1. Gerak ke **Utara** sebanyak A langkah
2. Gerak ke **Timur** sebanyak B langkah  
3. Gerak ke **Selatan** sebanyak C langkah

Semua kombinasi A, B, C yang menghasilkan jalur valid (tidak menabrak tembok) dicatat sebagai kemungkinan lokasi item tersembunyi.

### Output

```
Kemungkinan lokasi item tersembunyi:
- (3, 4)
- (5, 2)
- (5, 3)
- (5, 4)
- (6, 2)

Peta (lokasi kemungkinan ditandai '$'):
########
#......#
#.###$$#
#...#$##
#X#$.$.#
########
```

---

## Struktur File

```
├── index.php               # API utama (Task 1)
├── setup.php               # Script inisialisasi database
├── test_race_condition.php # Functional test race condition
├── hidden_item.php         # Program hidden item game (Task 2)
└── store.sqlite            # Database SQLite (dibuat setelah setup.php)
```
