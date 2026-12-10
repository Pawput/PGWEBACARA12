
# WEBGIS PERSEBARAN INDUSTRI KABUPATEN BANTUL

## 1. Deskripsi

WebGIS Persebaran Industri Kabupaten Bantul merupakan sistem informasi geografis berbasis web untuk menampilkan persebaran lokasi industri di Kabupaten Bantul.

Aplikasi menggunakan PHP, MySQL, LeafletJS, OpenStreetMap, dan GeoServer.

## 2. Teknologi

- PHP
- MySQL
- LeafletJS
- OpenStreetMap
- GeoServer
- HTML
- CSS
- JavaScript

## 3. Struktur Proyek

```text
ACARA12/
├── assets/
│   ├── map.js
│   └── style.css
├── config/
│   └── koneksi.php
├── database/
│   └── database.sql
├── index.html
├── index.php
└── README.md
```

## 4. Konfigurasi Database

Nama database: `db_industri_bantul`

Nama tabel: `industri`

Kolom:
- id
- nama
- jenis
- latitude
- longitude

## 5. Konfigurasi GeoServer

Alamat GeoServer: `http://localhost:8080/geoserver`

Workspace: `pgweb`

Store: `mysql_industri_bantul`

Layer industri: `pgweb:industri_bantul`

Layer administrasi: `pgweb:Bantul_Admin_Kec`

## 6. Menjalankan Aplikasi

1. Aktifkan Apache dan MySQL melalui Laragon.
2. Pastikan GeoServer sudah berjalan.
3. Pastikan database `db_industri_bantul` tersedia.
4. Pastikan tabel `industri` berisi data.
5. Buka browser.
6. Masukkan alamat `http://localhost/acara12/`.

## 7. Fitur Aplikasi

- Menampilkan statistik jumlah industri.
- Menampilkan jumlah jenis industri.
- Menampilkan jumlah data yang memiliki koordinat.
- Menampilkan peta interaktif.
- Menampilkan batas administrasi kecamatan.
- Menampilkan titik persebaran industri.
- Menampilkan informasi industri melalui popup.
- Menampilkan tabel data industri.
- Melakukan pencarian data.
- Melakukan pagination tabel.

## 8. Sumber Data

Data industri diambil dari database MySQL `db_industri_bantul` pada tabel `industri`.

Layer administrasi dan layer industri GeoServer menggunakan workspace `pgweb`.
