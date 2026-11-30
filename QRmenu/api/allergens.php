
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/config.php";

$baglanti = $db;
$method = $_SERVER["REQUEST_METHOD"];

// Alerjenleri listele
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
        "SELECT id, name FROM allergens
         WHERE business_id = ?
         ORDER BY name ASC"
    );

    $stmt->bind_param("i", $businessId);
    $stmt->execute();

    $sonuc = $stmt->get_result();
    $allergens = [];

    while ($satir = $sonuc->fetch_assoc()) {
        $satir["id"] = (int)$satir["id"];
        $allergens[] = $satir;
    }

    echo json_encode([
        "success" => true,
        "allergens" => $allergens
    ], JSON_UNESCAPED_UNICODE);

    $stmt->close();
    $baglanti->close();
    exit;
}

// Yeni alerjen ekle
if ($method === "POST") {

    $businessId = getBusinessId();

    $veri = json_decode(file_get_contents("php://input"), true);
    $name = trim($veri["name"] ?? "");

    if ($name === "" || mb_strlen($name) > 100) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Alerjen adı boş olamaz ve 100 karakteri aşamaz."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $baglanti->prepare(
        "INSERT INTO allergens (business_id, name) VALUES (?, ?)"
    );

    $stmt->bind_param("is", $businessId, $name);

    try {
        $stmt->execute();

        echo json_encode([
            "success" => true,
            "message" => "Alerjen eklendi.",
            "id" => $stmt->insert_id
        ], JSON_UNESCAPED_UNICODE);

    } catch (mysqli_sql_exception $e) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Bu alerjen zaten mevcut veya eklenemedi."
        ], JSON_UNESCAPED_UNICODE);
    }

    $stmt->close();
    $baglanti->close();
    exit;
}

// Alerjen adını düzenle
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
    $name = trim($veri["name"] ?? "");

    if ($id <= 0 || $name === "" || mb_strlen($name) > 100) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz alerjen bilgileri."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $baglanti->prepare(
        "UPDATE allergens
         SET name = ?
         WHERE id = ? AND business_id = ?"
    );

    $stmt->bind_param("sii", $name, $id, $businessId);

    try {
        $stmt->execute();

        if ($stmt->affected_rows >= 0) {
            echo json_encode([
                "success" => true,
                "message" => "Alerjen güncellendi."
            ], JSON_UNESCAPED_UNICODE);
        }

    } catch (mysqli_sql_exception $e) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Bu isim zaten kullanılıyor veya güncellenemedi."
        ], JSON_UNESCAPED_UNICODE);
    }

    $stmt->close();
    $baglanti->close();
    exit;
}

// Alerjen sil
if ($method === "DELETE") {

    $businessId = getBusinessId();
    $id = (int)($_GET["id"] ?? 0);

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz alerjen numarası."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $baglanti->begin_transaction();

    try {

        $stmt = $baglanti->prepare(
            "DELETE FROM product_allergens
             WHERE allergen_id = ?
             AND EXISTS (
                 SELECT id FROM allergens
                 WHERE id = ? AND business_id = ?
             )"
        );

        $stmt->bind_param("iii", $id, $id, $businessId);
        $stmt->execute();
        $stmt->close();

        $stmt = $baglanti->prepare(
            "DELETE FROM allergens
             WHERE id = ? AND business_id = ?"
        );

        $stmt->bind_param("ii", $id, $businessId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $baglanti->commit();

            echo json_encode([
                "success" => true,
                "message" => "Alerjen silindi."
            ], JSON_UNESCAPED_UNICODE);
        } else {
            $baglanti->rollback();

            http_response_code(404);
            echo json_encode([
                "success" => false,
                "message" => "Alerjen bulunamadı."
            ], JSON_UNESCAPED_UNICODE);
        }

        $stmt->close();

    } catch (mysqli_sql_exception $e) {

        $baglanti->rollback();

        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Alerjen silinemedi."
        ], JSON_UNESCAPED_UNICODE);
    }

    $baglanti->close();
    exit;
}

// Desteklenmeyen işlem
http_response_code(405);

echo json_encode([
    "success" => false,
    "message" => "Desteklenmeyen işlem."
], JSON_UNESCAPED_UNICODE);

$baglanti->close();

?>
