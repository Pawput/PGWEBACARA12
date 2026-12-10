
<?php
session_start();

require_once __DIR__ . "/config/koneksi.php";

// ==========================================
// 1. TOKEN KEAMANAN FORM
// ==========================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];
$message = "";
$messageType = "";


// ==========================================
// 2. MEMPROSES EDIT DAN DELETE
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrfToken, $submittedToken)) {
        die("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $action = $_POST["action"] ?? "";
    $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);

    if (!$id || $id < 1) {
        die("ID industri tidak valid.");
    }

    if ($action === "update") {

        $nama = trim($_POST["nama"] ?? "");
        $jenis = trim($_POST["jenis"] ?? "");
        $latitude = $_POST["latitude"] ?? "";
        $longitude = $_POST["longitude"] ?? "";

        if (
            $nama === "" ||
            $jenis === "" ||
            !is_numeric($latitude) ||
            !is_numeric($longitude)
        ) {
            $_SESSION["flash"] = [
                "type" => "error",
                "text" => "Data tidak valid. Periksa kembali formulir."
            ];

        } elseif (
            (float)$latitude < -90 ||
            (float)$latitude > 90 ||
            (float)$longitude < -180 ||
            (float)$longitude > 180
        ) {
            $_SESSION["flash"] = [
                "type" => "error",
                "text" => "Nilai koordinat berada di luar rentang yang valid."
            ];

        } else {

            $stmt = $conn->prepare(
                "UPDATE industri
                 SET nama = ?, jenis = ?, latitude = ?, longitude = ?
                 WHERE id = ?"
            );

            $lat = (float)$latitude;
            $lng = (float)$longitude;

            $stmt->bind_param(
                "s sdd i",
                $nama,
                $jenis,
                $lat,
                $lng,
                $id
            );

            if ($stmt->execute()) {
                $_SESSION["flash"] = [
                    "type" => "success",
                    "text" => "Data industri berhasil diperbarui."
                ];
            } else {
                $_SESSION["flash"] = [
                    "type" => "error",
                    "text" => "Data gagal diperbarui: " . $stmt->error
                ];
            }

            $stmt->close();
        }

    } elseif ($action === "delete") {

        $stmt = $conn->prepare(
            "DELETE FROM industri WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $_SESSION["flash"] = [
                "type" => "success",
                "text" => "Data industri berhasil dihapus."
            ];
        } else {
            $_SESSION["flash"] = [
                "type" => "error",
                "text" => "Data gagal dihapus: " . $stmt->error
            ];
        }

        $stmt->close();
    }

    header("Location: index.php");
    exit;
}


// ==========================================
// 3. PESAN HASIL AKSI
// ==========================================

if (isset($_SESSION["flash"])) {
    $message = $_SESSION["flash"]["text"];
    $messageType = $_SESSION["flash"]["type"];
    unset($_SESSION["flash"]);
}


// ==========================================
// 4. MENGAMBIL DATA INDUSTRI
// ==========================================

$query = "
    SELECT id, nama, jenis, latitude, longitude
    FROM industri
    ORDER BY id ASC
";

$result = $conn->query($query);

if (!$result) {
    die("Gagal mengambil data: " . $conn->error);
}

$dataIndustri = [];

while ($row = $result->fetch_assoc()) {
    $dataIndustri[] = [
        "id" => (int)$row["id"],
        "nama" => $row["nama"],
        "jenis" => $row["jenis"],
        "latitude" => (float)$row["latitude"],
        "longitude" => (float)$row["longitude"]
    ];
}


// ==========================================
// 5. STATISTIK
// ==========================================

$totalIndustri = count($dataIndustri);

$resultJenis = $conn->query(
    "SELECT COUNT(DISTINCT jenis) AS total FROM industri"
);

$totalJenis = (int)$resultJenis->fetch_assoc()["total"];

$resultKoordinat = $conn->query(
    "SELECT COUNT(*) AS total
     FROM industri
     WHERE latitude IS NOT NULL
     AND longitude IS NOT NULL"
);

