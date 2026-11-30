
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/config.php";

$baglanti = $db;

$method = $_SERVER["REQUEST_METHOD"];
function saveProductAllergens($baglanti, $productId, $businessId, $allergenIds) {
    foreach ($allergenIds as $allergenId) {
        $allergenId = (int)$allergenId;

        if ($allergenId <= 0) {
            throw new Exception("Geçersiz alerjen seçimi.");
        }

        $check = $baglanti->prepare(
            "SELECT id FROM allergens WHERE id = ? AND business_id = ?"
        );

        $check->bind_param("ii", $allergenId, $businessId);
        $check->execute();
        $check->store_result();

        $exists = $check->num_rows > 0;
        $check->close();

        if (!$exists) {
            throw new Exception("Seçilen alerjen bu işletmeye ait değil.");
        }

        $insert = $baglanti->prepare(
            "INSERT INTO product_allergens (product_id, allergen_id)
             VALUES (?, ?)"
        );

        $insert->bind_param("ii", $productId, $allergenId);
        $insert->execute();
        $insert->close();
    }
}

// Ürünleri listele
if ($method === "GET") {

   $businessParam = trim($_GET["isletme"] ?? "");

if ($businessParam === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "İşletme belirtilmedi."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (ctype_digit($businessParam)) {
    $stmt = $baglanti->prepare(
        "SELECT id FROM businesses WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $businessParam);
} else {
    $stmt = $baglanti->prepare(
        "SELECT id FROM businesses WHERE slug = ? LIMIT 1"
    );
    $stmt->bind_param("s", $businessParam);
}
    $stmt->execute();

    $sonuc = $stmt->get_result();
    $business = $sonuc->fetch_assoc();
    $stmt->close();

    if (!$business) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "İşletme bulunamadı."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $businessId = (int)$business["id"];

    $stmt = $baglanti->prepare(
        "SELECT id, name, category, price, description, image,
ingredients, calories, alcohol_contains, pork_contains, active
 FROM products
 WHERE business_id = ?
 ORDER BY id DESC"
    );

    $stmt->bind_param("i", $businessId);
    $stmt->execute();

    $sonuc = $stmt->get_result();
    $urunler = [];

    while ($satir = $sonuc->fetch_assoc()) {
    $satir["id"] = (int)$satir["id"];
    $satir["price"] = (float)$satir["price"];
    $satir["calories"] = $satir["calories"] !== null
        ? (int)$satir["calories"]
        : null;
        $satir["alcohol_contains"] = $satir["alcohol_contains"] !== null
    ? (int)$satir["alcohol_contains"]
    : null;

$satir["pork_contains"] = $satir["pork_contains"] !== null
    ? (int)$satir["pork_contains"]
    : null;
    $satir["active"] = (bool)$satir["active"];
    $satir["allergenIds"] = [];
    $satir["allergens"] = [];
$allergenStmt = $baglanti->prepare(
    "SELECT pa.allergen_id, a.name
     FROM product_allergens pa
     INNER JOIN allergens a ON a.id = pa.allergen_id
     WHERE pa.product_id = ? AND a.business_id = ?"
);

$allergenStmt->bind_param("ii", $satir["id"], $businessId);
$allergenStmt->execute();

$allergenResult = $allergenStmt->get_result();

while ($allergen = $allergenResult->fetch_assoc()) {
    $satir["allergenIds"][] = (int)$allergen["allergen_id"];
    $satir["allergens"][] = $allergen["name"];
}

$allergenStmt->close();
    $urunler[] = $satir;
}

    echo json_encode([
        "success" => true,
        "products" => $urunler
    ], JSON_UNESCAPED_UNICODE);

    $stmt->close();
    exit;
}

// Yeni ürün ekle
if ($method === "POST") {

    $businessId = getBusinessId();
    $veri = json_decode(file_get_contents("php://input"), true);

    if (!is_array($veri)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz veri."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ad = trim($veri["name"] ?? "");
    $kategori = trim($veri["category"] ?? "");
    $fiyat = (float)($veri["price"] ?? 0);
    $aciklama = trim($veri["description"] ?? "");
    $resim = $veri["image"] ?? "";
    $ingredients = trim($veri["ingredients"] ?? "");

    $calories = ($veri["calories"] ?? "") === ""
        ? null
        : max(0, (int)$veri["calories"]);

    $aktif = !empty($veri["active"]) ? 1 : 0;
$alcoholContains = isset($veri["alcohol_contains"])
    ? (int)$veri["alcohol_contains"]
    : null;

$porkContains = isset($veri["pork_contains"])
    ? (int)$veri["pork_contains"]
    : null;
    $allergenIds = $veri["allergenIds"] ?? [];

    if (!is_array($allergenIds)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz alerjen listesi."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $allergenIds = array_unique(array_map("intval", $allergenIds));

    if ($ad === "" || $kategori === "") {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Ürün adı ve kategori zorunludur."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $baglanti->begin_transaction();

        $sql = "INSERT INTO products
    (business_id, name, category, price, description,
     image, ingredients, calories, alcohol_contains, pork_contains, active)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $baglanti->prepare($sql);

        $stmt->bind_param(
            "issdsssiiii",
            $businessId,
            $ad,
            $kategori,
            $fiyat,
            $aciklama,
            $resim,
            $ingredients,
$calories,
$alcoholContains,
$porkContains,
$aktif
        );

        $stmt->execute();
        $productId = $stmt->insert_id;
        $stmt->close();

        saveProductAllergens(
            $baglanti,
            $productId,
            $businessId,
            $allergenIds
        );

        $baglanti->commit();

        echo json_encode([
            "success" => true,
            "message" => "Ürün eklendi.",
            "id" => $productId
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $error) {

        $baglanti->rollback();
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => $error->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    $baglanti->close();
    exit;
}


// Mevcut ürünü güncelle
if ($method === "PUT") {

    $businessId = getBusinessId();
    $veri = json_decode(file_get_contents("php://input"), true);

    if (!is_array($veri)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz veri."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $id = (int)($veri["id"] ?? 0);
    $ad = trim($veri["name"] ?? "");
    $kategori = trim($veri["category"] ?? "");
    $fiyat = (float)($veri["price"] ?? 0);
    $aciklama = trim($veri["description"] ?? "");
    $resim = $veri["image"] ?? "";
    $ingredients = trim($veri["ingredients"] ?? "");

    $calories = ($veri["calories"] ?? "") === ""
        ? null
        : max(0, (int)$veri["calories"]);

    $aktif = !empty($veri["active"]) ? 1 : 0;
    $alcoholContains = isset($veri["alcohol_contains"])
    ? (int)$veri["alcohol_contains"]
    : null;

$porkContains = isset($veri["pork_contains"])
    ? (int)$veri["pork_contains"]
    : null;
    $allergenIds = $veri["allergenIds"] ?? [];

    if (!is_array($allergenIds)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz alerjen listesi."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $allergenIds = array_unique(array_map("intval", $allergenIds));

    if ($id <= 0 || $ad === "" || $kategori === "") {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz ürün bilgileri."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $baglanti->begin_transaction();

        // Ürünün bu işletmeye ait olduğunu kontrol et
        $check = $baglanti->prepare(
            "SELECT id FROM products WHERE id = ? AND business_id = ?"
        );
        $check->bind_param("ii", $id, $businessId);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
            throw new Exception("Ürün bulunamadı.");
        }

        $check->close();

        // Ürün bilgilerini güncelle
        $sql = "UPDATE products
    SET name=?, category=?, price=?, description=?,
        image=?, ingredients=?, calories=?,
        alcohol_contains=?, pork_contains=?, active=?
    WHERE id=? AND business_id=?";
        $stmt = $baglanti->prepare($sql);

        $stmt->bind_param(
            "ssdsssiiiiii",
            $ad,
$kategori,
$fiyat,
$aciklama,
$resim,
$ingredients,
$calories,
$alcoholContains,
$porkContains,
$aktif,
$id,
$businessId
        );

        $stmt->execute();
        $stmt->close();

        // Eski alerjen ilişkilerini temizle
        $delete = $baglanti->prepare(
            "DELETE FROM product_allergens WHERE product_id = ?"
        );
        $delete->bind_param("i", $id);
        $delete->execute();
        $delete->close();

        // Yeni alerjenleri kaydet
        saveProductAllergens(
            $baglanti,
            $id,
            $businessId,
            $allergenIds
        );

        $baglanti->commit();

        echo json_encode([
            "success" => true,
            "message" => "Ürün güncellendi."
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $error) {

        $baglanti->rollback();
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => $error->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    $baglanti->close();
    exit;
}

// Ürün sil
if ($method === "DELETE") {
$businessId = getBusinessId();
    $id = (int)($_GET["id"] ?? 0);

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz ürün numarası."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $baglanti->prepare(
    "DELETE FROM products WHERE id = ? AND business_id = ?"
);
    $stmt->bind_param("ii", $id, $businessId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Ürün silindi."
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Ürün silinemedi."
        ], JSON_UNESCAPED_UNICODE);
    }

    $stmt->close();
    $baglanti->close();
    exit;
}

