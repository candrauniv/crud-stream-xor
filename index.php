
<?php
ob_start();
session_start();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once 'config/database.php';
require_once 'functions/xor.php';

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$fields = ['hostname', 'ip_address', 'vendor', 'location'];

// Escape HTML
function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Notifikasi
function flash($type, $message)
{
    $_SESSION['flash'] = [$type, $message];

    header('Location: index.php', true, 303);
    exit;
}

// Validasi perangkat
function valid($row)
{
    if (count($row) !== 4) {
        return false;
    }

    foreach ($row as $value) {
        if (
            !is_string($value) ||
            trim($value) === '' ||
            strlen($value) > 100 ||
            !preg_match('//u', $value) ||
            preg_match('/[\x00-\x1F\x7F]/', $value)
        ) {
            return false;
        }
    }

    return filter_var(
        $row[1],
        FILTER_VALIDATE_IP
    ) !== false;
}

// Validasi duplikat
function duplicate($conn, $row, $id = 0)
{
    $stmt = $conn->prepare(
        'SELECT id FROM devices
         WHERE (
            BINARY hostname = BINARY ?
            OR BINARY ip_address = BINARY ?
         )
         AND id <> ?
         LIMIT 1'
    );

    $stmt->bind_param(
        'ssi',
        $row[0],
        $row[1],
        $id
    );

    $stmt->execute();

    $found = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $found;
}

// Insert perangkat
function insertDevice($conn, $row)
{
    $stmt = $conn->prepare(
        'INSERT INTO devices
         (hostname, ip_address, vendor, location)
         VALUES (?, ?, ?, ?)'
    );

    $stmt->bind_param('ssss', ...$row);
    $stmt->execute();
    $stmt->close();
}

// Validasi selected ID
function ids($raw)
{
    if (
        !is_string($raw) ||
        !preg_match('/^\d+(,\d+)*$/D', $raw)
    ) {
        throw new RuntimeException(
            'Pilihan perangkat tidak valid.'
        );
    }

    $selected = array_values(
        array_unique(
            array_map('intval', explode(',', $raw))
        )
    );

    if (in_array(0, $selected, true)) {
        throw new RuntimeException('ID tidak valid.');
    }

    return $selected;
}

// Output CSV
function csvOutput($filename)
{
    session_write_close();

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: text/csv; charset=UTF-8');

    header(
        'Content-Disposition: attachment; filename="' .
        $filename . '"'
    );

    header('Cache-Control: no-store');

    $file = fopen('php://output', 'w');

    fwrite($file, "\xEF\xBB\xBF");

    return $file;
}

// Menulis CSV
function csvRow($file, $row)
{
    fputcsv($file, $row, ',', '"', '');
}

// JSON Response
function jsonResponse($data, $status = 200)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);

    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// Preview Import CSV
