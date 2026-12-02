
<?php
require_once "config/database.php";

$pesan = "";
$error = "";
$nameInput = "";
$phoneInput = "";
$emailInput = "";

// Proses tambah atau arsipkan member
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (($_POST["action"] ?? "") === "archive") {
        try {
            $archive = $pdo->prepare("UPDATE members SET archived_at = CURRENT_TIMESTAMP WHERE id = ? AND archived_at IS NULL");
            $archive->execute([(int) ($_POST["member_id"] ?? 0)]);
            header("Location: members.php?archived=1");
            exit;
        } catch (PDOException $e) {
            $error = "Gagal mengarsipkan member. Silakan coba lagi.";
        }
    } else {
        $name = trim($_POST["name"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $nameInput = $name;
        $phoneInput = $phone;
        $emailInput = $email;

        if ($name === "" || !preg_match('/^[0-9]{11,13}$/', $phone)) {
            $error = "Nama wajib diisi. Nomor telepon harus berupa 11–13 angka.";
        } else {
            try {
                $sameName = $pdo->prepare("SELECT id FROM members WHERE LOWER(TRIM(name)) = LOWER(?) LIMIT 1");
                $sameName->execute([$name]);
                $samePhone = $pdo->prepare("SELECT id FROM members WHERE phone = ? LIMIT 1");
                $samePhone->execute([$phone]);

                $duplicates = [];
                if ($sameName->fetch()) $duplicates[] = "nama tersebut sudah terdaftar";
                if ($samePhone->fetch()) $duplicates[] = "nomor telepon tersebut sudah terdaftar";

                if ($duplicates) {
                    $error = "Member tidak dapat ditambahkan: " . implode(" dan ", $duplicates) . ".";
                } else {
                    $member_code = "MBH" . date("ymd") . strtoupper(bin2hex(random_bytes(2)));
                    $sql = "INSERT INTO members (member_code, name, phone, email, created_at)
                            VALUES (:code, :name, :phone, :email, CURRENT_TIMESTAMP)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ":code" => $member_code,
                        ":name" => $name,
                        ":phone" => $phone,
                        ":email" => $email
                    ]);
                    header("Location: members.php?success=1");
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Gagal menambahkan member. Silakan coba lagi.";
            }
        }
    }
}

// Pesan berhasil
if (isset($_GET["success"])) {
    $pesan = "Member berhasil ditambahkan!";
}
if (isset($_GET["archived"])) {
    $pesan = "Pelanggan diarsipkan. Riwayat transaksi dan redeem tetap tersimpan.";
}

