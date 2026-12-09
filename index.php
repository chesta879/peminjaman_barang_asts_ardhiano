<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

$page = $_GET['page'] ?? 'dashboard';
$allowed = [
    'login', 'logout', 'dashboard', 'barang', 'kategori', 'peminjaman',
    'pengembalian', 'pengguna', 'laporan', 'aktivitas', 'backup', 'struk'
];
if (!in_array($page, $allowed, true)) {
    $page = 'dashboard';
}

try {
    if ($page === 'login') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_validate();
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND status = ?');
            $stmt->execute([$username, 'aktif']);
            $user = $stmt->fetch();
            $valid = false;
            if ($user) {
                $valid = password_verify($password, $user['password']);
                if (!$valid && hash('sha256', $password) === $user['password']) {
                    $valid = true;
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    db()->prepare('UPDATE users SET password = ? WHERE id_user = ?')
                        ->execute([$newHash, $user['id_user']]);
                }
            }
            if ($valid) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id_user' => (int)$user['id_user'],
                    'nama_lengkap' => $user['nama_lengkap'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                ];
                log_activity(db(), (int)$user['id_user'], 'LOGIN', 'Login ke aplikasi');
                redirect('dashboard');
            }
            flash('error', 'Username atau kata sandi salah, atau akun tidak aktif.');
        }
        render('login');
        exit;
    }

    if ($page === 'logout') {
        $user = $_SESSION['user'] ?? null;
        if ($user) {
            log_activity(db(), (int)$user['id_user'], 'LOGOUT', 'Keluar dari aplikasi');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ?page=login');
        exit;
    }

    $user = require_login();

    if ($page === 'struk') {
        $pdo = db();
        $type = $_GET['jenis'] ?? 'peminjaman';
        $loanId = (int)($_GET['id'] ?? 0);
        if (!in_array($type, ['peminjaman','pengembalian'], true) || $loanId < 1) {
            http_response_code(404);
            exit('Struk tidak ditemukan.');
        }
        if ($type === 'peminjaman') {
            $stmt = $pdo->prepare('SELECT p.*,u.id_user AS peminjam_id,u.nama_lengkap AS nama_peminjam,u.username,b.nama_barang,b.kode_barang,b.barcode,pet.nama_lengkap AS nama_petugas FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE p.id_peminjaman=?');
            $stmt->execute([$loanId]);
        } else {
            $stmt = $pdo->prepare('SELECT pg.*,p.id_peminjaman,p.id_user AS peminjam_id,p.jumlah,p.tgl_pengajuan,p.tgl_pinjam,p.tgl_kembali_rencana,p.status,p.catatan AS catatan_peminjaman,u.nama_lengkap AS nama_peminjam,u.username,b.nama_barang,b.kode_barang,b.barcode,pet.nama_lengkap AS nama_petugas FROM pengembalian pg JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang LEFT JOIN users pet ON pet.id_user=pg.id_petugas WHERE p.id_peminjaman=?');
            $stmt->execute([$loanId]);
        }
        $receipt = $stmt->fetch();
        if (!$receipt) {
            http_response_code(404);
            exit('Struk tidak ditemukan.');
        }
        if (!is_staff($user) && (int)$receipt['peminjam_id'] !== (int)$user['id_user']) {
            http_response_code(403);
            render('403');
            exit;
        }
        render('struk', ['receipt'=>$receipt,'type'=>$type]);
        exit;
    }

    if ($page === 'backup') {
        require_role(['admin']);
        $databaseName = getenv('DB_NAME') ?: DB_NAME;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_validate();
            $restoreFile = null;
            $defaultsFile = null;
            $stdoutFile = null;
            $stderrFile = null;
            try {
                if (($_POST['action'] ?? '') !== 'restore') {
                    throw new InvalidArgumentException('Aksi backup/restore tidak dikenal.');
                }
                if (($_POST['confirm_restore'] ?? '') !== 'RESTORE') {
                    throw new InvalidArgumentException('Ketik RESTORE untuk mengonfirmasi proses pemulihan database.');
                }
                $upload = $_FILES['sql_file'] ?? null;
                if (!$upload || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
                    throw new InvalidArgumentException('Pilih file backup SQL yang valid.');
                }
                if ($upload['size'] < 1 || $upload['size'] > 100 * 1024 * 1024) {
                    throw new InvalidArgumentException('Ukuran file SQL harus di bawah 100 MB.');
                }
                if (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'sql') {
                    throw new InvalidArgumentException('File pemulihan harus berekstensi .sql.');
                }
                $restoreFile = tempnam(sys_get_temp_dir(), 'asasg-restore-');
                $stdoutFile = tempnam(sys_get_temp_dir(), 'asasg-mysql-out-');
                $stderrFile = tempnam(sys_get_temp_dir(), 'asasg-mysql-err-');
                if (!$restoreFile || !$stdoutFile || !$stderrFile || !move_uploaded_file($upload['tmp_name'], $restoreFile)) {
                    throw new RuntimeException('File pemulihan tidak dapat disiapkan.');
                }
                $defaultsFile = mysql_client_defaults_file();
                $command = [xampp_mysql_tool('mysql'), '--defaults-extra-file=' . $defaultsFile, '--default-character-set=utf8mb4', $databaseName];
                $process = proc_open($command, [
                    0 => ['file', $restoreFile, 'r'],
                    1 => ['file', $stdoutFile, 'w'],
                    2 => ['file', $stderrFile, 'w'],
                ], $pipes, null, null, ['bypass_shell'=>true]);
                if (!is_resource($process)) throw new RuntimeException('Program MySQL tidak dapat dijalankan.');
                $exitCode = proc_close($process);
                if ($exitCode !== 0) {
                    $detail = is_file($stderrFile) ? trim((string)file_get_contents($stderrFile)) : '';
                    error_log('ASASG database restore failed: ' . $detail);
                    throw new RuntimeException('Pemulihan gagal. Pastikan file SQL valid dan berasal dari database yang sesuai.');
                }
                flash('success', 'Pemulihan database berhasil.');
            } catch (Throwable $e) {
                flash('error', 'Operasi gagal: ' . safe_error_message($e));
            } finally {
                foreach ([$restoreFile, $defaultsFile, $stdoutFile, $stderrFile] as $temporaryFile) {
                    if ($temporaryFile && is_file($temporaryFile)) @unlink($temporaryFile);
                }
            }
            redirect('backup');
        }

        if (($_GET['action'] ?? '') === 'download') {
            $dumpFile = tempnam(sys_get_temp_dir(), 'asasg-dump-');
            $stderrFile = tempnam(sys_get_temp_dir(), 'asasg-dump-err-');
            $defaultsFile = null;
            try {
                if (!$dumpFile || !$stderrFile) throw new RuntimeException('File backup sementara tidak dapat disiapkan.');
                $defaultsFile = mysql_client_defaults_file();
                $command = [xampp_mysql_tool('mysqldump'), '--defaults-extra-file=' . $defaultsFile, '--single-transaction', '--routines', '--triggers', '--events', '--hex-blob', '--default-character-set=utf8mb4', '--databases', $databaseName];
                $process = proc_open($command, [
                    0 => ['pipe', 'r'],
                    1 => ['file', $dumpFile, 'w'],
                    2 => ['file', $stderrFile, 'w'],
                ], $pipes, null, null, ['bypass_shell'=>true]);
                if (!is_resource($process)) throw new RuntimeException('Program mysqldump tidak dapat dijalankan.');
                fclose($pipes[0]);
                $exitCode = proc_close($process);
                if ($exitCode !== 0) {
                    $detail = is_file($stderrFile) ? trim((string)file_get_contents($stderrFile)) : '';
                    error_log('ASASG database backup failed: ' . $detail);
                    throw new RuntimeException('Backup gagal. Periksa koneksi database dan log server.');
                }
                $safeDatabaseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $databaseName);
                header('Content-Type: application/sql; charset=utf-8');
                header('Content-Disposition: attachment; filename="backup_' . $safeDatabaseName . '_' . date('Ymd_His') . '.sql"');
                header('Content-Length: ' . filesize($dumpFile));
                readfile($dumpFile);
                @unlink($dumpFile);
                @unlink($stderrFile);
                @unlink($defaultsFile);
                exit;
            } catch (Throwable $e) {
                foreach ([$dumpFile, $defaultsFile, $stderrFile] as $temporaryFile) {
                    if ($temporaryFile && is_file($temporaryFile)) @unlink($temporaryFile);
                }
                flash('error', 'Operasi gagal: ' . safe_error_message($e));
                redirect('backup');
            }
        }
        render('layout', ['user'=>$user, 'page'=>$page, 'content'=>'backup']);
        exit;
    }

    if ($page === 'dashboard') {
        $pdo = db();
        $metrics = [
            'barang' => (int)$pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn(),
            'stok' => (int)$pdo->query('SELECT COALESCE(SUM(stok),0) FROM barang')->fetchColumn(),
        ];
        $loanScope = is_staff($user) ? '' : ' AND id_user=?';
        foreach (['menunggu' => 'menunggu', 'dipinjam' => 'disetujui'] as $metric => $loanStatus) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE status=?{$loanScope}");
            $countParams = [$loanStatus];
            if (!is_staff($user)) {
                $countParams[] = $user['id_user'];
            }
            $countStmt->execute($countParams);
            $metrics[$metric] = (int)$countStmt->fetchColumn();
        }
        $loanStatuses = ['menunggu'=>0, 'disetujui'=>0, 'dikembalikan'=>0, 'ditolak'=>0];
        if (is_staff($user)) {
            foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM peminjaman GROUP BY status')->fetchAll() as $statusRow) {
                if (array_key_exists($statusRow['status'], $loanStatuses)) {
                    $loanStatuses[$statusRow['status']] = (int)$statusRow['total'];
                }
            }
        }
        $loanPeriods=[];
        if (is_staff($user)) {
            $today=new DateTimeImmutable('today');
            $weekStart=$today->modify('monday this week');
            $monthStart=$today->modify('first day of this month')->setTime(0,0);
            $yearStart=$today->setDate((int)$today->format('Y'),1,1)->setTime(0,0);
            $periodRanges=[
                ['label'=>'Minggu ini','start'=>$weekStart,'end'=>$weekStart->modify('+7 days')],
                ['label'=>'Bulan ini','start'=>$monthStart,'end'=>$monthStart->modify('+1 month')],
                ['label'=>'Tahun ini','start'=>$yearStart,'end'=>$yearStart->modify('+1 year')],
            ];
            $periodStmt=$pdo->prepare('SELECT COUNT(*) AS transaksi,COALESCE(SUM(jumlah),0) AS unit FROM peminjaman WHERE tgl_pinjam>=? AND tgl_pinjam<?');
            foreach ($periodRanges as $range) {
                $periodStmt->execute([$range['start']->format('Y-m-d'),$range['end']->format('Y-m-d')]);
                $periodTotals=$periodStmt->fetch();
                $periodEnd=$range['end']->modify('-1 day');
                $loanPeriods[]=[
                    'label'=>$range['label'],
                    'range'=>$range['start']->format('d/m/Y') . ' – ' . $periodEnd->format('d/m/Y'),
                    'transaksi'=>(int)$periodTotals['transaksi'],
                    'unit'=>(int)$periodTotals['unit'],
                ];
            }
            $maxPeriodTransactions=max(1,...array_column($loanPeriods,'transaksi'));
            foreach ($loanPeriods as &$loanPeriod) $loanPeriod['percent']=round($loanPeriod['transaksi']/$maxPeriodTransactions*100,1);
            unset($loanPeriod);
        }
        $pendingSql = "SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang WHERE p.status='menunggu'";
        $pendingParams = [];
        if (!is_staff($user)) {
            $pendingSql .= ' AND p.id_user=?';
            $pendingParams[] = $user['id_user'];
        }
        $pendingSql .= ' ORDER BY p.tgl_pengajuan DESC LIMIT 6';
        $pendingStmt = $pdo->prepare($pendingSql);
        $pendingStmt->execute($pendingParams);
        $pending = $pendingStmt->fetchAll();
        $low = $pdo->query("SELECT * FROM barang WHERE stok <= 5 ORDER BY stok ASC, nama_barang ASC LIMIT 6")->fetchAll();
        $activitySql = 'SELECT l.*, u.nama_lengkap FROM log_aktivitas l LEFT JOIN users u ON u.id_user=l.id_user';
        $activityParams = [];
        if (!is_staff($user)) {
            $activitySql .= ' WHERE l.id_user=?';
            $activityParams[] = $user['id_user'];
        }
        $activitySql .= ' ORDER BY l.waktu DESC LIMIT 8';
        $activityStmt = $pdo->prepare($activitySql);
        $activityStmt->execute($activityParams);
        $activity = $activityStmt->fetchAll();
        render('layout', ['user'=>$user, 'page'=>$page, 'content'=>'dashboard', 'metrics'=>$metrics, 'loanStatuses'=>$loanStatuses, 'loanPeriods'=>$loanPeriods, 'pending'=>$pending, 'low'=>$low, 'activity'=>$activity]);
        exit;
    }

    if ($page === 'barang') {
        require_role(['admin', 'petugas', 'peminjam']);
        $pdo = db();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_staff($user)) {
            csrf_validate();
            $action = $_POST['action'] ?? '';
            $uploadedImage = null;
            try {
                if ($action === 'save') {
                    $id = (int)($_POST['id_barang'] ?? 0);
                    $category = (int)($_POST['id_kategori'] ?? 0);
                    $code = trim($_POST['kode_barang'] ?? '');
                    $barcode = trim($_POST['barcode'] ?? '');
                    $name = trim($_POST['nama_barang'] ?? '');
                    $stock = (int)($_POST['stok'] ?? 0);
                    $condition = $_POST['kondisi'] ?? 'baik';
                    $note = trim($_POST['keterangan'] ?? '');
                    if ($category < 1 || $code === '' || $name === '' || $stock < 0 || !in_array($condition, ['baik','rusak ringan','rusak berat'], true)) {
                        throw new InvalidArgumentException('Lengkapi data dengan benar; stok tidak boleh negatif.');
                    }
                    if ($barcode === '') $barcode = $code;
                    $previousImage = null;
                    if ($id) {
                        $imageStmt = $pdo->prepare('SELECT gambar FROM barang WHERE id_barang=?');
                        $imageStmt->execute([$id]);
                        $existingItem = $imageStmt->fetch();
                        if (!$existingItem) throw new InvalidArgumentException('Barang tidak ditemukan.');
                        $previousImage = $existingItem['gambar'];
                    }

                    $imageUpload = $_FILES['gambar'] ?? null;
                    if ($imageUpload && $imageUpload['error'] !== UPLOAD_ERR_NO_FILE) {
                        if ($imageUpload['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Gambar gagal diunggah. Coba pilih file lain.');
                        if (!is_uploaded_file($imageUpload['tmp_name']) || $imageUpload['size'] > 5 * 1024 * 1024) {
                            throw new InvalidArgumentException('Ukuran gambar maksimal 5 MB.');
                        }
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($imageUpload['tmp_name']);
                        $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                        if (!isset($extensions[$mime])) throw new InvalidArgumentException('Format gambar harus JPG, PNG, atau WebP.');
                        $imageDirectory = __DIR__ . '/uploads/barang';
                        if (!is_dir($imageDirectory) && !mkdir($imageDirectory, 0755, true) && !is_dir($imageDirectory)) {
                            throw new RuntimeException('Folder penyimpanan gambar tidak dapat dibuat.');
                        }
                        $imageName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                        if (!move_uploaded_file($imageUpload['tmp_name'], $imageDirectory . '/' . $imageName)) {
                            throw new RuntimeException('Gambar tidak dapat disimpan. Periksa izin folder uploads.');
                        }
                        $uploadedImage = 'uploads/barang/' . $imageName;
                    }
                    $imagePath = $uploadedImage ?? $previousImage;
                    if ($id) {
                        $sql = 'UPDATE barang SET id_kategori=?, kode_barang=?, barcode=?, nama_barang=?, stok=?, kondisi=?, keterangan=?, gambar=? WHERE id_barang=?';
                        $pdo->prepare($sql)->execute([$category,$code,$barcode,$name,$stock,$condition,$note,$imagePath,$id]);
                        log_activity($pdo, $user['id_user'], 'UBAH BARANG', "Mengubah barang {$name}");
                    } else {
                        $sql = 'INSERT INTO barang (id_kategori,kode_barang,barcode,nama_barang,stok,kondisi,keterangan,gambar) VALUES (?,?,?,?,?,?,?,?)';
                        $pdo->prepare($sql)->execute([$category,$code,$barcode,$name,$stock,$condition,$note,$imagePath]);
                        log_activity($pdo, $user['id_user'], 'TAMBAH BARANG', "Menambah barang {$name}");
                    }
                    if ($uploadedImage && $previousImage && $uploadedImage !== $previousImage) remove_item_image($previousImage);
                    flash('success', 'Data barang berhasil disimpan.');
                } elseif ($action === 'delete') {
                    $id = (int)$_POST['id_barang'];
                    $imageStmt = $pdo->prepare('SELECT gambar FROM barang WHERE id_barang=?');
                    $imageStmt->execute([$id]);
                    $imagePath = $imageStmt->fetchColumn();
                    $pdo->prepare('DELETE FROM barang WHERE id_barang=?')->execute([$id]);
                    remove_item_image($imagePath ?: null);
                    log_activity($pdo, $user['id_user'], 'HAPUS BARANG', "Menghapus barang id={$id}");
                    flash('success', 'Barang berhasil dihapus.');
                }
            } catch (Throwable $e) {
                if ($uploadedImage) remove_item_image($uploadedImage);
                flash('error', 'Operasi gagal: ' . safe_error_message($e));
            }
            redirect('barang');
        }
        $search = trim($_GET['q'] ?? '');
        $categoryFilter = (int)($_GET['kategori'] ?? 0);
        $params = [];
        $where = [];
        if ($search !== '') {
            $exactBarcodeStmt = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE barcode=?');
            $exactBarcodeStmt->execute([$search]);
            if ((int)$exactBarcodeStmt->fetchColumn() > 0) {
                $where[] = 'b.barcode=?';
                $params[] = $search;
            } else {
                $baseBarcode = $search;
                if (preg_match('/^(.*)-([0-9]+)$/', $search, $unitMatch)) {
                    $baseBarcode = $unitMatch[1];
                    $baseBarcodeStmt = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE barcode=?');
                    $baseBarcodeStmt->execute([$baseBarcode]);
                    if ((int)$baseBarcodeStmt->fetchColumn() > 0) {
                        $where[] = 'b.barcode=?';
                        $params[] = $baseBarcode;
                    }
                }
                if (count($where) === 0) {
                    $where[] = '(b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.barcode LIKE ?)';
                    $params[]="%$search%";
                    $params[]="%$search%";
                    $params[]="%$search%";
                }
            }
        }
        if ($categoryFilter) { $where[]='b.id_kategori=?'; $params[]=$categoryFilter; }
        $sql = 'SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON k.id_kategori=b.id_kategori';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY b.nama_barang';
        $stmt=$pdo->prepare($sql); $stmt->execute($params); $items=$stmt->fetchAll();
        $categories=$pdo->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();
        render('layout', ['user'=>$user,'page'=>$page,'content'=>'barang','items'=>$items,'categories'=>$categories,'search'=>$search,'categoryFilter'=>$categoryFilter]);
        exit;
    }

    if ($page === 'kategori') {
        require_role(['admin', 'petugas']);
        $pdo=db();
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            csrf_validate();
            $action=$_POST['action']??'';
            try {
                if ($action==='save') {
                    $id=(int)($_POST['id_kategori']??0); $name=trim($_POST['nama_kategori']??''); $desc=trim($_POST['deskripsi']??'');
                    if ($name==='') throw new InvalidArgumentException('Nama kategori wajib diisi.');
                    if ($id) $pdo->prepare('UPDATE kategori SET nama_kategori=?,deskripsi=? WHERE id_kategori=?')->execute([$name,$desc,$id]);
                    else $pdo->prepare('INSERT INTO kategori(nama_kategori,deskripsi) VALUES (?,?)')->execute([$name,$desc]);
                    log_activity($pdo,$user['id_user'],'UBAH KATEGORI',"Kategori {$name}");
                    flash('success','Kategori berhasil disimpan.');
                } elseif ($action==='delete') {
                    $pdo->prepare('DELETE FROM kategori WHERE id_kategori=?')->execute([(int)$_POST['id_kategori']]);
                    flash('success','Kategori berhasil dihapus.');
                }
            } catch(Throwable $e) { flash('error','Operasi gagal: '.safe_error_message($e)); }
            redirect('kategori');
        }
        $categories=$pdo->query('SELECT k.*,COUNT(b.id_barang) AS jumlah_barang FROM kategori k LEFT JOIN barang b ON b.id_kategori=k.id_kategori GROUP BY k.id_kategori ORDER BY k.nama_kategori')->fetchAll();
        render('layout',['user'=>$user,'page'=>$page,'content'=>'kategori','categories'=>$categories]);
        exit;
    }

    if ($page === 'peminjaman') {
        $pdo=db();
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            csrf_validate();
            $action=$_POST['action']??'';
            try {
                if ($action==='submit' && $user['role']==='peminjam') {
                    $idBarang=(int)$_POST['id_barang']; $qty=(int)$_POST['jumlah']; $start=$_POST['tgl_pinjam']; $end=$_POST['tgl_kembali_rencana'];
                    if ($qty<1) throw new InvalidArgumentException('Jumlah minimal 1 unit.');
                    if ($qty>3) throw new InvalidArgumentException('Maksimal 3 unit dalam satu pengajuan peminjaman.');
                    $today = date('Y-m-d');
                    if ($start<$today) throw new InvalidArgumentException('Tanggal pinjam tidak boleh di masa lalu.');
                    if ($end<$start) throw new InvalidArgumentException('Tanggal kembali harus sama atau sesudah tanggal pinjam.');
                    $pdo->beginTransaction();
                    $userLock=$pdo->prepare('SELECT id_user FROM users WHERE id_user=? FOR UPDATE'); $userLock->execute([$user['id_user']]);
                    if (!$userLock->fetchColumn()) throw new InvalidArgumentException('Akun peminjam tidak ditemukan.');
                    $activeStmt=$pdo->prepare('SELECT COALESCE(SUM(jumlah),0) FROM peminjaman WHERE id_user=? AND status IN (?,?)'); $activeStmt->execute([$user['id_user'],'menunggu','disetujui']); $activeUnits=(int)$activeStmt->fetchColumn();
                    if ($activeUnits + $qty > 3) {
                        $remaining=max(0,3-$activeUnits);
                        throw new InvalidArgumentException("Batas maksimal 3 unit peminjaman aktif. Sisa jatah Anda {$remaining} unit.");
                    }
                    $stmt=$pdo->prepare('SELECT stok,kondisi FROM barang WHERE id_barang=? FOR UPDATE'); $stmt->execute([$idBarang]); $item=$stmt->fetch();
                    if (!$item) throw new InvalidArgumentException('Barang tidak ditemukan.');
                    if ($item['kondisi']==='rusak berat') throw new InvalidArgumentException('Barang rusak berat tidak dapat dipinjam.');
                    if ((int)$item['stok']<$qty) throw new InvalidArgumentException('Stok tersedia tidak mencukupi.');
                    $pdo->prepare('INSERT INTO peminjaman(id_user,id_barang,jumlah,tgl_pinjam,tgl_kembali_rencana,status) VALUES(?,?,?,?,?,?)')->execute([$user['id_user'],$idBarang,$qty,$start,$end,'menunggu']);
                    $pdo->commit(); flash('success','Pengajuan peminjaman berhasil dikirim.');
                } elseif (in_array($action,['approve','reject'],true) && is_staff($user)) {
                    $id=(int)$_POST['id_peminjaman']; $pdo->beginTransaction();
                    $stmt=$pdo->prepare('SELECT * FROM peminjaman WHERE id_peminjaman=? FOR UPDATE'); $stmt->execute([$id]); $loan=$stmt->fetch();
                    if (!$loan) throw new InvalidArgumentException('Peminjaman tidak ditemukan.');
                    if ($loan['status']!=='menunggu') throw new InvalidArgumentException('Peminjaman sudah diproses.');
                    if ($action==='approve') {
                        $stmt=$pdo->prepare('SELECT stok FROM barang WHERE id_barang=? FOR UPDATE'); $stmt->execute([$loan['id_barang']]); $stock=(int)$stmt->fetchColumn();
                        if ($stock<(int)$loan['jumlah']) throw new InvalidArgumentException('Stok tidak mencukupi.');
                        $pdo->prepare('UPDATE barang SET stok=stok-? WHERE id_barang=?')->execute([(int)$loan['jumlah'],$loan['id_barang']]);
                        $pdo->prepare("UPDATE peminjaman SET status='disetujui',id_petugas=? WHERE id_peminjaman=?")->execute([$user['id_user'],$id]);
                        log_activity($pdo,$user['id_user'],'SETUJUI PEMINJAMAN',"Menyetujui peminjaman id={$id}");
                        flash('success','Peminjaman disetujui.');
                    } else {
                        $note=trim($_POST['catatan']??'');
                        $pdo->prepare("UPDATE peminjaman SET status='ditolak',id_petugas=?,catatan=? WHERE id_peminjaman=?")->execute([$user['id_user'],$note,$id]);
                        log_activity($pdo,$user['id_user'],'TOLAK PEMINJAMAN',"Menolak peminjaman id={$id}");
                        flash('success','Peminjaman ditolak.');
                    }
                    $pdo->commit();
                } else {
                    throw new RuntimeException('Anda tidak memiliki akses untuk aksi ini.');
                }
            } catch(Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error','Operasi gagal: '.safe_error_message($e)); }
            redirect('peminjaman');
        }
        $status=trim($_GET['status']??'');
        $transactionSearch=$_GET['q']??'';
        if (!is_string($transactionSearch)) $transactionSearch='';
        $transactionSearch=trim($transactionSearch, " \t\n\r\0\x0B*");
        $where=[];$params=[];
        if (!is_staff($user)) { $where[]='p.id_user=?'; $params[]=$user['id_user']; }
        if ($status!=='' && in_array($status,['menunggu','disetujui','ditolak','dikembalikan'],true)) { $where[]='p.status=?'; $params[]=$status; }
        if ($transactionSearch!=='') {
            if (preg_match('/^PJM-(\d+)$/i',$transactionSearch,$match)) {
                $where[]='p.id_peminjaman=?'; $params[]=(int)$match[1];
            } elseif (preg_match('/^KMB-(\d+)$/i',$transactionSearch,$match)) {
                $where[]='pg.id_pengembalian=?'; $params[]=(int)$match[1];
            } elseif (ctype_digit($transactionSearch)) {
                $where[]='(p.id_peminjaman=? OR pg.id_pengembalian=?)'; $params[]=(int)$transactionSearch; $params[]=(int)$transactionSearch;
            } else {
                $where[]='(u.nama_lengkap LIKE ? OR b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
                $like='%'.$transactionSearch.'%'; array_push($params,$like,$like,$like);
            }
        }
        $sql='SELECT p.*,u.nama_lengkap,b.nama_barang,b.kode_barang,pet.nama_lengkap AS nama_petugas,pg.id_pengembalian FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang LEFT JOIN users pet ON pet.id_user=p.id_petugas LEFT JOIN pengembalian pg ON pg.id_peminjaman=p.id_peminjaman';
        if($where)$sql.=' WHERE '.implode(' AND',$where); $sql.=' ORDER BY p.tgl_pengajuan DESC';
        $stmt=$pdo->prepare($sql);$stmt->execute($params);$loans=$stmt->fetchAll();
        $goods=$pdo->query("SELECT * FROM barang WHERE stok>0 AND kondisi!='rusak berat' ORDER BY nama_barang")->fetchAll();
        $activeUnits=0;
        if ($user['role']==='peminjam') {
            $activeStmt=$pdo->prepare('SELECT COALESCE(SUM(jumlah),0) FROM peminjaman WHERE id_user=? AND status IN (?,?)');
            $activeStmt->execute([$user['id_user'],'menunggu','disetujui']);
            $activeUnits=(int)$activeStmt->fetchColumn();
        }
        $remainingBorrowUnits=max(0,3-$activeUnits);
        render('layout',['user'=>$user,'page'=>$page,'content'=>'peminjaman','loans'=>$loans,'goods'=>$goods,'status'=>$status,'search'=>$transactionSearch,'activeUnits'=>$activeUnits,'remainingBorrowUnits'=>$remainingBorrowUnits]);
        exit;
    }

    if ($page === 'pengembalian') {
        require_role(['admin','petugas']);
        $pdo=db();
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            csrf_validate();
            $id=(int)$_POST['id_peminjaman']; $date=$_POST['tgl_kembali']; $condition=$_POST['kondisi_kembali']; $note=trim($_POST['catatan']??'');
            if (!in_array($condition,['baik','rusak ringan','rusak berat'],true)) { flash('error','Kondisi kembali tidak valid.'); redirect('pengembalian'); }
            try {
                $pdo->beginTransaction();
                $stmt=$pdo->prepare('SELECT p.*,b.id_barang,b.nama_barang FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang WHERE p.id_peminjaman=? FOR UPDATE');
                $stmt->execute([$id]);$loan=$stmt->fetch();
                if(!$loan) throw new InvalidArgumentException('Peminjaman tidak ditemukan.');
                if($loan['status']!=='disetujui') throw new InvalidArgumentException('Hanya peminjaman disetujui yang dapat dikembalikan.');
                $late=max(0,(int)((strtotime($date)-strtotime($loan['tgl_kembali_rencana']))/86400));
                $fee=(float)$late*(int)$loan['jumlah']*2000;
                $pdo->prepare('INSERT INTO pengembalian(id_peminjaman,id_petugas,tgl_kembali,kondisi_kembali,hari_terlambat,denda,catatan) VALUES(?,?,?,?,?,?,?)')->execute([$id,$user['id_user'],$date,$condition,$late,$fee,$note]);
                $pdo->prepare('UPDATE barang SET kondisi=? WHERE id_barang=?')->execute([$condition,$loan['id_barang']]);
                $pdo->prepare("UPDATE peminjaman SET catatan=COALESCE(NULLIF(?,''),catatan) WHERE id_peminjaman=?")->execute([$note,$id]);
                $pdo->commit();
                log_activity($pdo,$user['id_user'],'PROSES PENGEMBALIAN',"Pengembalian id={$id}, denda={$fee}");
                flash('success','Pengembalian berhasil diproses.');
            } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash('error','Operasi gagal: '.safe_error_message($e)); }
            redirect('pengembalian');
        }
        $loans=$pdo->query("SELECT p.*,u.nama_lengkap,b.nama_barang,b.kode_barang FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang WHERE p.status='disetujui' ORDER BY p.tgl_kembali_rencana")->fetchAll();
        $returns=$pdo->query("SELECT pg.*,p.id_peminjaman,u.nama_lengkap,b.nama_barang FROM pengembalian pg JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang ORDER BY pg.tgl_kembali DESC LIMIT 20")->fetchAll();
        render('layout',['user'=>$user,'page'=>$page,'content'=>'pengembalian','loans'=>$loans,'returns'=>$returns]);
        exit;
    }

    if ($page === 'pengguna') {
        require_role(['admin']);
        $pdo=db();
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            csrf_validate();
            $action=$_POST['action']??'';
            try {
                if($action==='save') {
                    $id=(int)($_POST['id_user']??0);$name=trim($_POST['nama_lengkap']??'');$username=trim($_POST['username']??'');$role=$_POST['role']??'peminjam';$phone=trim($_POST['no_telp']??'');$status=$_POST['status']??'aktif';$password=$_POST['password']??'';
                    if($name===''||$username===''||!in_array($role,['admin','petugas','peminjam'],true)||!in_array($status,['aktif','nonaktif'],true)) throw new InvalidArgumentException('Data pengguna belum lengkap.');
                    if($id) {
                        if($password!=='') $pdo->prepare('UPDATE users SET nama_lengkap=?,username=?,password=?,role=?,no_telp=?,status=? WHERE id_user=?')->execute([$name,$username,password_hash($password,PASSWORD_DEFAULT),$role,$phone,$status,$id]);
                        else $pdo->prepare('UPDATE users SET nama_lengkap=?,username=?,role=?,no_telp=?,status=? WHERE id_user=?')->execute([$name,$username,$role,$phone,$status,$id]);
                    } else {
                        if(strlen($password)<6) throw new InvalidArgumentException('Kata sandi minimal 6 karakter.');
                        $pdo->prepare('INSERT INTO users(nama_lengkap,username,password,role,no_telp,status) VALUES(?,?,?,?,?,?)')->execute([$name,$username,password_hash($password,PASSWORD_DEFAULT),$role,$phone,$status]);
                    }
                    flash('success','Pengguna berhasil disimpan.');
                } elseif($action==='delete') {
                    $pdo->prepare('DELETE FROM users WHERE id_user=?')->execute([(int)$_POST['id_user']]);
                    flash('success','Pengguna berhasil dihapus.');
                }
            } catch(Throwable $e){flash('error','Operasi gagal: '.safe_error_message($e));}
            redirect('pengguna');
        }
        $users=$pdo->query('SELECT * FROM users ORDER BY nama_lengkap')->fetchAll();
        render('layout',['user'=>$user,'page'=>$page,'content'=>'pengguna','users'=>$users]);
        exit;
    }

    if ($page === 'laporan') {
        require_role(['admin','petugas']);
        $pdo=db();
        $period = $_GET['periode'] ?? 'bulanan';
        if (!in_array($period, ['mingguan','bulanan','tahunan'], true)) $period = 'bulanan';
        $selectedDate = $_GET['tanggal'] ?? date('Y-m-d');
        if (!is_string($selectedDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) || !checkdate((int)substr($selectedDate,5,2), (int)substr($selectedDate,8,2), (int)substr($selectedDate,0,4))) {
            $selectedDate = date('Y-m-d');
        }
        $selectedDay = new DateTimeImmutable($selectedDate);
        if ($period === 'mingguan') {
            $rangeStart = $selectedDay->modify('monday this week')->setTime(0,0);
            $rangeEnd = $rangeStart->modify('+7 days');
            $periodLabel = 'Minggu ' . $rangeStart->format('d/m/Y') . '–' . $rangeEnd->modify('-1 day')->format('d/m/Y');
        } elseif ($period === 'tahunan') {
            $rangeStart = $selectedDay->setDate((int)$selectedDay->format('Y'),1,1)->setTime(0,0);
            $rangeEnd = $rangeStart->modify('+1 year');
            $periodLabel = 'Tahun ' . $rangeStart->format('Y');
        } else {
            $rangeStart = $selectedDay->modify('first day of this month')->setTime(0,0);
            $rangeEnd = $rangeStart->modify('+1 month');
            $monthNames = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            $periodLabel = $monthNames[(int)$rangeStart->format('n')] . ' ' . $rangeStart->format('Y');
        }
        $rangeStartValue = $rangeStart->format('Y-m-d');
        $rangeEndValue = $rangeEnd->format('Y-m-d');
        $inventory=$pdo->query('SELECT * FROM v_inventaris_barang ORDER BY nama_barang')->fetchAll();
        $loanStmt=$pdo->prepare('SELECT * FROM v_laporan_peminjaman WHERE COALESCE(tgl_kembali,tgl_pinjam)>=? AND COALESCE(tgl_kembali,tgl_pinjam)<? ORDER BY id_peminjaman DESC');
        $loanStmt->execute([$rangeStartValue,$rangeEndValue]);
        $loans=$loanStmt->fetchAll();
        $totals=[
            'denda'=>array_sum(array_map(static fn($row)=>(float)$row['denda'],$loans)),
            'dipinjam'=>count(array_filter($loans,static fn($row)=>$row['status']==='disetujui')),
            'pengembalian'=>count(array_filter($loans,static fn($row)=>!empty($row['tgl_kembali']))),
            'transaksi'=>count($loans),
        ];
        $reportData=['inventory'=>$inventory,'loans'=>$loans,'totals'=>$totals,'period'=>$period,'selectedDate'=>$selectedDate,'periodLabel'=>$periodLabel,'rangeStart'=>$rangeStartValue,'rangeEnd'=>$rangeEndValue];
        if (($_GET['ekspor'] ?? '') === 'pdf') {
            render('laporan_pdf',$reportData+['user'=>$user]);
            exit;
        }
        render('layout',['user'=>$user,'page'=>$page,'content'=>'laporan']+$reportData);
        exit;
    }

    if ($page === 'aktivitas') {
        require_role(['admin','petugas']);
        $pdo=db();
        $activity=$pdo->query('SELECT l.*,u.nama_lengkap FROM log_aktivitas l LEFT JOIN users u ON u.id_user=l.id_user ORDER BY l.waktu DESC LIMIT 200')->fetchAll();
        render('layout',['user'=>$user,'page'=>$page,'content'=>'aktivitas','activity'=>$activity]);
        exit;
    }
} catch (PDOException $e) {
    http_response_code(500);
    safe_error_message($e);
    render('db_error');
}
