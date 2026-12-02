
<?php
require_once "config/database.php";

$pesan = "";
$error = "";

// Mengambil data member untuk pilihan transaksi
$member_list = $pdo->query(
    "SELECT id, member_code, name, points FROM members WHERE archived_at IS NULL ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Proses transaksi
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $member_id = (int) ($_POST["member_id"] ?? 0);
    $amount = (float) ($_POST["amount"] ?? 0);

    if ($member_id <= 0 || $amount <= 0) {
        $error = "Pilih member dan masukkan nominal pembelian yang valid.";
    } else {

        try {
            // Memastikan member tersedia
            $check = $pdo->prepare("SELECT id FROM members WHERE id = ? AND archived_at IS NULL");
            $check->execute([$member_id]);

            if (!$check->fetch()) {
                throw new Exception("Member tidak ditemukan.");
            }

            // Aturan poin: setiap Rp10.000 = 1 poin
            $earned_points = (int) floor($amount / 10000);

            // Membuat kode transaksi
            $transaction_code = "TRX" . date("ymdHis") . strtoupper(bin2hex(random_bytes(2)));

            // Menyimpan transaksi dan poin secara bersamaan
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO transactions
                (member_id, transaction_code, total_amount, earned_points, transaction_date)
                VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)"
            );

            $stmt->execute([
                $member_id,
                $transaction_code,
                $amount,
                $earned_points
            ]);

            $transaction_id = $pdo->lastInsertId();

            // Menambahkan poin ke member
            $update = $pdo->prepare(
                "UPDATE members SET points = points + ? WHERE id = ?"
            );

            $update->execute([$earned_points, $member_id]);

            // Mencatat riwayat poin jika ada poin yang diperoleh
            if ($earned_points > 0) {
                $history = $pdo->prepare(
                    "INSERT INTO point_history
                    (member_id, transaction_id, activity_type, points, description)
                    VALUES (?, ?, 'earned', ?, ?)"
                );

                $history->execute([
                    $member_id,
                    $transaction_id,
                    $earned_points,
                    "Poin dari pembelian " . $transaction_code
                ]);
            }

            $pdo->commit();

            header("Location: transactions.php?success=1");
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Transaksi gagal: " . $e->getMessage();
        }
    }
}

// Pesan berhasil
if (isset($_GET["success"])) {
    $pesan = "Transaksi berhasil disimpan dan poin telah diperbarui!";
}