function previewCSV($conn, $mode)
{
    $file = $_FILES['csv_file'] ?? null;

    if (
        !$file ||
        $file['error'] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file['tmp_name']) ||
        $file['size'] === 0 ||
        $file['size'] > 2097152 ||
        strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        ) !== 'csv'
    ) {
        throw new RuntimeException(
            'File CSV tidak valid atau melebihi 2 MB.'
        );
    }

    if (!in_array($mode, ['plaintext', 'ciphertext'], true)) {
        throw new RuntimeException(
            'Format import tidak valid.'
        );
    }

    $handle = fopen($file['tmp_name'], 'r');

    if (!$handle) {
        throw new RuntimeException(
            'File tidak dapat dibaca.'
        );
    }

    try {

        // Membaca header CSV
        $header = null;

        while (($line = fgets($handle)) !== false) {

            $line = preg_replace(
                '/^\xEF\xBB\xBF/',
                '',
                $line
            );

            if (trim($line) === '') {
                continue;
            }

            $header = array_map(
                fn($value) => strtolower(trim($value)),
                str_getcsv($line, ',', '"', '')
            );

            break;
        }

        $expected = [
            'hostname',
            'ip address',
            'vendor',
            'lokasi'
        ];

        $hasId = $header === array_merge(
            ['id'],
            $expected
        );

        if (!$hasId && $header !== $expected) {
            throw new RuntimeException(
                'Header CSV tidak sesuai template.'
            );
        }

        $rows = [];
        $stored = [];

        // Membaca isi CSV
        while (
            ($row = fgetcsv(
                $handle,
                0,
                ',',
                '"',
                ''
            )) !== false
        ) {

            $row = array_map(
                fn($value) => trim((string)$value),
                $row
            );

            if (!array_filter($row, fn($v) => $v !== '')) {
                continue;
            }

            if (count($rows) >= 2000) {
                throw new RuntimeException(
                    'Maksimal 2000 baris per import.'
                );
            }

            if ($hasId) {
                array_shift($row);
            }

            $ok = count($row) === 4;

            // Dekripsi ciphertext
            if ($ok && $mode === 'ciphertext') {

                foreach ($row as $value) {

                    $decoded = base64_decode($value, true);

                    if (
                        $decoded === false ||
                        $value === '' ||
                        base64_encode($decoded) !== $value
                    ) {
                        $ok = false;
                        break;
                    }
                }

                if ($ok) {
                    $row = array_map('decrypt', $row);
                }
            }

            $ok = $ok && valid($row);

            $status = 'Tidak valid';

            $index = count($rows);

            if ($ok) {

                $encrypted = array_map(
                    'encrypt',
                    $row
                );

                $status = duplicate($conn, $encrypted)
                    ? 'Duplikat'
                    : 'Valid';

                if ($status === 'Valid') {
                    $stored[$index] = $encrypted;
                }
            }

            $rows[] = [
                'id' => $index,
                'values' => $ok
                    ? $row
                    : ['—', '—', '—', '—'],
                'status' => $status
            ];
        }

        if (!$rows) {
            throw new RuntimeException(
                'Tidak ada data CSV.'
            );
        }

        $token = bin2hex(random_bytes(16));

        $_SESSION['import_preview'] = [
            'token' => $token,
            'rows' => $stored,
            'expires' => time() + 900
        ];

        return [
            'token' => $token,
            'rows' => $rows
        ];

    } finally {

        fclose($handle);
    }
}

// Download template CSV
if (isset($_GET['template'])) {

    $file = csvOutput('inventory-template.csv');

    csvRow($file, [
        'Hostname',
        'IP Address',
        'Vendor',
        'Lokasi'
    ]);

    csvRow($file, [
        'LAB-RTR-11',
        '192.0.2.11',
        'Nokia',
        'Lab A'
    ]);

    fclose($file);
    exit;
}

