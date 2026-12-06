<?php
class DistribusiViewModel{ //Class ViewModel sebagai penghubung antara Model (data) dan View (tampilan HTML) untuk entitas distribusi
    private $model; //Properti untuk menyimpan instance DistribusiModel (bersifat private)
    private $kantongModel; //Properti untuk menyimpan instance KantongDarahModel guna mengambil stok kantong darah (bersifat private)
    private $rsModel; //Properti untuk menyimpan instance RumahSakitModel guna mengambil daftar rumah sakit tujuan (bersifat private)

    public function __construct($model, $kantongModel, $rsModel){ //Constructor yang dijalankan saat objek ViewModel dibuat untuk menyuntikkan ketiga model
        $this->model = $model; //Menyimpan DistribusiModel ke properti $model
        $this->kantongModel = $kantongModel; //Menyimpan KantongDarahModel ke properti $kantongModel
        $this->rsModel = $rsModel; //Menyimpan RumahSakitModel ke properti $rsModel
    }

    
    public function renderList(string $viewPath){ //Method untuk menyiapkan data tabel riwayat distribusi dan merendernya ke template HTML daftar
        $distribusis = $this->model->getAll(); //Mengambil seluruh data distribusi dari database melalui model
        $rowsHtml = ''; //Menyiapkan variabel string kosong untuk menampung barisan tag <tr> tabel HTML

        foreach ($distribusis as $item){ //Melakukan perulangan untuk setiap baris data distribusi yang ditemukan
            $id = $this->escape((string) $item['id_distribusi']); //Mengamankan string ID distribusi dari serangan XSS
            $noKantong = $this->escape((string) $item['no_kantong']); //Mengamankan string nomor kantong darah
            $gol = $this->escape((string) ($item['gol_darah'] . $item['rhesus'])); //Menggabungkan golongan darah dan rhesus (contoh: A+) lalu mengamankannya
            $komponen = $this->escape((string) $item['komponen']); //Mengamankan string jenis komponen darah (contoh: PRC, WB)
            $kantong = "{$noKantong} <span class='badge bg-danger'>{$gol}</span> <small class='text-muted'>({$komponen})</small>"; //Memformat tampilan info kantong darah dengan badge warna merah untuk golongan darah
            $rs = $this->escape((string) $item['nama_rs']); //Mengamankan string nama rumah sakit tujuan
            $pasien = $this->escape((string) $item['nama_pasien']); //Mengamankan string nama pasien penerima
            $tgl = $this->escape((string) $item['tgl_kirim']); //Mengamankan string tanggal dan waktu pengiriman darah
            $petugas = $this->escape((string) $item['petugas_jaga']); //Mengamankan string nama petugas jaga yang memproses distribusi

            //Menyusun baris tabel HTML lengkap beserta tombol aksi Edit dan Hapus (dengan pop-up konfirmasi JavaScript)
            $rowsHtml .= "<tr>
                <td class='fw-bold'>{$id}</td>
                <td>{$kantong}</td>
                <td>{$rs}</td>
                <td>{$pasien}</td>
                <td><small>{$tgl}</small></td>
                <td>{$petugas}</td>
                <td>
                    <a href='index.php?entity=distribusi&action=edit&id={$id}' class='btn btn-warning btn-sm'>Edit</a>
                    <a href='index.php?entity=distribusi&action=delete&id={$id}' class='btn btn-danger btn-sm' onclick=\"return confirm('Batalkan distribusi {$id}? Stok kantong akan kembali Tersedia.')\">Hapus</a>
                </td>
            </tr>";
        }

        //Merender template HTML dengan mengganti placeholder {{rows}} (jika data kosong, tampilkan pesan tabel kosong)
        return $this->renderView($viewPath, [
            '{{rows}}' => $rowsHtml ?: '<tr><td colspan="7" class="text-center text-muted">Belum ada riwayat distribusi darah.</td></tr>',
        ]);
    }

