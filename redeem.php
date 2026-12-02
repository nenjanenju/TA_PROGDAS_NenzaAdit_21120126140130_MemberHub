
<?php
require_once "config/database.php";

$pesan = "";
$error = "";

// Daftar hadiah
$rewards = [
    10 => 5000,
    25 => 15000,
    50 => 30000
];

// Proses penukaran
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $member_id = (int) ($_POST["member_id"] ?? 0);
    $points = (int) ($_POST["points"] ?? 0);

    if ($member_id <= 0 || !isset($rewards[$points])) {
        $error = "Data penukaran tidak valid.";
    } else {

        try {
            $pdo->beginTransaction();

            // Mengunci data member selama proses penukaran
            $stmt = $pdo->prepare(
                "SELECT id, name, points FROM members
                 WHERE id = ? AND archived_at IS NULL FOR UPDATE"
            );

            $stmt->execute([$member_id]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$member) {
                throw new Exception("Member tidak ditemukan.");
            }

            if ($member["points"] < $points) {
                throw new Exception("Poin member tidak mencukupi.");
            }

            $discount = $rewards[$points];

            // Mengurangi saldo poin
            $update = $pdo->prepare(
                "UPDATE members
                 SET points = points - ?
                 WHERE id = ? AND points >= ?"
            );

            $update->execute([$points, $member_id, $points]);

            if ($update->rowCount() !== 1) {
                throw new Exception("Penukaran poin gagal diproses.");
            }

            // Menyimpan riwayat penukaran
            $history = $pdo->prepare(
                "INSERT INTO point_history
                 (member_id, transaction_id, activity_type, points, description, created_at)
                 VALUES (?, NULL, 'redeemed', ?, ?, CURRENT_TIMESTAMP)"
            );

            $description = "Penukaran " . $points .
                " poin menjadi voucher Rp" .
                number_format($discount, 0, ',', '.');

            $history->execute([
                $member_id,
                $points,
                $description
            ]);

            $pdo->commit();

            header("Location: redeem.php?success=1");
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

// Pesan berhasil
if (isset($_GET["success"])) {
    $pesan = "Penukaran poin berhasil!";
}

// Member yang diarsipkan tidak bisa dipilih untuk penukaran baru
$members = $pdo->query(
    "SELECT * FROM members WHERE archived_at IS NULL ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Filter riwayat penukaran berdasarkan tanggal, nama, dan jumlah poin
$dateFrom = $_GET["date_from"] ?? "";
$dateTo = $_GET["date_to"] ?? "";
$nameQuery = trim($_GET["name"] ?? "");
$pointsMin = trim($_GET["points_min"] ?? "");
$pointsMax = trim($_GET["points_max"] ?? "");
$where = ["point_history.activity_type = 'redeemed'"];
$params = [];
if ($dateFrom !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) { $where[] = "DATE(point_history.created_at) >= ?"; $params[] = $dateFrom; }
if ($dateTo !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) { $where[] = "DATE(point_history.created_at) <= ?"; $params[] = $dateTo; }
if ($nameQuery !== "") { $where[] = "members.name LIKE ?"; $params[] = "%" . $nameQuery . "%"; }
if ($pointsMin !== "" && ctype_digit($pointsMin)) { $where[] = "point_history.points >= ?"; $params[] = (int) $pointsMin; }
if ($pointsMax !== "" && ctype_digit($pointsMax)) { $where[] = "point_history.points <= ?"; $params[] = (int) $pointsMax; }
$filterSql = " WHERE " . implode(" AND ", $where);
$count = $pdo->prepare("SELECT COUNT(*) FROM point_history JOIN members ON point_history.member_id = members.id" . $filterSql);
$count->execute($params);
$perPage = 10;
$totalPages = max(1, (int) ceil((int) $count->fetchColumn() / $perPage));
$page = min(max(1, (int) ($_GET["page"] ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;
$sql = "SELECT point_history.*, members.name, members.member_code
        FROM point_history
        JOIN members ON point_history.member_id = members.id
        $filterSql
        ORDER BY point_history.id DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
function redeemDate($value) { return $value ? date("d/m/Y", strtotime($value)) : "—"; }
function redeemPageUrl($page, $filters) { $filters["page"] = $page; return "?" . http_build_query($filters); }
$pageFilters = ["date_from" => $dateFrom, "date_to" => $dateTo, "name" => $nameQuery, "points_min" => $pointsMin, "points_max" => $pointsMax];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Penukaran Poin | MemberHub</title>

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

select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce3ed;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    outline: none;
}

select:focus {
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

.reward-list {
    display: grid;
    gap: 12px;
    margin-bottom: 22px;
}

.reward {
    padding: 15px;
    border: 1px solid #e5eaf2;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.reward strong {
    color: #172f50;
    font-size: 14px;
}

.reward span {
    color: #2457d6;
    font-size: 13px;
    font-weight: 700;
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

.history-filters--redeem { grid-template-columns: repeat(3, minmax(0, 1fr)); }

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
    min-width: 500px;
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
    .history-filters--redeem { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media(max-width: 520px) {
    .history-filters--redeem { grid-template-columns: 1fr; }
}
/* DARK THEME - REDEEM PAGE */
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
.card h3,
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
/* FIX REWARD VISIBILITY */
.reward {
    background: #1c3150 !important;
    border: 1px solid #344d70 !important;
}

.reward strong {
    color: #ffffff !important;
    font-size: 15px !important;
}

.reward span {
    color: #55a0ff !important;
    font-weight: 800 !important;
}

.reward-list {
    color: #ffffff !important;
}

.card h2 {
    color: #ffffff !important;
}

.card label {
    color: #c7d7f0 !important;
}

.card select {
    background: #0b1930 !important;
    color: #ffffff !important;
}

.card select option {
    background: #14243d;
    color: #ffffff;
}
</style>
</head>

<body>

<?php include "config/navigation.php"; ?>

<main class="container">

    <section class="heading">
        <h1>Penukaran Poin</h1>
        <p>Tukarkan loyalty point pelanggan menjadi hadiah voucher.</p>
    </section>

    <section class="content">

        <div class="card">
            <h2>★ Pilihan Reward</h2>

            <div class="reward-list">
                <div class="reward">
                    <strong>10 Poin</strong>
                    <span>Voucher Rp5.000</span>
                </div>

                <div class="reward">
                    <strong>25 Poin</strong>
                    <span>Voucher Rp15.000</span>
                </div>

                <div class="reward">
                    <strong>50 Poin</strong>
                    <span>Voucher Rp30.000</span>
                </div>
            </div>

            <h2>Proses Penukaran</h2>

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

                        <?php foreach ($members as $member): ?>
                            <option value="<?php echo $member["id"]; ?>">
                                <?php echo htmlspecialchars($member["name"]); ?>
                                (<?php echo $member["points"]; ?> poin)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Pilih Reward *</label>

                    <select name="points" required>
                        <option value="">-- Pilih Hadiah --</option>
                        <option value="10">10 Poin - Voucher Rp5.000</option>
                        <option value="25">25 Poin - Voucher Rp15.000</option>
                        <option value="50">50 Poin - Voucher Rp30.000</option>
                    </select>
                </div>

                <button type="submit">Tukarkan Poin</button>

            </form>
        </div>

        <div class="card">
            <h2>Riwayat Penukaran</h2>

            <form method="GET" class="history-filters history-filters--redeem">
                <div class="filter-field"><label>Dari tanggal<input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></label></div>
                <div class="filter-field"><label>Sampai tanggal<input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></label></div>
                <div class="filter-field"><label>Cari nama pelanggan<input type="search" name="name" value="<?php echo htmlspecialchars($nameQuery); ?>" placeholder="Ketik nama yang dicari"></label></div>
                <div class="filter-field"><label>Poin minimum<input type="number" min="0" name="points_min" value="<?php echo htmlspecialchars($pointsMin); ?>" placeholder="Poin"></label></div>
                <div class="filter-field"><label>Poin maksimum<input type="number" min="0" name="points_max" value="<?php echo htmlspecialchars($pointsMax); ?>" placeholder="Poin"></label></div>
                <div class="filter-actions"><button type="submit">Terapkan Filter</button></div>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID Member</th>
                            <th>Nama</th>
                            <th>Poin Ditukar</th>
                            <th>Tanggal Penukaran</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($history) > 0): ?>

                        <?php foreach ($history as $item): ?>
                        <tr>
                            <td class="code">
                                <?php echo htmlspecialchars($item["member_code"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($item["name"]); ?>
                            </td>

                            <td>
                                <?php echo number_format($item["points"]); ?> Poin
                            </td>

                            <td><?php echo htmlspecialchars(redeemDate($item["created_at"])); ?></td>

                            <td>
                                <?php echo htmlspecialchars($item["description"]); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada penukaran poin.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; flex-wrap:wrap; color:#91a4c2; font-size:13px;">
                <span>Halaman <?php echo $page; ?> dari <?php echo $totalPages; ?></span>
                <div style="display:flex; gap:8px;">
                    <?php if ($page > 1): ?><a class="nav-link" href="<?php echo htmlspecialchars(redeemPageUrl($page - 1, $pageFilters)); ?>">Sebelumnya</a><?php endif; ?>
                    <?php if ($page < $totalPages): ?><a class="nav-link" href="<?php echo htmlspecialchars(redeemPageUrl($page + 1, $pageFilters)); ?>">Berikutnya</a><?php endif; ?>
                </div>
            </div>
        </div>

    </section>

</main>

</body>
</html>