// Filter tanggal dan nominal mencakup semua riwayat, lalu ditampilkan per halaman
$dateFrom = $_GET["date_from"] ?? "";
$dateTo = $_GET["date_to"] ?? "";
$nameQuery = trim($_GET["name"] ?? "");
$amountMin = trim($_GET["amount_min"] ?? "");
$amountMax = trim($_GET["amount_max"] ?? "");
$where = [];
$params = [];
if ($dateFrom !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) { $where[] = "DATE(transactions.transaction_date) >= ?"; $params[] = $dateFrom; }
if ($dateTo !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) { $where[] = "DATE(transactions.transaction_date) <= ?"; $params[] = $dateTo; }
if ($nameQuery !== "") { $where[] = "members.name LIKE ?"; $params[] = "%" . $nameQuery . "%"; }
if ($amountMin !== "" && is_numeric($amountMin)) { $where[] = "transactions.total_amount >= ?"; $params[] = (float) $amountMin; }
if ($amountMax !== "" && is_numeric($amountMax)) { $where[] = "transactions.total_amount <= ?"; $params[] = (float) $amountMax; }
$filterSql = $where ? " WHERE " . implode(" AND ", $where) : "";
$count = $pdo->prepare("SELECT COUNT(*) FROM transactions JOIN members ON transactions.member_id = members.id" . $filterSql);
$count->execute($params);
$perPage = 10;
$totalPages = max(1, (int) ceil((int) $count->fetchColumn() / $perPage));
$page = min(max(1, (int) ($_GET["page"] ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;
$sql = "SELECT transactions.*, members.name, members.member_code
        FROM transactions JOIN members ON transactions.member_id = members.id" . $filterSql .
        " ORDER BY transactions.id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
function transactionDate($value) { return $value ? date("d/m/Y", strtotime($value)) : "—"; }
function transactionPageUrl($page, $filters) { $filters["page"] = $page; return "?" . http_build_query($filters); }
$pageFilters = ["date_from" => $dateFrom, "date_to" => $dateTo, "name" => $nameQuery, "amount_min" => $amountMin, "amount_max" => $amountMax];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaksi | MemberHub</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f7fb;
    color: #1e293b;
}

.navbar {
    background: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e8edf4;
}

.brand {
    font-size: 22px;
    font-weight: bold;
    color: #172f50;
}

.nav-link {
    color: #2457d6;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
}

.container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 25px;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    color: #172f50;
    font-size: 28px;
    margin-bottom: 8px;
}

.heading p {
    color: #718096;
    font-size: 14px;
}

.content {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 25px;
    align-items: start;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    border: 1px solid #edf0f5;
    box-shadow: 0 5px 20px rgba(20, 40, 80, 0.04);
}

.card h2 {
    color: #172f50;
    font-size: 18px;
    margin-bottom: 22px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce3ed;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    outline: none;
}

input:focus, select:focus {
    border-color: #2457d6;
}

button {
    width: 100%;
    padding: 13px;
    background: #2457d6;
    border: none;
    border-radius: 8px;
    color: white;
    font-weight: 600;
    cursor: pointer;
}

button:hover {
    background: #1946b8;
}

.message {
    padding: 12px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 13px;
    background: #e5f8ef;
    color: #15803d;
}

.error {
    background: #feecec;
    color: #b91c1c;
}

.rule {
    background: #eef3ff;
    color: #2457d6;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.6;
}

.table-wrapper {
    overflow-x: auto;
}

.history-filters {
    display: grid;
    gap: 12px;
    margin-bottom: 18px;
    padding: 15px;
    border: 1px solid #263d5e;
    border-radius: 12px;
    background: #0b1930;
}

.history-filters--transaction { grid-template-columns: repeat(3, minmax(0, 1fr)); }

.filter-field label {
    display: block;
    margin: 0;
    color: #c7d7f0;
    font-size: 12px;
    font-weight: 600;
}

.filter-field input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 44px;
    margin-top: 7px;
}

.filter-actions {
    grid-column: 1 / -1;
    display: flex;
    justify-content: flex-end;
}

.filter-actions button {
    width: auto;
    min-width: 110px;
    padding: 11px 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf0f5;
    text-align: left;
    font-size: 13px;
}

th {
    background: #f8fafc;
    color: #64748b;
}

td {
    color: #334155;
}

.code {
    color: #2457d6;
    font-weight: 700;
}

.points {
    color: #15803d;
    font-weight: 700;
}

.empty {
    text-align: center;
    color: #94a3b8;
    padding: 30px;
}

