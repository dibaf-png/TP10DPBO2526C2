<?php
class Database{ //Class ini mengatur konfigurasi dan proses koneksi ke database
	private $host = "localhost"; //Nama host server database (bersifat private)
	private $database = "db_mvvm"; //Nama database (bersifat private)
	private $username = "root"; //Nama username default MySQL (bersifat private)
	private $password = ""; //Password default MySQL (kosong), (bersifat private)
	private $conn; //Properti untuk menyimpan objek koneksi database (bersifat private)

	public function getConnection(){ //Method untuk membuka dan mengembalikan koneksi database 
		$this -> conn= null; //Mengosongkan terlebih dahulu koneksi sebelum menyambung 

		try{ //Mulai blok percobaan koneksi (menangkap error jika gagal)
			$this->conn= new PDO("mysql:host=" . $this->host . ";dbname=" . $this->database . ";charset=utf8mb4", $this->username, $this->password); //Membuka koneksi baru ke MySQL memakai PDO dengan alamat, nama, user, dan password database
			$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO:: ERRMODE_EXCEPTION); //Mengatur agar PHP memunculkan pesan error yang jelas jika ada perintah SQL yang salah
			$this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO:: FETCH_ASSOC); //Mengatur agar setiap data yang diambil otomatis berbentuk array asosiatif
		}
		catch(PDOException $e){ //Menangkap error jika koneksi ke database gagal tersambung
			echo "Connection Failed" . $e->getMassage(); //Menampilkan pesan ke layar
		}
		return $this->conn; //Mengembalikan koneksi
	}
}
?>