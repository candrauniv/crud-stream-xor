
# Network Inventory - CRUD Stream XOR

## Deskripsi Project

Network Inventory merupakan aplikasi berbasis web yang dibuat
untuk melakukan pengelolaan data perangkat jaringan dengan
mengimplementasikan algoritma kriptografi Stream XOR.

Pada aplikasi ini terdapat proses CRUD (Create, Read, Update,
dan Delete) menggunakan PHP dan MySQL. Data perangkat seperti
hostname, IP address, vendor, dan lokasi akan dienkripsi
sebelum disimpan ke database dan didekripsi kembali ketika
ditampilkan pada aplikasi.

Project ini dibuat untuk memenuhi tugas mata kuliah Kriptografi.

## Fitur Aplikasi

- Create, Read, Update, dan Delete data perangkat.
- Enkripsi dan dekripsi menggunakan Stream XOR.
- Import dan export data dalam format CSV.
- Import dan export dalam bentuk plaintext atau ciphertext.
- Select All dan Multiple Selection.
- Export dan Delete Selected.
- Preview data sebelum melakukan import.
- Validasi duplikat hostname dan IP address.
- Notifikasi hasil proses CRUD.

## Teknologi yang Digunakan

- PHP
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP

## Struktur Project

crud-stream-xor/
├── assets/
│   ├── style.css
│   └── script.js
├── config/
│   └── database.php
├── functions/
│   └── xor.php
├── database/
│   └── db_inventory.sql
├── index.php
└── README.md

## Penjelasan Source Code
|==================|===========================================================|
| File             | Keterangan                                                |
|==================|===========================================================|
| index.php        | Halaman utama dan proses CRUD, import, dan export data.   |
| database.php     | Konfigurasi koneksi ke database MySQL.                    |
| xor.php          | Fungsi enkripsi dan dekripsi Stream XOR.                  |
| style.css        | Mengatur tampilan aplikasi.                               |
| script.js        | Mengatur interaksi pada aplikasi.                         |
| db_inventory.sql | Dump database yang berisi struktur tabel dan data dummy.  |
|==================|===========================================================|

## Implementasi Stream XOR

Stream XOR merupakan algoritma enkripsi simetris yang
menggunakan operasi XOR dengan key yang sama untuk proses
enkripsi dan dekripsi.

Secret key yang digunakan pada project ini adalah:

Admin#1234


### Fungsi Stream XOR

```php
function streamXOR($data, $key)
{
    $result = "";

    for ($i = 0; $i < strlen($data); $i++) {
        $result .= $data[$i] ^
                   $key[$i % strlen($key)];
    }

    return $result;
}
```

### Enkripsi

```php
function encrypt($data)
{
    return base64_encode(streamXOR($data, SECRET_KEY));
}
```

Data plaintext akan diproses menggunakan operasi XOR
dengan secret key, kemudian dikonversi menggunakan
Base64 sebelum disimpan ke database.

### Dekripsi

```php
function decrypt($data)
{
    return streamXOR(base64_decode($data), SECRET_KEY);
}
```

Data ciphertext dari database akan melalui proses
Base64 decode, kemudian diproses kembali menggunakan
XOR dengan secret key yang sama sehingga menghasilkan
plaintext.

Base64 digunakan untuk mengubah hasil XOR menjadi
format teks, bukan sebagai algoritma enkripsi.

## Alur Proses CRUD
|-----------|----------------------------------------------------|
| Proses    | Keterangan                                         |
|-----------|----------------------------------------------------|
| Create    | Data dienkripsi sebelum disimpan ke database.      |
| Read      | Data didekripsi sebelum ditampilkan pada aplikasi. |
| Update    | Data yang diperbarui akan dienkripsi kembali.      |
| Delete    | Data dihapus berdasarkan ID perangkat.             |
|-----------|----------------------------------------------------|

## Contoh Hasil Enkripsi
|-------------|-------------|---------------------|
| Field       | Plaintext   | Ciphertext (Base64) |
|-------------|-------------|---------------------|
| Hostname    | LAB-RTR-01  | DSUvRDx3Yx8DBQ==    |
| IP Address  | 192.0.2.1   | cF1fR14NAxwC        |
| Vendor      | Nokia       | DwsGAA8=            |
| Lokasi      | Lab A       | DQUPSS8=            |
|-------------|-------------|---------------------|

## Cara Menjalankan Aplikasi

### 1. Install XAMPP

Download dan install XAMPP melalui:

https://www.apachefriends.org/

### 2. Download Project

Download atau clone repository ini, kemudian pindahkan
folder project ke direktori berikut:

C:\xampp\htdocs\crud-stream-xor

### 3. Jalankan XAMPP

Buka XAMPP Control Panel, kemudian jalankan service:

- Apache
- MySQL

### 4. Import Database

Buka phpMyAdmin melalui browser:

```text
http://localhost/phpmyadmin
```

- Buat database dengan nama `db_inventory`.
- Pilih database `db_inventory`.
- Pilih menu Import.
- Pilih file `database/db_inventory.sql`.
- Klik Import.

### 5. Konfigurasi Database

Pastikan konfigurasi pada file `config/database.php`
sudah sesuai dengan konfigurasi MySQL.

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "db_inventory";
```

### 6. Akses Aplikasi

Buka browser dan akses:

http://localhost/crud-stream-xor/

Setelah itu, aplikasi dapat digunakan untuk melakukan
proses CRUD, import, dan export data perangkat jaringan.

## Kesimpulan

Dengan adanya implementasi Stream XOR pada aplikasi ini,
data perangkat tidak langsung disimpan dalam bentuk
plaintext, melainkan dalam bentuk ciphertext.

Data akan didekripsi kembali menggunakan secret key
yang sama ketika ditampilkan pada aplikasi.

Implementasi ini digunakan untuk kebutuhan simulasi
dan pembelajaran kriptografi. Seluruh data yang digunakan
merupakan data dummy. Stream XOR dengan key berulang
tidak direkomendasikan untuk penggunaan production.
