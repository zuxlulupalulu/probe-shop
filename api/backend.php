<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

$products = [
    ['id'=>1,'name'=>'Black Shark 3 Pro','category'=>'Gadget','price'=>2499000,'old_price'=>null,'image'=>'assets/images/black-shark.jpg','description'=>'Gaming smartphone dengan desain futuristik dan performa tangguh.','tag'=>'GAMING PHONE'],
    ['id'=>2,'name'=>'iPhone 17 Pro','category'=>'Gadget','price'=>21999000,'old_price'=>null,'image'=>'assets/images/iphone-17-pro.jpg','description'=>'Smartphone premium dengan desain elegan dan warna Cosmic Orange.','tag'=>'PREMIUM'],
    ['id'=>3,'name'=>'RedMagic 11 Pro','category'=>'Gadget','price'=>14999000,'old_price'=>null,'image'=>'assets/images/redmagic.jpg','description'=>'Gaming smartphone dengan tampilan futuristik dan aksen gaming.','tag'=>'BEST GAMING'],
    ['id'=>4,'name'=>'Apple Watch Series 11','category'=>'Gadget','price'=>6499000,'old_price'=>null,'image'=>'assets/images/apple-watch.jpg','description'=>'Smartwatch minimalis untuk aktivitas dan gaya hidup modern.','tag'=>'SMART WATCH'],
    ['id'=>5,'name'=>'YUNZII AL66 Keyboard','category'=>'Aksesori','price'=>1299000,'old_price'=>null,'image'=>'assets/images/yunzii-al66.jpg','description'=>'Wireless mechanical keyboard dengan desain compact dan RGB.','tag'=>'MECHANICAL'],
    ['id'=>6,'name'=>'Black Paisley Bandana','category'=>'Aksesori','price'=>39000,'old_price'=>null,'image'=>'assets/images/bandana.jpg','description'=>'Bandana hitam dengan motif paisley klasik untuk streetwear.','tag'=>'STREETWEAR'],
    ['id'=>7,'name'=>'Gothic Wallet Chain','category'=>'Aksesori','price'=>89000,'old_price'=>null,'image'=>'assets/images/wallet-chain.jpg','description'=>'Rantai celana dengan aksen bandana untuk tampilan alternatif.','tag'=>'GOTHIC STYLE'],
    ['id'=>8,'name'=>'8-Ball Keychain','category'=>'Aksesori','price'=>49000,'old_price'=>null,'image'=>'assets/images/keychain.jpg','description'=>'Gantungan kunci dengan kombinasi dadu dan bola billiard.','tag'=>'ACCESSORY'],
    ['id'=>9,'name'=>'Gothic Black Sunglasses','category'=>'Aksesori','price'=>129000,'old_price'=>null,'image'=>'assets/images/gothic-glasses.jpg','description'=>'Kacamata hitam dengan desain gothic yang unik dan bold.','tag'=>'LIMITED STYLE'],
];

function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cart_details(array $cart, array $products): array {
    $items = [];
    $subtotal = 0;
    foreach ($cart as $id => $qty) {
        foreach ($products as $product) {
            if ($product['id'] === (int)$id) {
                $item = $product;
                $item['quantity'] = (int)$qty;
                $item['line_total'] = $product['price'] * (int)$qty;
                $subtotal += $item['line_total'];
                $items[] = $item;
                break;
            }
        }
    }
    return ['items'=>$items, 'subtotal'=>$subtotal, 'count'=>array_sum($cart)];
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'init') {
    respond([
        'csrf' => $_SESSION['csrf'],
        'products' => $products,
        'cart' => cart_details($_SESSION['cart'], $products)
    ]);
}
if ($method === 'GET' && $action === 'cart') {
    respond(cart_details($_SESSION['cart'], $products));
}
if ($method !== 'POST') {
    respond(['error'=>'Metode tidak didukung.'], 405);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    respond(['error'=>'Data permintaan tidak valid.'], 400);
}
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf'], $csrf)) {
    respond(['error'=>'Sesi tidak valid. Muat ulang halaman.'], 403);
}

if ($action === 'add') {
    $id = filter_var($payload['id'] ?? null, FILTER_VALIDATE_INT);
    $found = false;
    foreach ($products as $product) {
        if ($product['id'] === $id) { $found = true; break; }
    }
    if (!$found) respond(['error'=>'Produk tidak ditemukan.'], 404);
    $_SESSION['cart'][$id] = min(99, (int)($_SESSION['cart'][$id] ?? 0) + 1);
    respond(cart_details($_SESSION['cart'], $products));
}
if ($action === 'update') {
    $id = filter_var($payload['id'] ?? null, FILTER_VALIDATE_INT);
    $qty = filter_var($payload['quantity'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $qty === false || $qty < 0 || $qty > 99) {
        respond(['error'=>'Jumlah produk tidak valid.'], 422);
    }
    if ($qty === 0) {
        unset($_SESSION['cart'][$id]);
    } else {
        $valid = false;
        foreach ($products as $product) if ($product['id'] === $id) $valid = true;
        if (!$valid) respond(['error'=>'Produk tidak ditemukan.'], 404);
        $_SESSION['cart'][$id] = $qty;
    }
    respond(cart_details($_SESSION['cart'], $products));
}
if ($action === 'checkout') {
    $cart = cart_details($_SESSION['cart'], $products);
    if (!$cart['items']) respond(['error'=>'Keranjang masih kosong.'], 422);

    $name = trim((string)($payload['name'] ?? ''));
    $email = filter_var(trim((string)($payload['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $phone = trim((string)($payload['phone'] ?? ''));
    $address = trim((string)($payload['address'] ?? ''));
    $payment = (string)($payload['payment'] ?? '');

    if ($name === '' || strlen($name) > 300 || !$email || $phone === '' ||
        strlen($phone) > 60 || $address === '' || strlen($address) > 1500 ||
        !in_array($payment, ['COD','Transfer bank'], true)) {
        respond(['error'=>'Periksa kembali data checkout.'], 422);
    }

    $orderId = 'PB' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    $_SESSION['cart'] = [];
    respond([
        'success'=>true,
        'order_id'=>$orderId,
        'total'=>$cart['subtotal'],
        'message'=>'Pesanan berhasil dibuat.'
    ]);
}
respond(['error'=>'Aksi tidak ditemukan.'], 404);
