<?php

class KantongDarahViewModel{ //Class ViewModel sebagai penghubung antara Model (data) dan View (tampilan HTML) untuk entitas kantong darah
    private $model; //Properti untuk menyimpan instance KantongDarahModel (bersifat private)
    private $pendonorModel; //Properti untuk menyimpan instance PendonorModel guna mengambil daftar pendonor (bersifat private)

    public function __construct($model, $pendonorModel){ //Constructor yang dijalankan saat objek ViewModel dibuat untuk menyuntikkan kedua model
        $this->model = $model; //Menyimpan KantongDarahModel ke properti $model
        $this->pendonorModel = $pendonorModel; //Menyimpan PendonorModel ke properti $pendonorModel
    }

    public function renderList(string $viewPath){ //Method untuk menyiapkan data tabel daftar kantong darah dan merendernya ke template HTML daftar
        $kantongs = $this->model->getAll(); //Mengambil seluruh data kantong darah beserta info pendonor dari database melalui model
        $rowsHtml = ''; //Menyiapkan variabel string kosong untuk menampung barisan tag <tr> tabel HTML

        foreach ($kantongs as $item){ //Melakukan perulangan untuk setiap baris data kantong darah yang ditemukan
            $no = $this->escape((string) $item['no_kantong']); //Mengamankan string nomor kantong darah dari serangan XSS
            $pendonor = $this->escape((string) ($item['nama_pendonor'] . ' (' . $item['gol_darah'] . $item['rhesus'] . ')')); //Menggabungkan nama pendonor, golongan darah, dan rhesus lalu mengamankannya
            $komponen = $this->escape((string) $item['komponen']); //Mengamankan string jenis komponen darah (Whole Blood, PRC, dll.)
            $vol = $this->escape((string) $item['volume_ml']) . ' ml'; //Mengamankan nilai volume darah dan menambahkan satuan 'ml'
            $tgl = $this->escape((string) $item['tgl_ambil']) . ' s/d ' . $this->escape((string) $item['tgl_kedaluwarsa']); //Menggabungkan tanggal pengambilan dan tanggal kedaluwarsa dengan pemisah 's/d'
            $uji = $this->escape((string) $item['status_uji_lab']); //Mengamankan string status hasil uji laboratorium
            $stok = $this->escape((string) $item['status_stok']); //Mengamankan string status ketersediaan stok kantong

            if($uji === 'Lolos'){ //Mengecek jika status uji lab adalah 'Lolos'
                $badgeUji = 'bg-success'; //Mengatur warna badge Bootstrap menjadi hijau
            }
            elseif($uji === 'Reaktif'){ //Mengecek jika status uji lab adalah 'Reaktif' (terdeteksi penyakit)
                $badgeUji = 'bg-danger'; //Mengatur warna badge Bootstrap menjadi merah
            }
            else{ //Jika status uji lab masih 'Proses' atau lainnya
                $badgeUji = 'bg-secondary'; //Mengatur warna badge Bootstrap menjadi abu-abu
            }

            if($stok === 'Tersedia'){ //Mengecek jika status stok kantong masih 'Tersedia'
                $badgeStok = 'bg-primary'; //Mengatur warna badge Bootstrap menjadi biru
            }
            elseif($stok === 'Terkirim'){ //Mengecek jika status stok kantong sudah 'Terkirim' ke rumah sakit
                $badgeStok = 'bg-info text-dark'; //Mengatur warna badge Bootstrap menjadi biru muda dengan teks gelap
            }
            else{ //Jika status stok kantong adalah 'Dimusnahkan' atau lainnya
                $badgeStok = 'bg-dark'; //Mengatur warna badge Bootstrap menjadi hitam/gelap
            }
            
            //Menyusun baris tabel HTML lengkap beserta badge status dan tombol aksi Edit serta Hapus (dengan konfirmasi JavaScript)
            $rowsHtml .= "<tr>
                <td class='fw-bold'>{$no}</td>
                <td>{$pendonor}</td>
                <td>{$komponen}</td>
                <td>{$vol}</td>
                <td><small>{$tgl}</small></td>
                <td><span class='badge {$badgeUji}'>{$uji}</span></td>
                <td><span class='badge {$badgeStok}'>{$stok}</span></td>
                <td>
                    <a href='index.php?entity=kantong&action=edit&id={$no}' class='btn btn-warning btn-sm'>Edit</a>
                    <a href='index.php?entity=kantong&action=delete&id={$no}' class='btn btn-danger btn-sm' onclick=\"return confirm('Yakin hapus kantong {$no}?')\">Hapus</a>
                </td>
            </tr>";
        }

        return $this->renderView($viewPath, [
            '{{rows}}' => $rowsHtml ?: '<tr><td colspan="8" class="text-center text-muted">Belum ada stok kantong darah.</td></tr>',
        ]); //Merender template HTML dengan mengganti placeholder {{rows}} (jika data kosong, tampilkan pesan tabel kosong)
    }

