require("dotenv").config();
const express = require("express");
const mysql = require("mysql2/promise");
const swaggerUi = require("swagger-ui-express");
const openapi = require("../docs/openapi.json");

const app = express();
const PORT = process.env.PORT || 3000;

app.use(express.json());

// Koneksi MySQL
const db = mysql.createPool({
    host: process.env.DB_HOST,
    port: process.env.DB_PORT,
    user: process.env.DB_USER,
    password: process.env.DB_PASSWORD,
    database: process.env.DB_NAME
});

// Dokumentasi Swagger
app.use("/api-docs", swaggerUi.serve, swaggerUi.setup(openapi));

// Helper response seragam: { status, message, data }
const kirim = (res, code, message, data = null) =>
    res.status(code).json({ status: code < 400, message, data });

// Validasi body produk
function validasi(body, wajibId) {
    const { id, nama, harga, stok } = body || {};
    const kosong = v => v === undefined || v === null || String(v).trim() === "";
    const errors = [];

    if (wajibId && kosong(id)) errors.push("ID wajib diisi");
    if (kosong(nama)) errors.push("Nama wajib diisi");
    if (kosong(harga)) errors.push("Harga wajib diisi");
    else if (!Number.isInteger(harga) || harga < 0) errors.push("Harga harus bilangan bulat >= 0");
    if (kosong(stok)) errors.push("Stok wajib diisi");
    else if (!Number.isInteger(stok) || stok < 0) errors.push("Stok harus bilangan bulat >= 0");

    return errors;
}

// GET semua produk
app.get("/api/produk", async (req, res) => {
    try {
        const [rows] = await db.query("SELECT * FROM produk ORDER BY id");
        kirim(res, 200, "Daftar produk berhasil diambil", rows);
    } catch (err) {
        console.error(err);
        kirim(res, 500, "Terjadi kesalahan pada server");
    }
});

// GET produk berdasarkan ID
app.get("/api/produk/:id", async (req, res) => {
    try {
        const [rows] = await db.query("SELECT * FROM produk WHERE id = ?", [req.params.id]);
        if (rows.length === 0) return kirim(res, 404, "Produk tidak ditemukan");
        kirim(res, 200, "Detail produk berhasil diambil", rows[0]);
    } catch (err) {
        console.error(err);
        kirim(res, 500, "Terjadi kesalahan pada server");
    }
});

// POST tambah produk
app.post("/api/produk", async (req, res) => {
    try {
        const errors = validasi(req.body, true);
        if (errors.length) return kirim(res, 400, errors.join(", "));

        const { id, nama, harga, stok } = req.body;

        const [ada] = await db.query("SELECT id FROM produk WHERE id = ?", [id]);
        if (ada.length) return kirim(res, 400, "ID produk sudah digunakan");

        await db.query(
            "INSERT INTO produk (id, nama, harga, stok) VALUES (?, ?, ?, ?)",
            [id, nama, harga, stok]
        );
        kirim(res, 201, "Produk berhasil ditambahkan", { id, nama, harga, stok });
    } catch (err) {
        console.error(err);
        kirim(res, 500, "Terjadi kesalahan pada server");
    }
});

// PUT ubah produk
app.put("/api/produk/:id", async (req, res) => {
    try {
        const errors = validasi(req.body, false);
        if (errors.length) return kirim(res, 400, errors.join(", "));

        const [ada] = await db.query("SELECT id FROM produk WHERE id = ?", [req.params.id]);
        if (ada.length === 0) return kirim(res, 404, "Produk tidak ditemukan");

        const { nama, harga, stok } = req.body;
        await db.query(
            "UPDATE produk SET nama = ?, harga = ?, stok = ? WHERE id = ?",
            [nama, harga, stok, req.params.id]
        );
        kirim(res, 200, "Produk berhasil diubah", { id: req.params.id, nama, harga, stok });
    } catch (err) {
        console.error(err);
        kirim(res, 500, "Terjadi kesalahan pada server");
    }
});

// DELETE hapus produk
app.delete("/api/produk/:id", async (req, res) => {
    try {
        const [rows] = await db.query("SELECT * FROM produk WHERE id = ?", [req.params.id]);
        if (rows.length === 0) return kirim(res, 404, "Produk tidak ditemukan");

        await db.query("DELETE FROM produk WHERE id = ?", [req.params.id]);
        kirim(res, 200, "Produk berhasil dihapus", rows[0]);
    } catch (err) {
        console.error(err);
        kirim(res, 500, "Terjadi kesalahan pada server");
    }
});

// Error handler (mis. JSON body rusak -> 400)
app.use((err, req, res, next) => {
    if (err.type === "entity.parse.failed") {
        return kirim(res, 400, "Format JSON tidak valid");
    }
    console.error(err);
    kirim(res, 500, "Terjadi kesalahan pada server");
});

app.listen(PORT, () => {
    console.log(`Server berjalan di http://localhost:${PORT}`);
    console.log(`Dokumentasi di http://localhost:${PORT}/api-docs`);
});