    public function renderForm(string $viewPath, ?string $id = null): string{ //Method untuk menyiapkan dan merender halaman form (bisa untuk mode Tambah baru atau Edit data)
        $distribusi = $id !== null ? $this->model->getById($id) : null; //Mengambil data distribusi lama jika parameter $id dikirim (mode Edit), atau null jika mode Tambah
        $isEdit = $distribusi !== null; //Menentukan status mode saat ini (true jika sedang Edit, false jika Tambah baru)

        $idDistribusi = $isEdit ? $this->escape((string) $distribusi['id_distribusi']) : $this->model->generateId(); //Memakai ID lama jika Edit, atau membuat ID otomatis baru jika Tambah
        $namaPasien = $isEdit ? $this->escape((string) $distribusi['nama_pasien']) : ''; //Mengisi input nama pasien dengan data lama jika Edit, atau kosong jika Tambah
        $petugasJaga = $isEdit ? $this->escape((string) $distribusi['petugas_jaga']) : ''; //Mengisi input petugas jaga dengan data lama jika Edit, atau kosong jika Tambah

        $kantongOptions = ''; //Menyiapkan variabel string kosong untuk menampung opsi dropdown <option> kantong darah
        $availableKantong = $this->kantongModel->getAvailable(); //Mengambil daftar semua kantong darah yang lulus uji lab dan stoknya tersedia

        if ($isEdit) { //Mengecek jika form sedang dalam mode Edit
            $currentKantong = $this->kantongModel->getById($distribusi['no_kantong']); //Mengambil data kantong darah yang saat ini sedang dipakai pada transaksi distribusi ini
            if ($currentKantong) { //Jika data kantong saat ini ditemukan di database
                $currNo = $this->escape((string) $currentKantong['no_kantong']); //Mengamankan nomor kantong saat ini
                $currLabel = $this->escape((string) ($currentKantong['no_kantong'] . ' (' . $currentKantong['komponen'] . ' - Saat Ini)')); //Membuat teks label khusus penanda kantong yang sedang terpilih
                $kantongOptions .= "<option value='{$currNo}' selected>{$currLabel}</option>"; //Menambahkan kantong saat ini sebagai opsi pertama dan otomatis terpilih (selected)
            }
        }

        foreach ($availableKantong as $k) { //Melakukan perulangan untuk setiap kantong darah yang berstatus 'Tersedia'
            if ($isEdit && $k['no_kantong'] === $distribusi['no_kantong']) continue; //Melewati kantong yang sama jika sudah ditambahkan di blok mode Edit di atas agar tidak duplikat
            $valNo = $this->escape((string) $k['no_kantong']); //Mengamankan nomor kantong untuk atribut value <option>
            $label = $this->escape((string) ($k['no_kantong'] . ' - Gol. ' . $k['gol_darah'] . $k['rhesus'] . ' (' . $k['komponen'] . ', ' . $k['volume_ml'] . ' ml)')); //Memformat teks label opsi kantong darah secara informatif
            $kantongOptions .= "<option value='{$valNo}'>{$label}</option>"; //Menambahkan opsi kantong darah tersedia ke dalam daftar dropdown
        }

        if ($kantongOptions === '') { //Mengecek jika tidak ada kantong darah yang bisa dipilih
            $kantongOptions = "<option value='' disabled selected>-- Tidak ada stok kantong yang Lolos & Tersedia --</option>"; //Menampilkan pesan informasi pada dropdown jika stok kosong
        }

        $rsOptions = ''; //Menyiapkan variabel string kosong untuk menampung opsi dropdown <option> rumah sakit
        foreach ($this->rsModel->getAll() as $r) { //Melakukan perulangan untuk seluruh data rumah sakit dari database
            $sel = ($isEdit && $r['id_rs'] === $distribusi['id_rs']) ? 'selected' : ''; //Menambahkan atribut 'selected' jika ID rumah sakit cocok dengan data lama pada mode Edit
            $valRs = $this->escape((string) $r['id_rs']); //Mengamankan ID rumah sakit untuk atribut value <option>
            $label = $this->escape((string) ($r['id_rs'] . ' - ' . $r['nama_rs'] . ' (' . $r['kota'] . ')')); //Memformat teks label opsi rumah sakit (ID, Nama RS, dan Kota)
            $rsOptions .= "<option value='{$valRs}' {$sel}>{$label}</option>"; //Menambahkan opsi rumah sakit ke dalam daftar dropdown
        }

        //Merender template form HTML dengan mengganti seluruh placeholder menggunakan data yang sudah disiapkan
        return $this->renderView($viewPath, [
            '{{form_title}}' => $isEdit ? 'Edit Data Distribusi Darah' : 'Kirim Darah ke Rumah Sakit',
            '{{action_url}}' => $isEdit ? "index.php?entity=distribusi&action=update&id={$idDistribusi}" : 'index.php?entity=distribusi&action=store',
            '{{id_distribusi}}' => $idDistribusi,
            '{{kantong_options}}' => $kantongOptions,
            '{{rs_options}}' => $rsOptions,
            '{{nama_pasien}}' => $namaPasien,
            '{{petugas_jaga}}' => $petugasJaga,
        ]); 
    }

    public function addDistribusi(string $id_distribusi, string $no_kantong, string $id_rs, string $nama_pasien, string $petugas_jaga){ //Method perantara untuk meneruskan perintah tambah data distribusi ke Model
        return $this->model->create($id_distribusi, $no_kantong, $id_rs, $nama_pasien, $petugas_jaga); //Memanggil method create() pada DistribusiModel
    }

    public function updateDistribusi(string $id_distribusi, string $no_kantong, string $id_rs, string $nama_pasien, string $petugas_jaga){ //Method perantara untuk meneruskan perintah ubah data distribusi ke Model
        return $this->model->update($id_distribusi, $no_kantong, $id_rs, $nama_pasien, $petugas_jaga); //Memanggil method update() pada DistribusiModel
    }

    public function deleteDistribusi(string $id){ //Method perantara untuk meneruskan perintah hapus data distribusi ke Model
        return $this->model->delete($id); //Memanggil method delete() pada DistribusiModel
    }

    
    private function renderView(string $viewPath, array $bindings){ //Method pembantu (private) untuk menggabungkan file template HTML konten dengan template utama layout.html
        $content = str_replace(array_keys($bindings), array_values($bindings), (string) file_get_contents($viewPath)); //Membaca file HTML halaman spesifik dan mengganti semua placeholder {{...}} dengan nilai aslinya
        $layoutPath = dirname($viewPath) . '/layout.html'; //Menentukan lokasi file kerangka utama layout.html di folder yang sama dengan $viewPath
        return str_replace('{{content}}', $content, (string) file_get_contents($layoutPath)); //Memasukkan konten halaman ke dalam placeholder {{content}} pada layout.html lalu mengembalikannya
    }


    private function escape(string $value){ //Method pembantu (private) untuk membersihkan string sebelum ditampilkan ke HTML
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); //Mengubah karakter khusus HTML (<, >, &, ", ') menjadi entitas aman untuk mencegah serangan XSS
    }


}
?>