<?php
class PendonorModel{ //Class model untuk mengelola operasi database (CRUD) pada tabel pendonor
	private $db; //Properti untuk menyimpan objek koneksi database PDO (bersifat private)

	public function __construct($db){ //Constructor yang otomatis dijalankan saat objek model dibuat untuk menerima koneksi database
		$this->db = $db; //Menyimpan koneksi database yang diterima ke dalam properti $db
	}

	public function generateId(){ //Method untuk membuat ID pendonor baru secara otomatis dan berurutan
		$stmt = $this->db->query("SELECT id_pendonor FROM pendonor ORDER BY id_pendonor DESC LIMIT 1"); //Mengambil 1 ID pendonor terakhir yang paling besar dari database
		$last = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil hasil query dalam bentuk array asosiatif
		if(!$last){ //Mengecek jika tabel pendonor masih kosong (belum ada data sama sekali)
			return 'DNR-001'; //Mengembalikan ID pertama yaitu 'DNR-001'
		}
		$num = (int) substr($last['id_pendonor'], 4) + 1; //Mengambil angka setelah karakter ke-4 ('DNR-'), mengubahnya ke integer, lalu ditambah 1
		return 'DNR-' . str_pad((string)$num, 3, '0', STR_PAD_LEFT); //Menggabungkan 'DNR-' dengan angka baru yang diformat 3 digit (contoh: 2 menjadi '002')
	}

	public function getAll(){ //Method untuk mengambil seluruh data pendonor dari tabel pendonor
		$stmt = $this->db->query("SELECT * FROM pendonor ORDER BY id_pendonor ASC"); //Menjalankan query untuk mengambil semua kolom pendonor dan mengurutkannya dari ID terkecil
		return $stmt->fetchAll(PDO::FETCH_ASSOC); //Mengembalikan seluruh baris hasil query dalam bentuk array asosiatif
	}

	public function getById(string $id){ //Method untuk mengambil satu data pendonor spesifik berdasarkan ID pendonornya
		$stmt= $this->db->prepare("SELECT * FROM pendonor WHERE id_pendonor = ?"); //Menyiapkan query pencarian aman menggunakan placeholder (?)
		$stmt->execute([$id]); //Menjalankan query dengan memasukkan nilai $id ke dalam placeholder
		$data = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil satu baris data hasil pencarian
		return $data ?: null; //Mengembalikan data jika ditemukan, atau mengembalikan null jika tidak ada
	}

	public function create(string $id_pendonor, string $nama_pendonor, string $gol_darah, string $rhesus, string $no_hp, ?string $tgl_donor){ //Method untuk menyimpan data pendonor baru ke database (tanggal donor boleh kosong/null)
		if(!empty($tgl_donor)){ //Mengecek apakah tanggal donor diisi dan tidak kosong
			$tgl = $tgl_donor; //Menyimpan nilai tanggal donor ke variabel $tgl jika ada isinya
		}
		else{ //Jika tanggal donor kosong
			$tgl = null; //Mengatur nilai $tgl menjadi null agar sesuai dengan tipe kolom DATE di database
		}
		//Menyiapkan query INSERT dengan 6 placeholder (?) sesuai kolom tabel pendonor
		$stmt = $this->db->prepare("INSERT INTO pendonor (id_pendonor, nama_pendonor, gol_darah, rhesus, no_hp, tgl_donor) VALUES (?, ?, ?, ?, ?, ?)"); 
		return $stmt->execute([$id_pendonor, $nama_pendonor, $gol_darah, $rhesus, $no_hp, $tgl]); //Menjalankan query dengan parameter data pendonor dan mengembalikan nilai true/false
	}

	public function update(string $id_pendonor, string $nama_pendonor, string $gol_darah, string $rhesus, string $no_hp, ?string $tgl_donor){ //Method untuk memperbarui data pendonor yang sudah ada berdasarkan ID pendonor
		if(!empty($tgl_donor)){ //Mengecek apakah input tanggal donor diisi dan tidak kosong
			$tgl = $tgl_donor; //Menyimpan nilai tanggal donor ke variabel $tgl
		}
		else{ //Jika input tanggal donor dikosongkan
			$tgl = null; //Mengatur nilai $tgl menjadi null agar tidak error saat disimpan ke kolom DATE
		}
		//Menyiapkan query UPDATE untuk mengubah data pendonor berdasarkan ID
		$stmt = $this->db->prepare("UPDATE pendonor SET nama_pendonor = ?, gol_darah = ?, rhesus = ?, no_hp = ?, tgl_donor = ? WHERE id_pendonor = ?"); 
		return $stmt->execute([$nama_pendonor, $gol_darah, $rhesus, $no_hp, $tgl, $id_pendonor]); //Menjalankan query update dengan urutan parameter yang sesuai dengan tanda tanya (?)
	}

	public function delete(string $id_pendonor){ //Method untuk menghapus data pendonor dari database berdasarkan ID pendonor
		$stmt = $this->db->prepare("DELETE FROM pendonor WHERE id_pendonor = ?"); //Menyiapkan query DELETE aman menggunakan placeholder (?)
		return $stmt->execute([$id_pendonor]); //Menjalankan query penghapusan data dan mengembalikan status keberhasilannya (true/false)
	}
}
?>