// Pencarian daftar member berdasarkan satu kolom yang dipilih
$searchBy = $_GET["by"] ?? "name";
$searchable = ["name" => "name", "phone" => "phone", "code" => "member_code"];
if (!isset($searchable[$searchBy])) $searchBy = "name";
$query = trim($_GET["q"] ?? "");
$where = "archived_at IS NULL";
$params = [];
if ($query !== "") {
    $where .= " AND " . $searchable[$searchBy] . " LIKE ?";
    $params[] = "%" . $query . "%";
}
$count = $pdo->prepare("SELECT COUNT(*) FROM members WHERE $where");
$count->execute($params);
$perPage = 10;
$totalPages = max(1, (int) ceil((int) $count->fetchColumn() / $perPage));
$page = min(max(1, (int) ($_GET["page"] ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("SELECT * FROM members WHERE $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
function memberDate($value) { return $value ? date("d/m/Y", strtotime($value)) : "—"; }
function memberPageUrl($page, $searchBy, $query) {
    return "?" . http_build_query(["by" => $searchBy, "q" => $query, "page" => $page]);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Member | MemberHub</title>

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
    text-decoration: none;
    color: #2457d6;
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
    margin-bottom: 17px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #475569;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce3ed;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #2457d6;
}

button {
    width: 100%;
    padding: 13px;
    background: #2457d6;
    border: none;
    border-radius: 8px;
    color: white;
    font-size: 14px;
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

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 500px;
}

th, td {
    text-align: left;
    padding: 15px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

th {
    color: #64748b;
    font-weight: 600;
    background: #f8fafc;
}

td {
    color: #334155;
}

.member-code {
    color: #2457d6;
    font-weight: 700;
}

.points {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 92px;
    white-space: nowrap;
    background: #fff3e5;
    color: #c47a13;
    padding: 7px 12px;
    border-radius: 20px;
    font-weight: 600;
}

.member-search {
    display: grid;
    grid-template-columns: 180px minmax(180px, 1fr) auto;
    gap: 10px;
    margin-bottom: 18px;
}

.member-search select,
.member-search input,
.member-search button {
    width: 100%;
    min-height: 48px;
}

.member-search button {
    width: auto;
    padding: 12px 22px;
}

.row-menu {
    position: relative;
    display: inline-block;
}

.row-menu-toggle {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border: 1px solid #344b6b;
    border-radius: 10px;
    background: #203653;
    color: #e5edff;
    font-size: 24px;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
    list-style: none;
}

.row-menu-toggle::-webkit-details-marker { display: none; }
.row-menu-toggle:hover { background: #294568; }

.row-menu-popup {
    position: absolute;
    top: auto;
    bottom: calc(100% + 6px);
    right: 0;
    z-index: 10;
    min-width: 185px;
    padding: 6px;
    border: 1px solid #344b6b;
    border-radius: 10px;
    background: #14243d;
    box-shadow: 0 12px 28px rgba(0, 0, 0, .35);
}

.row-menu-popup button {
    width: 100%;
    padding: 10px 12px;
    border-radius: 7px;
    background: transparent !important;
    color: #fca5a5;
    text-align: left;
    font-size: 13px;
}

.row-menu-popup button:hover { background: #3a2535 !important; }

.empty {
    text-align: center;
    padding: 35px;
    color: #94a3b8;
}

@media(max-width: 850px) {
    .content {
        grid-template-columns: 1fr;
    }
    .member-search { grid-template-columns: 1fr; }
    .member-search button { width: 100%; }
}
/* DARK THEME - MEMBER PAGE */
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
        <h1>Data Member</h1>
        <p>Kelola dan daftarkan pelanggan baru MemberHub.</p>
    </section>

    <section class="content">

        <div class="card">
            <h2>+ Tambah Member</h2>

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
                    <label>Nama Lengkap *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($nameInput, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Masukkan nama pelanggan" required>
                </div>

                <div class="form-group">
                    <label>Nomor Telepon *</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($phoneInput, ENT_QUOTES, 'UTF-8'); ?>" inputmode="numeric"
                        pattern="[0-9]{11,13}" minlength="11" maxlength="13"
                        title="Masukkan 11 sampai 13 angka tanpa spasi atau tanda baca"
                        placeholder="Contoh: 08123456789" required>
                </div>

                <div class="form-group">
                    <label>Email (Opsional)</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="nama@email.com">
                </div>

                <button type="submit">Daftarkan Member</button>

            </form>
        </div>

        <div class="card">
            <h2>Daftar Pelanggan</h2>

            <form method="GET" class="member-search">
                <select name="by" aria-label="Cari berdasarkan">
                    <option value="name" <?php echo $searchBy === "name" ? "selected" : ""; ?>>Nama</option>
                    <option value="phone" <?php echo $searchBy === "phone" ? "selected" : ""; ?>>Nomor telepon</option>
                    <option value="code" <?php echo $searchBy === "code" ? "selected" : ""; ?>>Kode member</option>
                </select>
                <input type="search" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="Cari sesuai pilihan di kiri...">
                <button type="submit">Cari</button>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID Member</th>
                            <th>Nama</th>
                            <th>Telepon</th>
                            <th>Poin</th>
                            <th>Tanggal Membership</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($members) > 0): ?>

                        <?php foreach ($members as $member): ?>
                        <tr>
                            <td class="member-code">
                                <?php echo htmlspecialchars($member["member_code"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($member["name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($member["phone"]); ?>
                            </td>

                            <td>
                                <span class="points">
                                    <?php echo number_format($member["points"]); ?> Poin
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(memberDate($member["created_at"])); ?></td>
                            <td>
                                <details class="row-menu">
                                    <summary class="row-menu-toggle" aria-label="Menu pelanggan">⋮</summary>
                                    <div class="row-menu-popup">
                                        <form method="POST" onsubmit="return confirm('Arsipkan pelanggan ini? Riwayatnya tetap tersimpan.');">
                                            <input type="hidden" name="action" value="archive">
                                            <input type="hidden" name="member_id" value="<?php echo (int) $member["id"]; ?>">
                                            <button type="submit">Arsipkan pelanggan</button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada pelanggan terdaftar.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; flex-wrap:wrap; color:#91a4c2; font-size:13px;">
                <span>Halaman <?php echo $page; ?> dari <?php echo $totalPages; ?></span>
                <div style="display:flex; gap:8px;">
                    <?php if ($page > 1): ?><a class="nav-link" href="<?php echo htmlspecialchars(memberPageUrl($page - 1, $searchBy, $query)); ?>">Sebelumnya</a><?php endif; ?>
                    <?php if ($page < $totalPages): ?><a class="nav-link" href="<?php echo htmlspecialchars(memberPageUrl($page + 1, $searchBy, $query)); ?>">Berikutnya</a><?php endif; ?>
                </div>
            </div>
        </div>

    </section>

</main>

</body>
</html>
