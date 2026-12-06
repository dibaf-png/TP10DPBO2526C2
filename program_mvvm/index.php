<?php
require_once __DIR__ . '/config/database.php'; //Memuat file konfigurasi dan class koneksi database
require_once __DIR__ . '/models/PendonorModel.php'; //Memuat file class model untuk tabel pendonor
require_once __DIR__ . '/models/RumahSakitModel.php'; //Memuat file class model untuk tabel rumah_sakit
require_once __DIR__ . '/models/KantongDarahModel.php'; //Memuat file class model untuk tabel kantong_darah
require_once __DIR__ . '/models/DistribusiModel.php'; //Memuat file class model untuk tabel distribusi_darah
require_once __DIR__ . '/viewModels/PendonorViewModel.php'; //Memuat file class ViewModel untuk entitas pendonor
require_once __DIR__ . '/viewModels/RumahSakitViewModel.php'; //Memuat file class ViewModel untuk entitas rumah sakit
require_once __DIR__ . '/viewModels/KantongDarahViewModel.php'; //Memuat file class ViewModel untuk entitas kantong darah
require_once __DIR__ . '/viewModels/DistribusiViewModel.php'; //Memuat file class ViewModel untuk entitas distribusi darah

$database = new Database(); //Membuat instance objek dari class Database
$db = $database->getConnection(); //Membuka koneksi PDO ke MySQL dan menyimpannya ke variabel $db

$entity = $_GET['entity'] ?? 'pendonor'; //Mengambil parameter 'entity' dari URL (default 'pendonor' jika tidak ada)
$action = $_GET['action'] ?? 'list'; //Mengambil parameter 'action' dari URL (default 'list' jika tidak ada)