$totalKoordinat = (int)$resultKoordinat->fetch_assoc()["total"];


// ==========================================
// 6. DATA UNTUK JAVASCRIPT
// ==========================================

$jsonIndustri = json_encode(
    $dataIndustri,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP |
    JSON_INVALID_UTF8_SUBSTITUTE
);

if ($jsonIndustri === false) {
    $jsonIndustri = "[]";
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>WebGIS Persebaran Industri Kabupaten Bantul</title>

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="container">

    <!-- HEADER -->

    <header class="header">
        <h1>WebGIS Persebaran Industri Kabupaten Bantul</h1>
        <p>
            Sistem Informasi Geografis Persebaran Industri
            Kabupaten Bantul, Daerah Istimewa Yogyakarta
        </p>
    </header>


    <!-- NOTIFIKASI -->

    <?php if ($message !== ""): ?>
        <div class="alert alert-<?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>


    <!-- STATISTIK -->

    <h2 class="section-title">Informasi Data Industri</h2>

    <section class="stats">

        <div class="stat-card">
            <p>Total Industri</p>
            <h2><?= number_format($totalIndustri, 0, ",", ".") ?></h2>
        </div>

        <div class="stat-card">
            <p>Jenis Industri</p>
            <h2><?= number_format($totalJenis, 0, ",", ".") ?></h2>
        </div>

        <div class="stat-card">
            <p>Data Memiliki Koordinat</p>
            <h2><?= number_format($totalKoordinat, 0, ",", ".") ?></h2>
        </div>

    </section>


    <!-- PETA -->

    <section class="card">

        <div class="map-heading">
            <h2>Peta Persebaran Industri Kabupaten Bantul</h2>
            <p>
                Peta interaktif menggunakan LeafletJS,
                OpenStreetMap, dan GeoServer.
            </p>
        </div>

        <div id="map"></div>

    </section>


    <!-- TABEL -->

    <section class="card">

        <h2 class="section-title">
            Tabel Data Industri Kabupaten Bantul
        </h2>

        <div class="table-toolbar">

            <p>
                Total data:
                <strong><?= number_format($totalIndustri, 0, ",", ".") ?></strong>
            </p>

            <input
                type="text"
                id="searchInput"
                class="search-input"
                placeholder="Cari nama atau jenis industri..."
            >

        </div>


        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Industri</th>
                        <th>Jenis Industri</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="tableBody">

                <?php if ($totalIndustri > 0): ?>

                    <?php foreach ($dataIndustri as $index => $item): ?>

                        <tr
                            class="data-row"
                            data-id="<?= $item["id"] ?>"
                            data-nama="<?= e($item["nama"]) ?>"
                            data-jenis="<?= e($item["jenis"]) ?>"
                            data-latitude="<?= e($item["latitude"]) ?>"
                            data-longitude="<?= e($item["longitude"]) ?>"
                        >

                            <td><?= $index + 1 ?></td>

                            <td><?= e($item["nama"]) ?></td>

                            <td><?= e($item["jenis"]) ?></td>

                            <td>
                                <?= number_format($item["latitude"], 9, ".", "") ?>
                            </td>

                            <td>
                                <?= number_format($item["longitude"], 9, ".", "") ?>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <button
                                        type="button"
                                        class="btn btn-edit"
                                        onclick="openEditModal(this)"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Yakin ingin menghapus data industri ini? Tindakan ini tidak dapat dibatalkan.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $item["id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-delete"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">Belum ada data industri.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- PAGINATION -->

        <div class="pagination">

            <span id="pageInfo"></span>

            <div class="pagination-actions">

                <button type="button" id="prevBtn" disabled>
                    Sebelumnya
                </button>

                <button type="button" id="nextBtn">
                    Berikutnya
                </button>

            </div>

        </div>

    </section>


    <!-- FOOTER -->

    <footer class="footer">
        <p>WebGIS Persebaran Industri Kabupaten Bantul</p>
        <p>GeoServer | MySQL | PHP | LeafletJS</p>
    </footer>

</div>


<!-- ==========================================
     MODAL EDIT DATA
=========================================== -->

<div class="modal" id="editModal">

    <div class="modal-content">

        <h2>Edit Data Industri</h2>

        <form method="POST" id="editForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($csrfToken) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="update"
            >

            <input
                type="hidden"
                name="id"
                id="editId"
            >

            <div class="form-group">
                <label>Nama Industri</label>
                <input
                    type="text"
                    name="nama"
                    id="editNama"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-group">
                <label>Jenis Industri</label>
                <input
                    type="text"
                    name="jenis"
                    id="editJenis"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label>Latitude</label>
                <input
                    type="number"
                    name="latitude"
                    id="editLatitude"
                    step="any"
                    min="-90"
                    max="90"
                    required
                >
            </div>

            <div class="form-group">
                <label>Longitude</label>
                <input
                    type="number"
                    name="longitude"
                    id="editLongitude"
                    step="any"
                    min="-180"
                    max="180"
                    required
                >
            </div>

            <div class="modal-actions">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="closeEditModal()"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>


<!-- DATA UNTUK PETA -->

<script>
    window.INDUSTRI_DATA = <?= $jsonIndustri ?>;
</script>


<!-- LEAFLET -->

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script src="assets/map.js"></script>


<!-- ==========================================
     JAVASCRIPT TABEL DAN MODAL
=========================================== -->

<script>

const searchInput = document.getElementById("searchInput");
const tableBody = document.getElementById("tableBody");
const prevBtn = document.getElementById("prevBtn");
const nextBtn = document.getElementById("nextBtn");
const pageInfo = document.getElementById("pageInfo");

const allRows = Array.from(
    tableBody.querySelectorAll(".data-row")
);

const rowsPerPage = 10;

let currentPage = 1;
let filteredRows = [...allRows];


// PAGINATION

function renderTable() {

    const totalPages = Math.max(
        1,
        Math.ceil(filteredRows.length / rowsPerPage)
    );

    currentPage = Math.min(currentPage, totalPages);

    allRows.forEach(row => {
        row.style.display = "none";
    });

    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;

    filteredRows.slice(start, end).forEach(row => {
        row.style.display = "";
    });

    pageInfo.textContent =
        `Halaman ${currentPage} dari ${totalPages} | ` +
        `${filteredRows.length} data ditemukan`;

    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= totalPages;
}


// SEARCH

searchInput.addEventListener("input", function() {

    const keyword = this.value.toLowerCase().trim();

    filteredRows = allRows.filter(row => {
        return row.textContent.toLowerCase().includes(keyword);
    });

    currentPage = 1;

    renderTable();
});


// TOMBOL SEBELUMNYA

prevBtn.addEventListener("click", function() {

    if (currentPage > 1) {
        currentPage--;
        renderTable();
    }

});


// TOMBOL BERIKUTNYA

nextBtn.addEventListener("click", function() {

    const totalPages = Math.ceil(
        filteredRows.length / rowsPerPage
    );

    if (currentPage < totalPages) {
        currentPage++;
        renderTable();
    }

});


// MODAL EDIT

function openEditModal(button) {

    const row = button.closest("tr");

    document.getElementById("editId").value =
        row.dataset.id;

    document.getElementById("editNama").value =
        row.dataset.nama;

    document.getElementById("editJenis").value =
        row.dataset.jenis;

    document.getElementById("editLatitude").value =
        row.dataset.latitude;

    document.getElementById("editLongitude").value =
        row.dataset.longitude;

    document.getElementById("editModal").classList.add("show");
}


function closeEditModal() {

    document.getElementById("editModal").classList.remove("show");

}


document.getElementById("editModal").addEventListener(
    "click",
    function(event) {

        if (event.target === this) {
            closeEditModal();
        }

    }
);


// RENDER AWAL

renderTable();

</script>

</body>
</html>

<?php
$conn->close();
?>