    public function renderForm(string $viewPath, ?string $id = null){ //Method untuk menyiapkan dan merender halaman form (bisa untuk mode Tambah baru atau Edit data)
        $kantong = $id !== null ? $this->model->getById($id) : null; //Mengambil data kantong lama jika parameter $id dikirim (mode Edit), atau null jika mode Tambah
        $isEdit = $kantong !== null; //Menentukan status mode saat ini (true jika sedang Edit, false jika Tambah baru)
        
        $noKantong = $isEdit ? $this->escape((string) $kantong['no_kantong']) : $this->model->generateId(); //Memakai nomor kantong lama jika Edit, atau membuat nomor otomatis baru jika Tambah
        $volume = $isEdit ? $this->escape((string) $kantong['volume_ml']) : '350'; //Mengisi volume dengan data lama jika Edit, atau nilai default '350' ml jika Tambah
        $tglAmbil = $isEdit ? $this->escape((string) $kantong['tgl_ambil']) : date('Y-m-d'); //Mengisi tanggal ambil dengan data lama jika Edit, atau tanggal hari ini jika Tambah
        $tglExp = $isEdit ? $this->escape((string) $kantong['tgl_kedaluwarsa']) : date('Y-m-d', strtotime('+35 days')); //Mengisi tanggal kedaluwarsa dengan data lama jika Edit, atau otomatis 35 hari dari hari ini jika Tambah

        
        $pendonorOptions = ''; //Menyiapkan variabel string kosong untuk menampung opsi dropdown <option> pendonor
        foreach ($this->pendonorModel->getAll() as $p) { //Melakukan perulangan untuk seluruh data pendonor dari database
            $sel = ($isEdit && $p['id_pendonor'] === $kantong['id_pendonor']) ? 'selected' : ''; //Menambahkan atribut 'selected' jika ID pendonor cocok dengan data lama pada mode Edit
            $label = $this->escape((string) ($p['id_pendonor'] . ' - ' . $p['nama_pendonor'] . ' (' . $p['gol_darah'] . $p['rhesus'] . ')')); //Memformat teks label opsi pendonor (ID, Nama, dan Golongan Darah)
            $valId = $this->escape((string) $p['id_pendonor']); //Mengamankan ID pendonor untuk atribut value <option>
            $pendonorOptions .= "<option value='{$valId}' {$sel}>{$label}</option>"; //Menambahkan opsi pendonor ke dalam daftar dropdown
        }

        $komponenOptions = ''; //Menyiapkan variabel string kosong untuk opsi dropdown komponen darah
        foreach (['Whole Blood', 'PRC', 'Trombosit', 'Plasma'] as $k) { //Melakukan perulangan pada daftar tetap jenis komponen darah
            $sel = ($isEdit && $k === $kantong['komponen']) ? 'selected' : ''; //Menandai opsi yang terpilih (selected) jika sesuai dengan data lama saat mode Edit
            $komponenOptions .= "<option value='{$k}' {$sel}>{$k}</option>"; //Menambahkan opsi komponen darah ke dalam dropdown
        }

        $ujiOptions = ''; //Menyiapkan variabel string kosong untuk opsi dropdown status uji lab
        foreach (['Proses', 'Lolos', 'Reaktif'] as $u) { //Melakukan perulangan pada daftar tetap status hasil uji lab
            $sel = ($isEdit && $u === $kantong['status_uji_lab']) ? 'selected' : ''; //Menandai opsi yang terpilih (selected) jika sesuai dengan data lama saat mode Edit
            $ujiOptions .= "<option value='{$u}' {$sel}>{$u}</option>"; //Menambahkan opsi status uji lab ke dalam dropdown
        }

        $stokOptions = ''; //Menyiapkan variabel string kosong untuk opsi dropdown status stok kantong
        foreach (['Tersedia', 'Terkirim', 'Dimusnahkan'] as $s) { //Melakukan perulangan pada daftar tetap status ketersediaan stok
            $sel = ($isEdit && $s === $kantong['status_stok']) ? 'selected' : ''; //Menandai opsi yang terpilih (selected) jika sesuai dengan data lama saat mode Edit
            $stokOptions .= "<option value='{$s}' {$sel}>{$s}</option>"; //Menambahkan opsi status stok ke dalam dropdown
        }

        //Merender template form HTML dengan mengganti seluruh placeholder menggunakan data yang sudah disiapkan
        return $this->renderView($viewPath, [
            '{{form_title}}' => $isEdit ? 'Edit Data Kantong Darah' : 'Input Kantong Darah Baru',
            '{{action_url}}' => $isEdit ? "index.php?entity=kantong&action=update&id={$noKantong}" : 'index.php?entity=kantong&action=store',
            '{{no_kantong}}' => $noKantong,
            '{{pendonor_options}}' => $pendonorOptions,
            '{{komponen_options}}' => $komponenOptions,
            '{{volume_ml}}' => $volume,
            '{{tgl_ambil}}' => $tglAmbil,
            '{{tgl_kedaluwarsa}}' => $tglExp,
            '{{uji_lab_options}}' => $ujiOptions,
            '{{stok_options}}' => $stokOptions,
        ]);
    }

    public function addKantong(string $no_kantong, string $id_pendonor, string $komponen, int $volume_ml, string $tgl_ambil, string $tgl_kedaluwarsa, string $status_uji_lab, string $status_stok){ //Method perantara untuk meneruskan perintah tambah data kantong darah ke Model
        return $this->model->create($no_kantong, $id_pendonor, $komponen, $volume_ml, $tgl_ambil, $tgl_kedaluwarsa, $status_uji_lab, $status_stok); //Memanggil method create() pada KantongDarahModel
    }

    public function updateKantong(string $no_kantong, string $id_pendonor, string $komponen, int $volume_ml, string $tgl_ambil, string $tgl_kedaluwarsa, string $status_uji_lab, string $status_stok){ //Method perantara untuk meneruskan perintah ubah data kantong darah ke Model
        return $this->model->update($no_kantong, $id_pendonor, $komponen, $volume_ml, $tgl_ambil, $tgl_kedaluwarsa, $status_uji_lab, $status_stok); //Memanggil method update() pada KantongDarahModel
    }

    public function deleteKantong(string $no_kantong){ //Method perantara untuk meneruskan perintah hapus data kantong darah ke Model
        return $this->model->delete($no_kantong); //Memanggil method delete() pada KantongDarahModel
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