// Proses POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Validasi CSRF
    if (
        !is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {
        http_response_code(403);
        exit('Request tidak valid.');
    }

    try {

        // Preview Import
        if ($action === 'preview') {

            unset($_SESSION['import_preview']);

            jsonResponse(
                previewCSV(
                    $conn,
                    $_POST['import_mode'] ?? ''
                )
            );
        }

        // Export Data dan Export Selected
        if ($action === 'export') {

            $mode = $_POST['mode'] ?? '';

            if (!in_array($mode, ['plaintext', 'ciphertext'], true)) {
                throw new RuntimeException(
                    'Format export tidak valid.'
                );
            }

            $raw = $_POST['selected_ids'] ?? '';

            $where = $raw === ''
                ? ''
                : ' WHERE id IN (' .
                    implode(',', ids($raw)) . ')';

            $result = $conn->query(
                'SELECT * FROM devices' .
                $where .
                ' ORDER BY id'
            );

            $file = csvOutput(
                'inventory-' . $mode . '.csv'
            );

            csvRow($file, [
                'ID',
                'Hostname',
                'IP Address',
                'Vendor',
                'Lokasi'
            ]);

            while ($row = $result->fetch_assoc()) {

                $data = [$row['id']];

                foreach ($fields as $field) {

                    $value = $mode === 'plaintext'
                        ? decrypt($row[$field])
                        : $row[$field];

                    // Proteksi CSV formula injection
                    if (
                        $mode === 'plaintext' &&
                        preg_match(
                            '/^[\s\x00-\x1F]*[=+@-]/',
                            $value
                        )
                    ) {
                        $value = "'" . $value;
                    }

                    $data[] = $value;
                }

                csvRow($file, $data);
            }

            fclose($file);
            exit;
        }

        // Import Selected
        if ($action === 'import') {

            $preview = $_SESSION['import_preview'] ?? null;

            $token = $_POST['preview_token'] ?? '';

            if (
                !$preview ||
                !is_string($token) ||
                !hash_equals($preview['token'], $token) ||
                $preview['expires'] < time()
            ) {
                throw new RuntimeException(
                    'Preview kedaluwarsa. Upload ulang CSV.'
                );
            }

            $raw = $_POST['selected_rows'] ?? '';

            if (
                !is_string($raw) ||
                !preg_match('/^\d+(,\d+)*$/D', $raw)
            ) {
                throw new RuntimeException(
                    'Pilih perangkat terlebih dahulu.'
                );
            }

            $selected = array_unique(
                array_map('intval', explode(',', $raw))
            );

            foreach ($selected as $index) {

                if (!isset($preview['rows'][$index])) {
                    throw new RuntimeException(
                        'Pilihan import tidak valid.'
                    );
                }
            }

            $imported = 0;
            $duplicates = 0;

            $conn->begin_transaction();

            try {

                foreach ($selected as $index) {

                    $row = $preview['rows'][$index];

                    if (duplicate($conn, $row)) {
                        $duplicates++;
                        continue;
                    }

                    insertDevice($conn, $row);

                    $imported++;
                }

                $conn->commit();

            } catch (Throwable $error) {

                $conn->rollback();

                throw $error;
            }

            unset($_SESSION['import_preview']);

            flash(
                'success',
                "Import selesai: $imported berhasil, " .
                "$duplicates duplikat dilewati."
            );
        }

        $id = (int)($_POST['id'] ?? 0);

        // Delete dan Delete Selected
        if (
            $action === 'delete' ||
            $action === 'bulk_delete'
        ) {

            $selected = $action === 'delete'
                ? ids((string)$id)
                : ids($_POST['selected_ids'] ?? '');

            $conn->query(
                'DELETE FROM devices WHERE id IN (' .
                implode(',', $selected) . ')'
            );

            flash(
                'success',
                $conn->affected_rows .
                ' perangkat berhasil dihapus.'
            );
        }

        // Create dan Update
        if (
            $action === 'create' ||
            $action === 'update'
        ) {

            $row = [];

            foreach ($fields as $field) {

                $value = $_POST[$field] ?? '';

                $row[] = is_string($value)
                    ? trim($value)
                    : '';
            }

            if (!valid($row)) {
                throw new RuntimeException(
                    'Data perangkat tidak valid.'
                );
            }

            // Enkripsi Stream XOR
            $row = array_map('encrypt', $row);

            if (
                duplicate(
                    $conn,
                    $row,
                    $action === 'update' ? $id : 0
                )
            ) {
                throw new RuntimeException(
                    'Hostname atau IP address sudah terdaftar.'
                );
            }

            if ($action === 'create') {

                insertDevice($conn, $row);

            } else {

                $stmt = $conn->prepare(
                    'UPDATE devices SET
                     hostname = ?,
                     ip_address = ?,
                     vendor = ?,
                     location = ?
                     WHERE id = ?'
                );

                $row[] = $id;

                $stmt->bind_param('ssssi', ...$row);
                $stmt->execute();
                $stmt->close();
            }

            flash(
                'success',
                $action === 'create'
                    ? 'Perangkat berhasil ditambahkan.'
                    : 'Data perangkat berhasil diperbarui.'
            );
        }

        throw new RuntimeException(
            'Action tidak valid.'
        );

    } catch (Throwable $error) {

        error_log($error->getMessage());

        $message =
            $error instanceof RuntimeException &&
            !($error instanceof mysqli_sql_exception)
                ? $error->getMessage()
                : 'Terjadi kesalahan saat memproses data.';

        if ($action === 'preview') {
            jsonResponse(['error' => $message], 400);
        }

        flash('error', $message);
    }
}

// Read Data
$result = $conn->query(
    'SELECT * FROM devices ORDER BY id'
);

$total = $result->num_rows;

$notice = $_SESSION['flash'] ?? null;

unset($_SESSION['flash']);

$csrf = e($_SESSION['csrf_token']);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Network Inventory</title>

    <link rel="stylesheet" href="assets/style.css">

    <script src="assets/script.js"></script>

</head>

