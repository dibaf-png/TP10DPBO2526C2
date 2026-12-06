<?php
class PendonorViewModel{ //Class ViewModel sebagai penghubung antara Model (data) dan View (tampilan HTML) untuk entitas pendonor
	private $model; //Properti untuk menyimpan instance PendonorModel (bersifat private)

	public function __construct($model){ //Constructor yang dijalankan saat objek ViewModel dibuat untuk menerima model pendonor
		$this->model = $model; //Menyimpan PendonorModel ke properti $model
	}

	public function renderList(string $viewPath){ //Method untuk menyiapkan data tabel daftar pendonor dan merendernya ke template HTML daftar
		$pendonors = $this->model->getAll(); //Mengambil seluruh data pendonor dari database melalui model
		$rowsHtml = ''; //Menyiapkan variabel string kosong untuk menampung barisan tag <tr> tabel HTML

		foreach ($pendonors as $item) { //Melakukan perulangan untuk setiap baris data pendonor yang ditemukan
			$id = $this->escape((string) $item['id_pendonor']); //Mengamankan string ID pendonor dari serangan XSS
			$nama = $this->escape((string) $item['nama_pendonor']); //Mengamankan string nama pendonor
			$gol = $this->escape((string) $item['gol_darah'] . $item['rhesus']); //Menggabungkan golongan darah dan rhesus (contoh: O+) lalu mengamankannya
			$hp = $this->escape((string) $item['no_hp']); //Mengamankan string nomor HP pendonor

			if(!empty($item['tgl_donor'])){ //Mengecek jika pendonor sudah memiliki catatan tanggal donor (tidak kosong)
				$tgl = $this->escape((string) $item['tgl_donor']) . '<span class ="badge bg-success ms-1">Sudah Donor</span>'; //Menampilkan tanggal donor disertai badge hijau bertuliskan 'Sudah Donor'
			}
			else{ //Jika tanggal donor masih kosong (null)
				$tgl = '<span class="badge bg-warning text-dark">Calon Pendonor</span>'; //Menampilkan badge kuning bertuliskan 'Calon Pendonor'
			}

			//Menyusun baris tabel HTML lengkap beserta badge golongan darah, status donor, dan tombol aksi Edit serta Hapus
			$rowsHtml .=
			"<tr>
                <td class='fw-bold'>{$id}</td>
                <td>{$nama}</td>
                <td><span class='badge bg-danger'>{$gol}</span></td>
                <td>{$hp}</td>
                <td>{$tgl}</td>
                <td>
                    <a href='index.php?entity=pendonor&action=edit&id={$id}' class='btn btn-warning btn-sm'>Edit</a>
                    <a href='index.php?entity=pendonor&action=delete&id={$id}' class='btn btn-danger btn-sm' onclick=\"return confirm('Yakin hapus pendonor {$nama}?')\">Hapus</a>
                </td>
            </tr>";
		}
		return $this->renderView($viewPath, [
			'{{rows}}' => $rowsHtml ?: '<tr><td colspan="6" class="text-center text-muted">Belum ada data pendonor.</td></tr>'
		]); //Merender template HTML dengan mengganti placeholder {{rows}} (jika data kosong, tampilkan pesan tabel kosong)
	}

