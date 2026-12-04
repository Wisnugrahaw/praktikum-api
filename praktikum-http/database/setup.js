require("dotenv").config({ path: require("path").resolve(__dirname, "../.env") });
const mysql = require("mysql2/promise");
const fs = require("fs");
const path = require("path");

async function setup() {
    try {
        const conn = await mysql.createConnection({
            host: process.env.DB_HOST || "127.0.0.1",
            port: parseInt(process.env.DB_PORT) || 3306,
            user: process.env.DB_USER || "root",
            password: process.env.DB_PASSWORD || "",
            multipleStatements: true
        });

        console.log("Koneksi ke server MySQL berhasil!");

        const sqlPath = path.join(__dirname, "schema.sql");
        const sql = fs.readFileSync(sqlPath, "utf8");

        await conn.query(sql);
        console.log("schema.sql berhasil dieksekusi!");

        const [rows] = await conn.query("SELECT COUNT(*) AS total FROM praktikum_http.produk");
        console.log(`Jumlah produk di tabel praktikum_http.produk: ${rows[0].total}`);

        await conn.end();
    } catch (err) {
        if (err.code === "ER_ACCESS_DENIED_ERROR") {
            console.error("Gagal: Akses MySQL ditolak (password di .env belum diisi atau tidak cocok).");
        } else {
            console.error("Error setup database:", err.message);
        }
        process.exit(1);
    }
}

setup();