if ($entity === 'pendonor') { //Mengecek jika halaman yang diminta adalah entitas 'pendonor'
    $model = new PendonorModel($db); //Membuat objek PendonorModel dengan koneksi database $db
    $vm = new PendonorViewModel($model); //Membuat objek PendonorViewModel dengan menyuntikkan model pendonor

    switch ($action) { //Memilih alur proses berdasarkan nilai parameter $action
        case 'list': //Jika aksi adalah menampilkan daftar data pendonor
            echo $vm->renderList(__DIR__ . '/views/pendonor_list.html'); //Merender dan menampilkan halaman tabel daftar pendonor
            break; //Menghentikan pengecekan switch
        case 'create': //Jika aksi adalah membuka form tambah pendonor baru
            echo $vm->renderForm(__DIR__ . '/views/pendonor_form.html'); //Merender dan menampilkan form kosong dengan ID otomatis
            break; //Menghentikan pengecekan switch
        case 'edit': //Jika aksi adalah membuka form ubah data pendonor
            $id = (string) ($_GET['id'] ?? ''); //Mengambil parameter ID pendonor yang akan diedit dari URL
            echo $vm->renderForm(__DIR__ . '/views/pendonor_form.html', $id); //Merender form yang sudah terisi data lama berdasarkan $id
            break; //Menghentikan pengecekan switch
        case 'store': //Jika aksi adalah menyimpan data baru hasil submit form (POST)
            $idPendonor = trim((string) ($_POST['id_pendonor'] ?? '')); //Mengambil dan membersihkan spasi input ID pendonor
            $namaPendonor = trim((string) ($_POST['nama_pendonor'] ?? '')); //Mengambil dan membersihkan spasi input nama pendonor
            $golDarah = trim((string) ($_POST['gol_darah'] ?? '')); //Mengambil dan membersihkan spasi input golongan darah
            $rhesus = trim((string) ($_POST['rhesus'] ?? '')); //Mengambil dan membersihkan spasi input rhesus
            $noHp = trim((string) ($_POST['no_hp'] ?? '')); //Mengambil dan membersihkan spasi input nomor HP
            $tglDonor = !empty($_POST['tgl_donor']) ? trim((string) $_POST['tgl_donor']) : null; //Mengambil tanggal donor jika diisi, atau mengubahnya jadi null jika kosong

            $vm->addPendonor($idPendonor, $namaPendonor, $golDarah, $rhesus, $noHp, $tglDonor); //Meneruskan data ke ViewModel untuk disimpan ke database
            header('Location: index.php?entity=pendonor&action=list'); //Mengarahkan kembali (redirect) pengguna ke halaman daftar pendonor
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'update': //Jika aksi adalah memperbarui data lama hasil submit form edit (POST)
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID pendonor yang sedang diubah dari parameter URL
            $namaPendonor = trim((string) ($_POST['nama_pendonor'] ?? '')); //Mengambil input nama pendonor yang baru
            $golDarah = trim((string) ($_POST['gol_darah'] ?? '')); //Mengambil input golongan darah yang baru
            $rhesus = trim((string) ($_POST['rhesus'] ?? '')); //Mengambil input rhesus yang baru
            $noHp = trim((string) ($_POST['no_hp'] ?? '')); //Mengambil input nomor HP yang baru
            $tglDonor = !empty($_POST['tgl_donor']) ? trim((string) $_POST['tgl_donor']) : null; //Mengambil input tanggal donor baru atau null jika dikosongkan

            $vm->updatePendonor($id, $namaPendonor, $golDarah, $rhesus, $noHp, $tglDonor); //Meneruskan pembaruan data ke ViewModel
            header('Location: index.php?entity=pendonor&action=list'); //Mengarahkan kembali pengguna ke halaman daftar pendonor
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'delete': //Jika aksi adalah menghapus data pendonor berdasarkan ID
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID pendonor yang akan dihapus dari URL
            try { //Mulai blok percobaan penghapusan untuk menangkap error relasi Foreign Key
                $vm->deletePendonor($id); //Meminta ViewModel menghapus data pendonor dari database
            } catch (PDOException $e) { //Menangkap error database jika pendonor masih terhubung dengan tabel kantong_darah
                echo "<script>alert('Gagal menghapus! Pendonor ini masih memiliki data kantong darah.'); window.location.href='index.php?entity=pendonor&action=list';</script>"; //Menampilkan pesan peringatan JavaScript lalu mengembalikan ke halaman daftar
                exit; //Menghentikan eksekusi skrip
            }
            header('Location: index.php?entity=pendonor&action=list'); //Mengarahkan kembali ke halaman daftar jika penghapusan berhasil
            exit; //Menghentikan eksekusi skrip setelah redirect
        default: //Jika nilai $action tidak cocok dengan pilihan mana pun di atas
            echo 'Invalid action.'; //Menampilkan pesan bahwa aksi tidak valid
            break; //Menghentikan pengecekan switch
    }
} 
elseif ($entity === 'rs') { //Mengecek jika halaman yang diminta adalah entitas 'rs' (Rumah Sakit)
    $model = new RumahSakitModel($db); //Membuat objek RumahSakitModel dengan koneksi database $db
    $vm = new RumahSakitViewModel($model); //Membuat objek RumahSakitViewModel dengan menyuntikkan model rumah sakit

    switch ($action) { //Memilih alur proses berdasarkan nilai parameter $action
        case 'list': //Jika aksi adalah menampilkan daftar rumah sakit mitra
            echo $vm->renderList(__DIR__ . '/views/rs_list.html'); //Merender dan menampilkan halaman tabel daftar rumah sakit
            break; //Menghentikan pengecekan switch
        case 'create': //Jika aksi adalah membuka form tambah rumah sakit baru
            echo $vm->renderForm(__DIR__ . '/views/rs_form.html'); //Merender dan menampilkan form kosong dengan ID RS otomatis
            break; //Menghentikan pengecekan switch
        case 'edit': //Jika aksi adalah membuka form ubah data rumah sakit
            $id = (string) ($_GET['id'] ?? ''); //Mengambil parameter ID rumah sakit yang akan diedit dari URL
            echo $vm->renderForm(__DIR__ . '/views/rs_form.html', $id); //Merender form yang sudah terisi data lama berdasarkan $id
            break; //Menghentikan pengecekan switch
        case 'store': //Jika aksi adalah menyimpan data rumah sakit baru (POST)
            $idRs = trim((string) ($_POST['id_rs'] ?? '')); //Mengambil dan membersihkan input ID rumah sakit
            $namaRs = trim((string) ($_POST['nama_rs'] ?? '')); //Mengambil dan membersihkan input nama rumah sakit
            $kota = trim((string) ($_POST['kota'] ?? '')); //Mengambil dan membersihkan input kota/kabupaten
            $kontak = trim((string) ($_POST['kontak_bank_darah'] ?? '')); //Mengambil dan membersihkan input kontak bank darah RS

            $vm->addRumahSakit($idRs, $namaRs, $kota, $kontak); //Meneruskan data rumah sakit baru ke ViewModel untuk disimpan
            header('Location: index.php?entity=rs&action=list'); //Mengarahkan kembali ke halaman daftar rumah sakit
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'update': //Jika aksi adalah memperbarui data rumah sakit yang sudah ada (POST)
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID rumah sakit yang sedang diubah dari parameter URL
            $namaRs = trim((string) ($_POST['nama_rs'] ?? '')); //Mengambil input nama rumah sakit yang baru
            $kota = trim((string) ($_POST['kota'] ?? '')); //Mengambil input kota yang baru
            $kontak = trim((string) ($_POST['kontak_bank_darah'] ?? '')); //Mengambil input kontak bank darah yang baru

            $vm->updateRumahSakit($id, $namaRs, $kota, $kontak); //Meneruskan pembaruan data ke ViewModel
            header('Location: index.php?entity=rs&action=list'); //Mengarahkan kembali ke halaman daftar rumah sakit
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'delete': //Jika aksi adalah menghapus data rumah sakit berdasarkan ID
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID rumah sakit yang akan dihapus dari URL
            try{ //Mulai blok percobaan penghapusan untuk menangkap error relasi Foreign Key
                $vm->deleteRumahSakit($id); //Meminta ViewModel menghapus data rumah sakit dari database
            } 
            catch (PDOException $e) { //Menangkap error database jika rumah sakit masih terhubung dengan tabel distribusi_darah
                echo "<script>alert('Gagal menghapus! Rumah sakit ini masih tercatat dalam riwayat distribusi darah.'); window.location.href='index.php?entity=rs&action=list';</script>"; //Menampilkan pesan peringatan JavaScript lalu mengembalikan ke halaman daftar
                exit; //Menghentikan eksekusi skrip
            }
            header('Location: index.php?entity=rs&action=list'); //Mengarahkan kembali ke halaman daftar jika penghapusan berhasil
            exit; //Menghentikan eksekusi skrip setelah redirect
        default: //Jika nilai $action tidak dikenali
            echo 'Invalid action.'; //Menampilkan pesan aksi tidak valid
            break; //Menghentikan pengecekan switch
    }
} 
elseif ($entity === 'kantong'){ //Mengecek jika halaman yang diminta adalah entitas 'kantong' (Stok Kantong Darah)
    $kantongModel = new KantongDarahModel($db); //Membuat objek KantongDarahModel dengan koneksi database $db
    $pendonorModel = new PendonorModel($db); //Membuat objek PendonorModel untuk kebutuhan pilihan pendonor di form
    $vm = new KantongDarahViewModel($kantongModel, $pendonorModel); //Membuat objek KantongDarahViewModel dengan menyuntikkan kedua model

    switch ($action) { //Memilih alur proses berdasarkan nilai parameter $action
        case 'list': //Jika aksi adalah menampilkan daftar stok kantong darah
            echo $vm->renderList(__DIR__ . '/views/kantong_list.html'); //Merender dan menampilkan halaman tabel daftar kantong darah
            break; //Menghentikan pengecekan switch
        case 'create': //Jika aksi adalah membuka form pencatatan kantong darah baru
            echo $vm->renderForm(__DIR__ . '/views/kantong_form.html'); //Merender dan menampilkan form input kantong baru
            break; //Menghentikan pengecekan switch
        case 'edit': //Jika aksi adalah membuka form ubah data kantong darah
            $id = (string) ($_GET['id'] ?? ''); //Mengambil nomor kantong yang akan diedit dari parameter URL
            echo $vm->renderForm(__DIR__ . '/views/kantong_form.html', $id); //Merender form yang sudah terisi data lama berdasarkan $id
            break; //Menghentikan pengecekan switch
        case 'store': //Jika aksi adalah menyimpan data kantong darah baru (POST)
            $noKantong = trim((string) ($_POST['no_kantong'] ?? '')); //Mengambil dan membersihkan input nomor kantong
            $idPendonor = trim((string) ($_POST['id_pendonor'] ?? '')); //Mengambil dan membersihkan input ID pendonor
            $komponen = trim((string) ($_POST['komponen'] ?? '')); //Mengambil dan membersihkan input komponen darah
            $volumeMl = (int) ($_POST['volume_ml'] ?? 0); //Mengambil input volume darah dan mengubah tipenya menjadi integer
            $tglAmbil = trim((string) ($_POST['tgl_ambil'] ?? '')); //Mengambil dan membersihkan input tanggal pengambilan
            $tglExp = trim((string) ($_POST['tgl_kedaluwarsa'] ?? '')); //Mengambil dan membersihkan input tanggal kedaluwarsa
            $statusUji = trim((string) ($_POST['status_uji_lab'] ?? '')); //Mengambil dan membersihkan input status uji lab
            $statusStok = trim((string) ($_POST['status_stok'] ?? '')); //Mengambil dan membersihkan input status stok

            $vm->addKantong($noKantong, $idPendonor, $komponen, $volumeMl, $tglAmbil, $tglExp, $statusUji, $statusStok); //Meneruskan data kantong baru ke ViewModel untuk disimpan
            header('Location: index.php?entity=kantong&action=list'); //Mengarahkan kembali ke halaman daftar stok kantong
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'update': //Jika aksi adalah memperbarui data kantong darah yang sudah ada (POST)
            $id = (string) ($_GET['id'] ?? ''); //Mengambil nomor kantong yang sedang diubah dari parameter URL
            $idPendonor = trim((string) ($_POST['id_pendonor'] ?? '')); //Mengambil input ID pendonor yang baru
            $komponen = trim((string) ($_POST['komponen'] ?? '')); //Mengambil input komponen darah yang baru
            $volumeMl = (int) ($_POST['volume_ml'] ?? 0); //Mengambil input volume darah yang baru dalam integer
            $tglAmbil = trim((string) ($_POST['tgl_ambil'] ?? '')); //Mengambil input tanggal pengambilan yang baru
            $tglExp = trim((string) ($_POST['tgl_kedaluwarsa'] ?? '')); //Mengambil input tanggal kedaluwarsa yang baru
            $statusUji = trim((string) ($_POST['status_uji_lab'] ?? '')); //Mengambil input status uji lab yang baru
            $statusStok = trim((string) ($_POST['status_stok'] ?? '')); //Mengambil input status stok yang baru

            $vm->updateKantong($id, $idPendonor, $komponen, $volumeMl, $tglAmbil, $tglExp, $statusUji, $statusStok); //Meneruskan pembaruan data ke ViewModel
            header('Location: index.php?entity=kantong&action=list'); //Mengarahkan kembali ke halaman daftar stok kantong
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'delete': //Jika aksi adalah menghapus data kantong darah berdasarkan nomor kantong
            $id = (string) ($_GET['id'] ?? ''); //Mengambil nomor kantong yang akan dihapus dari URL
            try { //Mulai blok percobaan penghapusan untuk menangkap error relasi Foreign Key
                $vm->deleteKantong($id); //Meminta ViewModel menghapus data kantong darah dari database
            } catch (PDOException $e) { //Menangkap error database jika kantong darah sudah tercatat pada tabel distribusi_darah
                echo "<script>alert('Gagal menghapus! Kantong darah ini sudah tercatat pada distribusi darah.'); window.location.href='index.php?entity=kantong&action=list';</script>"; //Menampilkan pesan peringatan JavaScript lalu mengembalikan ke halaman daftar
                exit; //Menghentikan eksekusi skrip
            }
            header('Location: index.php?entity=kantong&action=list'); //Mengarahkan kembali ke halaman daftar jika penghapusan berhasil
            exit; //Menghentikan eksekusi skrip setelah redirect
        default: //Jika nilai $action tidak dikenali
            echo 'Invalid action.'; //Menampilkan pesan aksi tidak valid
            break; //Menghentikan pengecekan switch
    }
} 
elseif ($entity === 'distribusi') { //Mengecek jika halaman yang diminta adalah entitas 'distribusi' (Pengiriman Darah)
    $distribusiModel = new DistribusiModel($db); //Membuat objek DistribusiModel dengan koneksi database $db
    $kantongModel = new KantongDarahModel($db); //Membuat objek KantongDarahModel untuk mengambil stok kantong siap kirim
    $rsModel = new RumahSakitModel($db); //Membuat objek RumahSakitModel untuk mengambil daftar rumah sakit tujuan
    $vm = new DistribusiViewModel($distribusiModel, $kantongModel, $rsModel); //Membuat objek DistribusiViewModel dengan menyuntikkan ketiga model

    switch ($action) { //Memilih alur proses berdasarkan nilai parameter $action
        case 'list': //Jika aksi adalah menampilkan daftar riwayat distribusi darah
            echo $vm->renderList(__DIR__ . '/views/distribusi_list.html'); //Merender dan menampilkan halaman tabel daftar distribusi
            break; //Menghentikan pengecekan switch
        case 'create': //Jika aksi adalah membuka form pengiriman darah baru
            echo $vm->renderForm(__DIR__ . '/views/distribusi_form.html'); //Merender dan menampilkan form pengiriman baru
            break; //Menghentikan pengecekan switch
        case 'edit': //Jika aksi adalah membuka form ubah data distribusi darah
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID distribusi yang akan diedit dari parameter URL
            echo $vm->renderForm(__DIR__ . '/views/distribusi_form.html', $id); //Merender form yang sudah terisi data lama berdasarkan $id
            break; //Menghentikan pengecekan switch
        case 'store': //Jika aksi adalah menyimpan data pengiriman darah baru (POST)
            $idDistribusi = trim((string) ($_POST['id_distribusi'] ?? '')); //Mengambil dan membersihkan input ID distribusi
            $noKantong = trim((string) ($_POST['no_kantong'] ?? '')); //Mengambil dan membersihkan input nomor kantong darah
            $idRs = trim((string) ($_POST['id_rs'] ?? '')); //Mengambil dan membersihkan input ID rumah sakit tujuan
            $namaPasien = trim((string) ($_POST['nama_pasien'] ?? '')); //Mengambil dan membersihkan input nama pasien penerima
            $petugasJaga = trim((string) ($_POST['petugas_jaga'] ?? '')); //Mengambil dan membersihkan input nama petugas jaga

            $vm->addDistribusi($idDistribusi, $noKantong, $idRs, $namaPasien, $petugasJaga); //Meneruskan data distribusi baru ke ViewModel (sekaligus mengubah status stok kantong)
            header('Location: index.php?entity=distribusi&action=list'); //Mengarahkan kembali ke halaman daftar distribusi
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'update': //Jika aksi adalah memperbarui data distribusi yang sudah ada (POST)
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID distribusi yang sedang diubah dari parameter URL
            $noKantong = trim((string) ($_POST['no_kantong'] ?? '')); //Mengambil input nomor kantong darah yang baru
            $idRs = trim((string) ($_POST['id_rs'] ?? '')); //Mengambil input ID rumah sakit yang baru
            $namaPasien = trim((string) ($_POST['nama_pasien'] ?? '')); //Mengambil input nama pasien yang baru
            $petugasJaga = trim((string) ($_POST['petugas_jaga'] ?? '')); //Mengambil input nama petugas jaga yang baru

            $vm->updateDistribusi($id, $noKantong, $idRs, $namaPasien, $petugasJaga); //Meneruskan pembaruan data ke ViewModel
            header('Location: index.php?entity=distribusi&action=list'); //Mengarahkan kembali ke halaman daftar distribusi
            exit; //Menghentikan eksekusi skrip setelah redirect
        case 'delete': //Jika aksi adalah membatalkan/menghapus data distribusi berdasarkan ID
            $id = (string) ($_GET['id'] ?? ''); //Mengambil ID distribusi yang akan dihapus dari URL
            $vm->deleteDistribusi($id); //Meminta ViewModel menghapus distribusi sekaligus mengembalikan status kantong menjadi 'Tersedia'
            header('Location: index.php?entity=distribusi&action=list'); //Mengarahkan kembali ke halaman daftar distribusi
            exit; //Menghentikan eksekusi skrip setelah redirect
        default: //Jika nilai $action tidak dikenali
            echo 'Invalid action.'; //Menampilkan pesan aksi tidak valid
            break; //Menghentikan pengecekan switch
    }
} 
else{ //Jika nilai parameter $entity tidak cocok dengan entitas mana pun (pendonor, rs, kantong, distribusi)
    echo 'Invalid entity.'; //Menampilkan pesan bahwa entitas tidak valid
}

?>