	public function renderForm(string $viewPath, ?string $id = null){ //Method untuk menyiapkan dan merender halaman form (bisa untuk mode Tambah baru atau Edit data)
		$pendonor = $id !== null ? $this->model->getById($id) : null; //Mengambil data pendonor lama jika parameter $id dikirim (mode Edit), atau null jika mode Tambah
		$isEdit = $pendonor !== null; //Menentukan status mode saat ini (true jika sedang Edit, false jika Tambah baru)

		$idPendonor = $isEdit ? $this->escape((string) $pendonor['id_pendonor']) : $this->model->generateId(); //Memakai ID lama jika Edit, atau membuat ID otomatis baru jika Tambah
		$namaPendonor = $isEdit ? $this->escape((string) $pendonor['nama_pendonor']) : ''; //Mengisi input nama pendonor dengan data lama jika Edit, atau kosong jika Tambah
		$noHp = $isEdit ? $this->escape((string) $pendonor['no_hp']) : ''; //Mengisi input nomor HP dengan data lama jika Edit, atau kosong jika Tambah
		$tglDonor = ($isEdit && !empty($pendonor['tgl_donor'])) ? $this->escape((string) $pendonor['tgl_donor']) : ''; //Mengisi tanggal donor jika mode Edit dan datanya tidak kosong, selain itu dikosongkan
		$selectedGol = $isEdit ? $this->escape((string) $pendonor['gol_darah']) : ''; //Menyimpan golongan darah yang tersimpan sebelumnya jika mode Edit
		$selectedRhesus = $isEdit ? $this->escape((string) $pendonor['rhesus']) : ''; //Menyimpan nilai rhesus yang tersimpan sebelumnya jika mode Edit

		$golOptions = ''; //Menyiapkan variabel string kosong untuk menampung opsi dropdown golongan darah
		foreach(['A', 'B', 'AB', 'O'] as $gol){ //Melakukan perulangan untuk setiap jenis golongan darah standar
			$sel = ($gol === $selectedGol) ? 'selected' : ''; //Menambahkan atribut 'selected' jika opsi cocok dengan data lama pada mode Edit
			$golOptions .= "<option value='{$gol}' {$sel}>{$gol}</option>"; //Menambahkan opsi golongan darah ke dalam daftar dropdown
		}

		$rhesusOptions = ''; //Menyiapkan variabel string kosong untuk menampung opsi dropdown rhesus
		foreach(['+' => 'Positif (+)', '-' => 'Negatif (-)'] as $val => $label){ //Melakukan perulangan pasangan nilai ('+'/'-') dan label tampilan rhesus
			$sel = ($val === $selectedRhesus) ? 'selected' : ''; //Menambahkan atribut 'selected' jika nilai rhesus cocok dengan data lama pada mode Edit
			$rhesusOptions .= "<option value='{$val}' {$sel}>{$label}</option>"; //Menambahkan opsi rhesus ke dalam daftar dropdown
		}

		//Merender template form HTML dengan mengganti seluruh placeholder menggunakan data yang sudah disiapkan
		return $this->renderView($viewPath, [
            '{{form_title}}' => $isEdit ? 'Edit Data Pendonor' : 'Tambah Pendonor Baru',
            '{{action_url}}' => $isEdit ? "index.php?entity=pendonor&action=update&id={$idPendonor}" : 'index.php?entity=pendonor&action=store',
            '{{id_pendonor}}' => $idPendonor,
            '{{nama_pendonor}}' => $namaPendonor,
            '{{gol_darah_options}}' => $golOptions,
            '{{rhesus_options}}' => $rhesusOptions,
            '{{no_hp}}' => $noHp,
            '{{tgl_donor}}' => $tglDonor,
        ]);
	}

	public function addPendonor(string $id_pendonor, string $nama_pendonor, string $gol_darah, string $rhesus, string $no_hp, ?string $tgl_donor): bool { //Method perantara untuk meneruskan perintah tambah data pendonor ke Model
        return $this->model->create($id_pendonor, $nama_pendonor, $gol_darah, $rhesus, $no_hp, $tgl_donor); //Memanggil method create() pada PendonorModel dan mengembalikan hasil boolean
    }

    public function updatePendonor(string $id_pendonor, string $nama_pendonor, string $gol_darah, string $rhesus, string $no_hp, ?string $tgl_donor): bool { //Method perantara untuk meneruskan perintah ubah data pendonor ke Model
        return $this->model->update($id_pendonor, $nama_pendonor, $gol_darah, $rhesus, $no_hp, $tgl_donor); //Memanggil method update() pada PendonorModel dan mengembalikan hasil boolean
    }

    public function deletePendonor(string $id): bool { //Method perantara untuk meneruskan perintah hapus data pendonor ke Model
        return $this->model->delete($id); //Memanggil method delete() pada PendonorModel dan mengembalikan hasil boolean
    }

    private function renderView(string $viewPath, array $bindings): string { //Method pembantu (private) untuk menggabungkan file template HTML konten dengan template utama layout.html
        $content = str_replace(array_keys($bindings), array_values($bindings), (string) file_get_contents($viewPath)); //Membaca file HTML halaman spesifik dan mengganti semua placeholder {{...}} dengan nilai aslinya
        $layoutPath = dirname($viewPath) . '/layout.html'; //Menentukan lokasi file kerangka utama layout.html di folder yang sama dengan $viewPath
        return str_replace('{{content}}', $content, (string) file_get_contents($layoutPath)); //Memasukkan konten halaman ke dalam placeholder {{content}} pada layout.html lalu mengembalikannya
    }

    private function escape(string $value): string { //Method pembantu (private) untuk membersihkan string sebelum ditampilkan ke HTML
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); //Mengubah karakter khusus HTML (<, >, &, ", ') menjadi entitas aman untuk mencegah serangan XSS
    }

}
?>