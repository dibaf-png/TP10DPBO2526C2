<?php

class RumahSakitViewModel{ //Class ViewModel sebagai penghubung antara Model (data) dan View (tampilan HTML) untuk entitas rumah sakit
    private $model; //Properti untuk menyimpan instance RumahSakitModel (bersifat private)
    public function __construct($model){ //Constructor yang dijalankan saat objek ViewModel dibuat untuk menerima model rumah sakit
        $this->model = $model; //Menyimpan RumahSakitModel ke properti $model
    }

    public function renderList(string $viewPath){ //Method untuk menyiapkan data tabel daftar rumah sakit dan merendernya ke template HTML daftar
        $rumahSakits = $this->model->getAll(); //Mengambil seluruh data rumah sakit dari database melalui model
        $rowsHtml = ''; //Menyiapkan variabel string kosong untuk menampung barisan tag <tr> tabel HTML

        foreach ($rumahSakits as $item){ //Melakukan perulangan untuk setiap baris data rumah sakit yang ditemukan
            $id = $this->escape((string) $item['id_rs']); //Mengamankan string ID rumah sakit dari serangan XSS
            $nama = $this->escape((string) $item['nama_rs']); //Mengamankan string nama rumah sakit
            $kota = $this->escape((string) $item['kota']); //Mengamankan string nama kota lokasi rumah sakit
            $kontak = $this->escape((string) $item['kontak_bank_darah']); //Mengamankan string nomor/kontak bank darah rumah sakit

            //Menyusun baris tabel HTML lengkap beserta tombol aksi Edit dan Hapus (dengan pop-up konfirmasi JavaScript)
            $rowsHtml .= "<tr>
                <td class='fw-bold'>{$id}</td>
                <td>{$nama}</td>
                <td>{$kota}</td>
                <td>{$kontak}</td>
                <td>
                    <a href='index.php?entity=rs&action=edit&id={$id}' class='btn btn-warning btn-sm'>Edit</a>
                    <a href='index.php?entity=rs&action=delete&id={$id}' class='btn btn-danger btn-sm' onclick=\"return confirm('Yakin hapus {$nama}?')\">Hapus</a>
                </td>
            </tr>";
        }

        return $this->renderView($viewPath, [
            '{{rows}}' => $rowsHtml ?: '<tr><td colspan="5" class="text-center text-muted">Belum ada data rumah sakit mitra.</td></tr>',
        ]); //Merender template HTML dengan mengganti placeholder {{rows}} (jika data kosong, tampilkan pesan tabel kosong)
    }

    public function renderForm(string $viewPath, ?string $id = null){ //Method untuk menyiapkan dan merender halaman form (bisa untuk mode Tambah baru atau Edit data)
        $rs = $id !== null ? $this->model->getById($id) : null; //Mengambil data rumah sakit lama jika parameter $id dikirim (mode Edit), atau null jika mode Tambah
        $isEdit = $rs !== null; //Menentukan status mode saat ini (true jika sedang Edit, false jika Tambah baru)
        $idRs = $isEdit ? $this->escape((string) $rs['id_rs']) : $this->model->generateId(); //Memakai ID lama jika Edit, atau membuat ID otomatis baru jika Tambah
        $namaRs = $isEdit ? $this->escape((string) $rs['nama_rs']) : ''; //Mengisi input nama rumah sakit dengan data lama jika Edit, atau kosong jika Tambah
        $kota = $isEdit ? $this->escape((string) $rs['kota']) : ''; //Mengisi input kota dengan data lama jika Edit, atau kosong jika Tambah
        $kontak = $isEdit ? $this->escape((string) $rs['kontak_bank_darah']) : ''; //Mengisi input kontak bank darah dengan data lama jika Edit, atau kosong jika Tambah

        //Merender template form HTML dengan mengganti seluruh placeholder menggunakan data yang sudah disiapkan
        return $this->renderView($viewPath, [
            '{{form_title}}' => $isEdit ? 'Edit Data Rumah Sakit' : 'Tambah Rumah Sakit Mitra',
            '{{action_url}}' => $isEdit ? "index.php?entity=rs&action=update&id={$idRs}" : 'index.php?entity=rs&action=store',
            '{{id_rs}}' => $idRs,
            '{{nama_rs}}' => $namaRs,
            '{{kota}}' => $kota,
            '{{kontak_bank_darah}}' => $kontak,
        ]);
    }

    public function addRumahSakit(string $id_rs, string $nama_rs, string $kota, string $kontak_bank_darah){ //Method perantara untuk meneruskan perintah tambah data rumah sakit ke Model
        return $this->model->create($id_rs, $nama_rs, $kota, $kontak_bank_darah); //Memanggil method create() pada RumahSakitModel
    }

    public function updateRumahSakit(string $id_rs, string $nama_rs, string $kota, string $kontak_bank_darah){ //Method perantara untuk meneruskan perintah ubah data rumah sakit ke Model
        return $this->model->update($id_rs, $nama_rs, $kota, $kontak_bank_darah); //Memanggil method update() pada RumahSakitModel
    }
    
    public function deleteRumahSakit(string $id){ //Method perantara untuk meneruskan perintah hapus data rumah sakit ke Model
        return $this->model->delete($id); //Memanggil method delete() pada RumahSakitModel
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