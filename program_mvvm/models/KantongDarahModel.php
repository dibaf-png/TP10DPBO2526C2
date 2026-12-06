<?php
class KantongDarahModel{ //Class model untuk mengelola operasi database (CRUD) pada tabel kantong_darah
	private $db; //Properti untuk menyimpan objek koneksi database PDO (bersifat private)

	public function __construct($db){ //Constructor yang otomatis dijalankan saat objek model dibuat untuk menerima koneksi database
		$this->db = $db; //Menyimpan koneksi database yang diterima ke dalam properti $db
	}

	public function generateId(){ //Method untuk membuat nomor kantong darah baru secara otomatis dan berurutan
		$stmt = $this->db->query("SELECT no_kantong FROM kantong_darah ORDER BY no_kantong DESC LIMIT 1"); //Mengambil 1 nomor kantong terakhir yang paling besar dari database
		$last = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil hasil query dalam bentuk array asosiatif
		if(!$last){ //Mengecek jika tabel kantong_darah masih kosong (belum ada data sama sekali)
			return 'KTG-001'; //Mengembalikan nomor kantong pertama yaitu 'KTG-001'
		}
		$num = (int) substr($last['no_kantong'], 4) + 1; //Mengambil angka setelah karakter ke-4 ('KTG-'), mengubahnya ke integer, lalu ditambah 1
		return 'KTG-' . str_pad((string)$num, 3, '0',STR_PAD_LEFT); //Menggabungkan 'KTG-' dengan angka baru yang diformat 3 digit (contoh: 2 menjadi '002')
	}

	public function getAll(){ //Method untuk mengambil seluruh data kantong darah beserta informasi pendonornya
		$sql = "SELECT kd.*, p.nama_pendonor, p.gol_darah, p.rhesus 
			FROM kantong_darah kd 
			JOIN pendonor p ON kd.id_pendonor = p.id_pendonor
			ORDER BY kd.no_kantong ASC"; //Query SQL dengan INNER JOIN ke tabel pendonor untuk mengambil nama, golongan darah, dan rhesus, diurutkan dari nomor kantong terkecil
		$stmt = $this->db->query($sql); //Menjalankan query SQL secara langsung
		return $stmt->fetchAll(PDO:: FETCH_ASSOC); //Mengembalikan seluruh baris hasil query dalam bentuk array asosiatif
	}

	public function getAvailable(){ //Method untuk mengambil daftar kantong darah yang siap didistribusikan
		//Query SQL untuk memfilter hanya kantong darah yang lulus uji lab ('Lolos') dan stoknya masih ada ('Tersedia')
		$sql = "SELECT kd.*, p.nama_pendonor, p.gol_darah, p.rhesus FROM kantong_darah kd 
			JOIN pendonor p ON kd.id_pendonor = p.id_pendonor 
			WHERE kd.status_uji_lab = 'Lolos' AND kd.status_stok = 'Tersedia'
			ORDER BY kd.no_kantong ASC";
		$stmt = $this->db->query($sql); //Menjalankan query SQL secara langsung
		return $stmt->fetchAll(PDO::FETCH_ASSOC); //Mengembalikan seluruh daftar kantong darah yang memenuhi syarat dalam bentuk array asosiatif
	}

	public function getById(string $id){ //Method untuk mengambil satu data kantong darah spesifik berdasarkan nomor kantongnya
		$stmt = $this->db->prepare("SELECT * FROM kantong_darah WHERE no_kantong = ?"); //Menyiapkan query pencarian aman menggunakan placeholder (?)
		$stmt->execute([$id]); //Menjalankan query dengan memasukkan nilai $id ke dalam placeholder
		$data = $stmt->fetch(PDO::FETCH_ASSOC); //Mengambil satu baris data hasil pencarian
		return $data ?: null; //Mengembalikan data jika ditemukan, atau mengembalikan null jika tidak ada
	}

	public function create(string $no_kantong, string $id_pendonor, string $komponen, int $volume_ml, string $tgl_ambil, string $tgl_kedaluwarsa, string $status_uji_lab, string $status_stok){ //Method untuk menyimpan data kantong darah baru ke database
		//Menyiapkan query INSERT dengan 8 placeholder (?) sesuai kolom tabel
		$sql = "INSERT INTO kantong_darah (no_kantong, id_pendonor, komponen, volume_ml, tgl_ambil, tgl_kedaluwarsa, status_uji_lab, status_stok) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmt = $this->db->prepare($sql); //Mempersiapkan statement SQL agar aman dari SQL Injection
		return $stmt->execute([$no_kantong, $id_pendonor, $komponen, $volume_ml, $tgl_ambil, $tgl_kedaluwarsa, $status_uji_lab, $status_stok]); //Menjalankan query dengan parameter data kantong darah dan mengembalikan nilai true/false
	}

	public function update(string $no_kantong, string $id_pendonor, string $komponen, int $volume_ml, string $tgl_ambil, string $tgl_kedaluwarsa, string $status_uji_lab, string $status_stok){ //Method untuk memperbarui data kantong darah yang sudah ada berdasarkan nomor kantong
		//Menyiapkan query UPDATE untuk mengubah seluruh kolom data kecuali primary key (no_kantong)
		$sql = "UPDATE kantong_darah SET id_pendonor = ?, komponen = ?, volume_ml = ?, tgl_ambil = ?, tgl_kedaluwarsa = ?, status_uji_lab = ?, status_stok = ? 
                WHERE no_kantong = ?"; 
		$stmt= $this->db->prepare($sql); //Mempersiapkan statement SQL
		return $stmt->execute([$id_pendonor, $komponen, $volume_ml, $tgl_ambil, $tgl_kedaluwarsa, $status_uji_lab, $status_stok, $no_kantong]); //Menjalankan query update dengan urutan parameter yang sesuai dengan tanda tanya (?)
	}

	public function delete(string $no_kantong){ //Method untuk menghapus data kantong darah dari database berdasarkan nomor kantong
		$stmt = $this->db->prepare("DELETE FROM kantong_darah WHERE no_kantong = ?"); //Menyiapkan query DELETE aman menggunakan placeholder (?)
		return $stmt->execute([$no_kantong]); //Menjalankan query penghapusan data dan mengembalikan status keberhasilannya (true/false)
	}
}
?>