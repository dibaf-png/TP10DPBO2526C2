<?php
class RumahSakitModel{ //Class model untuk mengelola operasi database (CRUD) pada tabel rumah_sakit
	private $db; //Properti untuk menyimpan objek koneksi database PDO (bersifat private)

	public function __construct($db){ //Constructor yang otomatis dijalankan saat objek model dibuat untuk menerima koneksi database
		$this->db = $db; //Menyimpan koneksi database yang diterima ke dalam properti $db
	}

	public function generateId(){ //Method untuk membuat ID rumah sakit baru secara otomatis dan berurutan
		$stmt = $this->db->query("SELECT id_rs FROM rumah_sakit ORDER BY id_rs DESC LIMIT 1"); //Mengambil 1 ID rumah sakit terakhir yang paling besar dari database
		$last = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil hasil query dalam bentuk array asosiatif
		if(!$last){ //Mengecek jika tabel rumah_sakit masih kosong (belum ada data sama sekali)
			return 'RS-001'; //Mengembalikan ID pertama yaitu 'RS-001'
		}
		$num = (int) substr($last['id_rs'], 3) + 1; //Mengambil angka setelah karakter ke-3 ('RS-'), mengubahnya ke integer, lalu ditambah 1
		return 'RS-' . str_pad((string)$num, 3, '0', STR_PAD_LEFT); //Menggabungkan 'RS-' dengan angka baru yang diformat 3 digit (contoh: 2 menjadi '002')
	}

	public function getAll(){ //Method untuk mengambil seluruh data rumah sakit dari tabel rumah_sakit
		$stmt = $this->db->query("SELECT * FROM rumah_sakit ORDER BY id_rs ASC"); //Menjalankan query untuk mengambil semua kolom rumah sakit dan mengurutkannya dari ID terkecil
		return $stmt->fetchAll(PDO:: FETCH_ASSOC); //Mengembalikan seluruh baris hasil query dalam bentuk array asosiatif
	}

	public function getById(string $id){ //Method untuk mengambil satu data rumah sakit spesifik berdasarkan ID rumah sakitnya
		$stmt = $this->db->prepare("SELECT * FROM rumah_sakit WHERE id_rs = ?"); //Menyiapkan query pencarian aman menggunakan placeholder (?)
		$stmt->execute([$id]); //Menjalankan query dengan memasukkan nilai $id ke dalam placeholder
		$data = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil satu baris data hasil pencarian
		return $data ?: null; //Mengembalikan data jika ditemukan, atau mengembalikan null jika tidak ada
	}

	public function create(string $id_rs, string $nama_rs, string $kota, string $kontak_bank_darah){ //Method untuk menyimpan data rumah sakit baru ke database
		$stmt = $this->db->prepare("INSERT INTO rumah_sakit (id_rs, nama_rs, kota, kontak_bank_darah) VALUES (?, ?, ?, ?)"); //Menyiapkan query INSERT dengan 4 placeholder (?) sesuai kolom tabel rumah_sakit
		return $stmt->execute([$id_rs, $nama_rs, $kota, $kontak_bank_darah]); //Menjalankan query dengan parameter data rumah sakit dan mengembalikan nilai true/false
	}

	public function update(string $id_rs, string $nama_rs, string $kota, string $kontak_bank_darah){ //Method untuk memperbarui data rumah sakit yang sudah ada berdasarkan ID rumah sakit
		$stmt= $this->db->prepare("UPDATE rumah_sakit SET nama_rs = ?, kota = ?, kontak_bank_darah = ? WHERE id_rs = ?"); //Menyiapkan query UPDATE untuk mengubah data rumah sakit berdasarkan ID
		return $stmt->execute([$nama_rs, $kota, $kontak_bank_darah, $id_rs]); //Menjalankan query update dengan urutan parameter yang sesuai dengan tanda tanya (?)
	}

	public function delete(string $id){ //Method untuk menghapus data rumah sakit dari database berdasarkan ID rumah sakit
		$stmt = $this->db->prepare("DELETE FROM rumah_sakit WHERE id_rs = ?"); //Menyiapkan query DELETE aman menggunakan placeholder (?)
		return $stmt->execute([$id]); //Menjalankan query penghapusan data dan mengembalikan status keberhasilannya (true/false)
	}
}
?>