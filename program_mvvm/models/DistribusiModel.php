<?php
class DistribusiModel{ //Class model untuk mengelola operasi database (CRUD) pada tabel distribusi_darah
    private $db; //Properti untuk menyimpan objek koneksi database PDO (bersifat private)

    public function __construct($db){ //Constructor yang otomatis dijalankan saat objek model dibuat untuk menerima koneksi database
        $this->db = $db; //Menyimpan koneksi database yang diterima ke dalam properti $db
    }

    public function generateId(){ //Method untuk membuat ID distribusi baru secara otomatis dan berurutan
        $stmt = $this->db->query("SELECT id_distribusi FROM distribusi_darah ORDER BY id_distribusi DESC LIMIT 1"); //Mengambil 1 ID distribusi terakhir yang paling besar dari database
        $last = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil hasil query dalam bentuk array asosiatif
        if(!$last){ //Mengecek jika tabel distribusi_darah masih kosong (belum ada data sama sekali)
            return 'DST-001'; //Mengembalikan ID pertama yaitu 'DST-001'
        }
        $num = (int) substr($last['id_distribusi'], 4) + 1; //Mengambil angka setelah karakter ke-4 ('DST-'), mengubahnya ke integer, lalu ditambah 1
        return 'DST-' . str_pad((string)$num, 3, '0',STR_PAD_LEFT); //Menggabungkan 'DST-' dengan angka baru yang diformat 3 digit (contoh: 2 menjadi '002')
    }

    public function getAll(){ //Method untuk mengambil semua data distribusi beserta detail kantong darah, pendonor, dan rumah sakit
        //Query SQL dengan INNER JOIN ke 3 tabel lain untuk mendapatkan info lengkap dan diurutkan dari ID terkecil
        $sql = "SELECT d.*, kd.komponen, p.gol_darah, p.rhesus, r.nama_rs 
            FROM distribusi_darah d 
            JOIN kantong_darah kd ON d.no_kantong = kd.no_kantong
            JOIN pendonor p ON kd.id_pendonor = p.id_pendonor
            JOIN rumah_sakit r ON d.id_rs = r.id_rs
            ORDER BY d.id_distribusi ASC";
        $stmt = $this->db->query($sql); //Menjalankan query SQL secara langsung
        return $stmt->fetchAll(PDO:: FETCH_ASSOC); //Mengembalikan seluruh baris hasil query dalam bentuk array asosiatif
    }

    public function getById(string $id){ //Method untuk mengambil satu data distribusi spesifik berdasarkan ID distribusinya
        $stmt = $this->db->prepare("SELECT * FROM distribusi_darah WHERE id_distribusi = ?"); //Menyiapkan query pencarian aman menggunakan placeholder (?)
        $stmt->execute([$id]); //Menjalankan query dengan memasukkan nilai $id ke dalam placeholder
        $data = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil satu baris data hasil pencarian
        return $data ?: null; //Mengembalikan data jika ditemukan, atau mengembalikan null jika tidak ada
    }

    public function create(string $id_distribusi, string $no_kantong, string $id_rs, string $nama_pasien, string $petugas_jaga){ //Method untuk menyimpan data distribusi baru sekaligus mengubah status kantong darah
        $this->db->beginTransaction(); //Memulai transaksi database agar semua query di bawah berjalan sebagai satu kesatuan
        try{ //Mulai blok percobaan eksekusi query
            $stmt = $this->db->prepare("INSERT INTO distribusi_darah (id_distribusi, no_kantong, id_rs, nama_pasien, petugas_jaga) VALUES (?, ?, ?, ?, ?)"); //Menyiapkan query untuk menambahkan data baru ke tabel distribusi_darah
            $stmt->execute([$id_distribusi, $no_kantong, $id_rs, $nama_pasien, $petugas_jaga]); //Menjalankan query insert dengan parameter data distribusi

            $upd = $this->db->prepare("UPDATE kantong_darah SET status_stok = 'Terkirim' WHERE no_kantong = ?"); //Menyiapkan query untuk mengubah status kantong darah menjadi 'Terkirim'
            $upd->execute([$no_kantong]); //Menjalankan query update status pada nomor kantong darah yang dipilih

            return $this->db->commit(); //Menyimpan semua perubahan secara permanen ke database jika kedua query berhasil
        } 
        catch (Exception $e) { //Menangkap error jika salah satu query di dalam blok try gagal
            $this->db->rollBack(); //Membatalkan semua perubahan database yang sempat dijalankan dalam transaksi ini
            throw $e; //Melempar kembali error agar bisa ditangani oleh pemanggil (ViewModel/Controller)
        }
    }