@media(max-width: 850px) {
    .content {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 1100px) {
    .history-filters--transaction { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media(max-width: 520px) {
    .history-filters--transaction { grid-template-columns: 1fr; }
}
/* DARK THEME - TRANSACTION PAGE */
body {
    background: #0b1426 !important;
    color: #e5edff !important;
}

.container {
    background: transparent !important;
    color: #e5edff !important;
}

.heading h1,
.heading h2,
.heading p,
.content h2,
.card h2,
.card label {
    color: #e5edff !important;
}

.card {
    background: #14243d !important;
    color: #e5edff !important;
    border: 1px solid #263d5e !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.25) !important;
}

.card input,
.card select,
.card textarea {
    background: #0b1930 !important;
    color: #ffffff !important;
    border: 1px solid #344b6b !important;
}

.card input::placeholder {
    color: #91a4c2 !important;
}

.card table {
    background: #14243d !important;
    color: #e5edff !important;
}

.card th {
    background: #203653 !important;
    color: #ffffff !important;
}

.card td {
    background: #14243d !important;
    color: #dce7fa !important;
    border-color: #293e5c !important;
}
</style>
</head>

<body>

<?php include "config/navigation.php"; ?>
<main class="container">

    <section class="heading">
        <h1>Transaksi Pembelian</h1>
        <p>Catat pembelian pelanggan dan berikan loyalty point secara otomatis.</p>
    </section>

    <section class="content">

        <div class="card">
            <h2>+ Input Transaksi</h2>

            <div class="rule">
                <strong>Aturan Loyalty Point</strong><br>
                Setiap pembelian Rp10.000 mendapatkan 1 poin.
            </div>

            <?php if ($pesan): ?>
                <div class="message">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>Pilih Member *</label>

                    <select name="member_id" required>
                        <option value="">-- Pilih Member --</option>

                        <?php foreach ($member_list as $member): ?>
                            <option value="<?php echo $member["id"]; ?>">
                                <?php echo htmlspecialchars($member["name"]); ?>
                                - <?php echo htmlspecialchars($member["member_code"]); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Nominal Pembelian (Rp) *</label>

                    <input
                        type="number"
                        name="amount"
                        min="1"
                        step="1"
                        placeholder="Contoh: 150000"
                        required
                    >
                </div>

                <button type="submit">Simpan Transaksi</button>

            </form>
        </div>

        <div class="card">
            <h2>Riwayat Transaksi</h2>

            <form method="GET" class="history-filters history-filters--transaction">
                <div class="filter-field"><label>Dari tanggal<input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></label></div>
                <div class="filter-field"><label>Sampai tanggal<input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></label></div>
                <div class="filter-field"><label>Cari nama pelanggan<input type="search" name="name" value="<?php echo htmlspecialchars($nameQuery); ?>" placeholder="Ketik nama yang dicari"></label></div>
                <div class="filter-field"><label>Nominal minimum<input type="number" min="0" step="1" name="amount_min" value="<?php echo htmlspecialchars($amountMin); ?>" placeholder="Rp"></label></div>
                <div class="filter-field"><label>Nominal maksimum<input type="number" min="0" step="1" name="amount_max" value="<?php echo htmlspecialchars($amountMax); ?>" placeholder="Rp"></label></div>
                <div class="filter-actions"><button type="submit">Terapkan Filter</button></div>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Member</th>
                            <th>Total Pembelian</th>
                            <th>Poin Diperoleh</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($transactions) > 0): ?>

                        <?php foreach ($transactions as $trx): ?>
                        <tr>
                            <td class="code">
                                <?php echo htmlspecialchars($trx["transaction_code"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($trx["name"]); ?>
                            </td>

                            <td>
                                Rp<?php echo number_format($trx["total_amount"], 0, ',', '.'); ?>
                            </td>

                            <td class="points">
                                +<?php echo number_format($trx["earned_points"]); ?> Poin
                            </td>
                            <td><?php echo htmlspecialchars(transactionDate($trx["transaction_date"])); ?></td>
                        </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada transaksi.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; flex-wrap:wrap; color:#91a4c2; font-size:13px;">
                <span>Halaman <?php echo $page; ?> dari <?php echo $totalPages; ?></span>
                <div style="display:flex; gap:8px;">
                    <?php if ($page > 1): ?><a class="nav-link" href="<?php echo htmlspecialchars(transactionPageUrl($page - 1, $pageFilters)); ?>">Sebelumnya</a><?php endif; ?>
                    <?php if ($page < $totalPages): ?><a class="nav-link" href="<?php echo htmlspecialchars(transactionPageUrl($page + 1, $pageFilters)); ?>">Berikutnya</a><?php endif; ?>
                </div>
            </div>
        </div>

    </section>

</main>

</body>
</html>