<body>

    <?php // Loading Screen ?>
    <div id="loading-screen" class="loading-screen">

        <div class="loading-content">

            <div class="loading-spinner"></div>

            <h3>Network Inventory</h3>

            <p>Loading...</p>

        </div>

    </div>

    <?php // Notifikasi ?>
    <?php if ($notice): ?>

        <div class="toast toast-<?= e($notice[0]) ?>"
             role="status">

            <span class="toast-icon">
                <?= $notice[0] === 'success' ? '✓' : '!' ?>
            </span>

            <div class="toast-content">

                <strong>
                    <?= $notice[0] === 'success'
                        ? 'Berhasil'
                        : 'Gagal' ?>
                </strong>

                <p><?= e($notice[1]) ?></p>

            </div>

        </div>

    <?php endif; ?>

    <?php // Navbar ?>
    <header class="navbar">

        <div class="nav-container">

            <div class="brand">

                <div class="brand-icon">NI</div>

                <div>
                    <h1>Network Inventory</h1>
                    <p>Device Management System</p>
                </div>

            </div>

            <span class="nav-label">Stream XOR</span>

        </div>

    </header>

    <main class="container">

        <div class="page-heading">

            <h2>Data Perangkat</h2>

            <p>Kelola data perangkat jaringan.</p>

        </div>

        <?php // Summary ?>
        <div class="summary-grid">

            <div class="summary-card">

                <span>Total Perangkat</span>

                <h3><?= $total ?></h3>

                <small>Perangkat terdaftar</small>

            </div>

            <div class="summary-card">

                <span>Kriptografi</span>

                <h3 class="algorithm">Stream XOR</h3>

                <small>Simulasi enkripsi simetris</small>

            </div>

        </div>

        <?php // Daftar Perangkat ?>
        <section class="card" id="device-card">

            <div class="table-header">

                <div>

                    <h3>Daftar Perangkat</h3>

                    <p>
                        Informasi perangkat yang telah terdaftar.
                    </p>

                </div>

                <div class="table-toolbar">

                    <span class="device-count">
                        <?= $total ?> perangkat
                    </span>

                    <?php // Normal Toolbar ?>
                    <div id="normal-actions"
                         class="normal-actions">

                        <button id="toggle-device"
                                type="button"
                                class="btn btn-primary"
                                aria-haspopup="dialog">

                            + Tambah Perangkat

                        </button>

                        <button type="button"
                                class="btn btn-outline"
                                popovertarget="import-popup">

                            Import Data

                        </button>

                        <button type="button"
                                class="btn btn-outline"
                                popovertarget="export-popup">

                            Export Data

                        </button>

                    </div>

                </div>

            </div>

            <?php // Selection Toolbar ?>
            <div id="selection-bar"
                 class="selection-bar"
                 hidden>

                <strong id="selection-count"
                        aria-live="polite"></strong>

                <div class="selection-actions">

                    <button type="button"
                            id="clear-selection"
                            class="btn btn-secondary">

                        Batal Pilih

                    </button>

                    <button type="button"
                            class="btn btn-export"
                            popovertarget="export-popup">

                        Export Terpilih

                    </button>

                    <button type="button"
                            class="btn btn-delete"
                            popovertarget="bulk-popup">

                        Hapus Terpilih

                    </button>

                </div>

            </div>

            <?php // Tabel Perangkat ?>
            <div class="table-responsive">

                <table id="device-table">

                    <thead>

                        <tr>

                            <th>

                                <input id="select-all"
                                       type="checkbox"
                                       aria-label="Pilih semua perangkat">

                            </th>

                            <th>No.</th>
                            <th>Hostname</th>
                            <th>IP Address</th>
                            <th>Vendor</th>
                            <th>Lokasi</th>

                            <th class="action-column">
                                Aksi
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$total): ?>

                            <tr>

                                <td colspan="7"
                                    class="empty-state">

                                    Belum ada perangkat terdaftar.

                                </td>

                            </tr>

                        <?php endif; ?>

                        <?php
                        $no = 1;

                        while ($row = $result->fetch_assoc()):

                            $id = (int)$row['id'];
                        ?>

                            <tr>

                                <td>

                                    <input class="device-check"
                                           type="checkbox"
                                           value="<?= $id ?>"
                                           aria-label="Pilih <?= e(decrypt($row['hostname'])) ?>">

                                </td>

                                <td><?= $no++ ?></td>

                                <td class="hostname">

                                    <?= e(decrypt($row['hostname'])) ?>

                                </td>

                                <td>

                                    <span class="ip-address">

                                        <?= e(decrypt($row['ip_address'])) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= e(decrypt($row['vendor'])) ?>

                                </td>

                                <td>

                                    <?= e(decrypt($row['location'])) ?>

                                </td>

                                <td class="action-column">

                                    <div class="table-actions">

                                        <button type="button"
                                                class="btn btn-edit edit-device"
                                                data-id="<?= $id ?>"

                                            <?php foreach ($fields as $field): ?>

                                                data-<?= $field ?>="<?= e(decrypt($row[$field])) ?>"

                                            <?php endforeach; ?>>

                                            Edit

                                        </button>

                                        <button type="button"
                                                class="btn btn-delete"
                                                popovertarget="delete-<?= $id ?>">

                                            Hapus

                                        </button>

                                    </div>

                                    <?php // Delete Popup ?>
                                    <section class="toast toast-confirm"
                                             id="delete-<?= $id ?>"
                                             popover="auto">

                                        <div class="toast-header">

                                            <span class="toast-icon">!</span>

                                            <div class="toast-content">

                                                <strong>Hapus Perangkat</strong>

                                                <p>

                                                    Yakin ingin menghapus

                                                    <?= e(decrypt($row['hostname'])) ?>?

                                                </p>

                                            </div>

                                        </div>

                                        <form method="post">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= $csrf ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= $id ?>">

                                            <div class="toast-actions">

                                                <button type="button"
                                                        class="btn btn-secondary"
                                                        popovertarget="delete-<?= $id ?>"
                                                        popovertargetaction="hide">

                                                    Batal

                                                </button>

                                                <button type="submit"
                                                        class="btn btn-danger">

                                                    Ya, Hapus

                                                </button>

                                            </div>

                                        </form>

                                    </section>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">

                Data disimpan dalam bentuk ciphertext menggunakan Stream XOR.

            </div>

        </section>

        <?php // Modal Tambah dan Edit Perangkat ?>
        <dialog id="device-dialog"
                aria-labelledby="device-title">

            <div class="device-modal-header">

                <div>

                    <h3 id="device-title">
                        Tambah Perangkat
                    </h3>

                    <p>
                        Lengkapi informasi perangkat jaringan.
                    </p>

                </div>

                <button type="button"
                        id="close-device"
                        class="modal-close"
                        aria-label="Tutup">

                    ×

                </button>

            </div>

            <form id="device-form"
                  method="post"
                  action="index.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $csrf ?>">

                <input type="hidden"
                       name="action"
                       value="create">

                <input type="hidden"
                       name="id"
                       value="">

                <div class="form-grid">

                    <?php foreach (
                        array_combine(
                            $fields,
                            [
                                'Hostname',
                                'IP Address',
                                'Vendor',
                                'Lokasi'
                            ]
                        ) as $field => $label
                    ): ?>

                        <div class="form-group">

                            <label for="<?= $field ?>">
                                <?= $label ?>
                            </label>

                            <input id="<?= $field ?>"
                                   name="<?= $field ?>"
                                   maxlength="<?= $field === 'ip_address' ? 45 : 100 ?>"
                                   required>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="form-actions">

                    <button type="button"
                            id="cancel-device"
                            class="btn btn-secondary">

                        Batal

                    </button>

                    <button id="save-device"
                            type="submit"
                            class="btn btn-primary">

                        Simpan Perangkat

                    </button>

                </div>

            </form>

        </dialog>

        <?php // Popup Import ?>
        <section id="import-popup"
                 class="toast toast-confirm toast-transfer"
                 popover="auto">

            <div class="toast-header">

                <span class="toast-icon">↑</span>

                <div class="toast-content">

                    <strong>Import Data</strong>

                    <p>Pilih format dan file CSV.</p>

                </div>

            </div>

            <form id="upload-form"
                  method="post"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $csrf ?>">

                <input type="hidden"
                       name="action"
                       value="preview">

                <div class="transfer-options">

                    <label class="transfer-option">

                        <span>Plaintext (.csv)</span>

                        <input type="radio"
                               name="import_mode"
                               value="plaintext"
                               checked>

                    </label>

                    <label class="transfer-option">

                        <span>Ciphertext (.csv)</span>

                        <input type="radio"
                               name="import_mode"
                               value="ciphertext">

                    </label>

                </div>

                <label class="upload-area">

                    <strong>Pilih file CSV</strong>

                    <input type="file"
                           name="csv_file"
                           accept=".csv,text/csv"
                           required>

                    <small>Maksimal 2 MB</small>

                </label>

                <a class="template-link"
                   href="?template=1"
                   download>

                    ↓ Download Template CSV

                </a>

                <p id="upload-error"
                   class="file-error"
                   role="alert"></p>

                <div class="toast-actions">

                    <button type="button"
                            class="btn btn-secondary"
                            popovertarget="import-popup"
                            popovertargetaction="hide">

                        Batal

                    </button>

                    <button type="submit"
                            class="btn btn-primary">

                        Preview Data

                    </button>

                </div>

            </form>

        </section>

        <?php // Popup Export ?>
        <section id="export-popup"
                 class="toast toast-confirm toast-transfer"
                 popover="auto">

            <div class="toast-header">

                <span class="toast-icon">↓</span>

                <div class="toast-content">

                    <strong id="export-title">
                        Export Data
                    </strong>

                    <p id="export-description">
                        Export seluruh perangkat.
                    </p>

                </div>

            </div>

            <form id="export-form" method="post">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $csrf ?>">

                <input type="hidden"
                       name="action"
                       value="export">

                <input type="hidden"
                       name="selected_ids">

                <div class="transfer-options">

                    <button type="submit"
                            class="transfer-option"
                            name="mode"
                            value="plaintext">

                        <span>Plaintext (.csv)</span>

                        <span>↓</span>

                    </button>

                    <button type="submit"
                            class="transfer-option"
                            name="mode"
                            value="ciphertext">

                        <span>Ciphertext (.csv)</span>

                        <span>↓</span>

                    </button>

                </div>

                <div class="toast-actions">

                    <button type="button"
                            class="btn btn-secondary"
                            popovertarget="export-popup"
                            popovertargetaction="hide">

                        Batal

                    </button>

                </div>

            </form>

        </section>

        <?php // Bulk Delete Popup ?>
        <section id="bulk-popup"
                 class="toast toast-confirm"
                 popover="auto">

            <div class="toast-header">

                <span class="toast-icon">!</span>

                <div class="toast-content">

                    <strong>Hapus Perangkat</strong>

                    <p id="bulk-description"></p>

                </div>

            </div>

            <form id="bulk-form" method="post">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $csrf ?>">

                <input type="hidden"
                       name="action"
                       value="bulk_delete">

                <input type="hidden"
                       name="selected_ids">

                <div class="toast-actions">

                    <button type="button"
                            class="btn btn-secondary"
                            popovertarget="bulk-popup"
                            popovertargetaction="hide">

                        Batal

                    </button>

                    <button type="submit"
                            class="btn btn-danger">

                        Ya, Hapus

                    </button>

                </div>

            </form>

        </section>

        <?php // Import Preview Dialog ?>
        <dialog id="preview-dialog"
                aria-labelledby="preview-title">

            <div class="table-header">

                <div>

                    <h3 id="preview-title">
                        Preview Import Data
                    </h3>

                    <p id="preview-filename"></p>

                </div>

                <button type="button"
                        id="close-preview"
                        class="btn btn-secondary">

                    Batal

                </button>

            </div>

            <div class="table-responsive preview-table">

                <table>

                    <thead>

                        <tr>

                            <th>

                                <input id="preview-all"
                                       type="checkbox"
                                       aria-label="Pilih semua data valid">

                            </th>

                            <th>Hostname</th>
                            <th>IP Address</th>
                            <th>Vendor</th>
                            <th>Lokasi</th>
                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody id="preview-body"></tbody>

                </table>

            </div>

            <form id="commit-form" method="post">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $csrf ?>">

                <input type="hidden"
                       name="action"
                       value="import">

                <input type="hidden"
                       name="preview_token">

                <input type="hidden"
                       name="selected_rows">

                <div class="form-actions">

                    <span id="preview-count"></span>

                    <button type="button"
                            id="clear-preview"
                            class="btn btn-secondary">

                        Batal Pilih

                    </button>

                    <button id="commit-button"
                            type="submit"
                            class="btn btn-primary"
                            disabled>

                        Import (0)

                    </button>

                </div>

            </form>

        </dialog>

        <?php // Footer ?>
        <footer>

            &copy; <?= date('Y') ?>

            Network Inventory | Stream XOR

        </footer>

    </main>

</body>

</html>