    public function update(string $id_distribusi, string $no_kantong, string $id_rs, string $nama_pasien, string $petugas_jaga){ //Method untuk memperbarui data distribusi yang sudah ada
        $this->db->beginTransaction(); //Memulai transaksi database agar perubahan data dan stok tetap sinkron
        try{ //Mulai blok percobaan eksekusi query
            $old = $this->getById($id_distribusi); //Mengambil data distribusi lama sebelum diubah untuk mengecek nomor kantong sebelumnya
            if ($old && $old['no_kantong'] !== $no_kantong){ //Mengecek apakah data lama ada dan nomor kantong darah diganti dengan yang baru
                $rst = $this->db->prepare("UPDATE kantong_darah SET status_stok = 'Tersedia' WHERE no_kantong = ?"); //Menyiapkan query untuk mengembalikan status kantong lama menjadi 'Tersedia'
                $rst->execute([$old['no_kantong']]); //Menjalankan update pada nomor kantong darah yang lama
                $set = $this->db->prepare("UPDATE kantong_darah SET status_stok = 'Terkirim' WHERE no_kantong = ?"); //Menyiapkan query untuk mengubah status kantong baru menjadi 'Terkirim'
                $set->execute([$no_kantong]); //Menjalankan update pada nomor kantong darah yang baru
            }

            $stmt = $this->db->prepare("UPDATE distribusi_darah SET no_kantong = ?, id_rs = ?, nama_pasien = ?, petugas_jaga = ? WHERE id_distribusi = ?"); //Menyiapkan query untuk memperbarui data pada tabel distribusi_darah
            $stmt->execute([$no_kantong, $id_rs, $nama_pasien, $petugas_jaga, $id_distribusi]); //Menjalankan query update dengan data yang baru

            return $this->db->commit(); //Menyimpan seluruh perubahan ke database secara permanen
        } 
        catch (Exception $e){ //Menangkap error jika terjadi kegagalan saat proses update
            $this->db->rollBack(); //Membatalkan semua perubahan dalam transaksi agar data tidak rusak/setengah berubah
            throw $e; //Melempar kembali error ke bagian pemanggil
        }
    }

    public function delete(string $id_distribusi){ //Method untuk menghapus data distribusi sekaligus mengembalikan status stok kantong darah
        $this->db->beginTransaction(); //Memulai transaksi database
        try { //Mulai blok percobaan eksekusi query
            $old = $this->getById($id_distribusi); //Mengambil data distribusi yang akan dihapus untuk mengetahui nomor kantong darahnya
            $stmt = $this->db->prepare("DELETE FROM distribusi_darah WHERE id_distribusi = ?"); //Menyiapkan query hapus data berdasarkan ID distribusi
            $stmt->execute([$id_distribusi]); //Menjalankan query hapus data dari tabel distribusi_darah
            if ($old) { //Mengecek jika data yang dihapus memang ditemukan sebelumnya
                $upd = $this->db->prepare("UPDATE kantong_darah SET status_stok = 'Tersedia' WHERE no_kantong = ?"); //Menyiapkan query untuk mengembalikan status kantong darah menjadi 'Tersedia'
                $upd->execute([$old['no_kantong']]); //Menjalankan update status pada nomor kantong darah terkait
            }

            return $this->db->commit(); //Menyimpan perubahan penghapusan dan pembaruan stok secara permanen
        } 
        catch (Exception $e){ //Menangkap error jika proses hapus atau update stok gagal
            $this->db->rollBack(); //Membatalkan penghapusan dan perubahan status kantong darah
            throw $e; //Melempar kembali error ke bagian pemanggil
        }
    }
}
?>