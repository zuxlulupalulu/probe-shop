<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

$products = [
    ['id'=>1,'name'=>'Studio Wireless','category'=>'Audio','price'=>459000,'old_price'=>599000,'image'=>'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=700&q=80','description'=>'Headphone wireless dengan suara jernih dan desain minimal.','tag'=>'BEST SELLER'],
    ['id'=>2,'name'=>'Pulse Smartwatch','category'=>'Gadget','price'=>729000,'old_price'=>899000,'image'=>'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80','description'=>'Pantau aktivitas harian dengan tampilan yang elegan.','tag'=>'POPULAR'],
    ['id'=>3,'name'=>'Orbit Speaker','category'=>'Audio','price'=>389000,'old_price'=>null,'image'=>'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?auto=format&fit=crop&w=700&q=80','description'=>'Speaker compact untuk menemani waktu santaimu.','tag'=>null],
    ['id'=>4,'name'=>'Core Mechanical','category'=>'Aksesori','price'=>649000,'old_price'=>749000,'image'=>'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=700&q=80','description'=>'Keyboard mekanikal untuk setup kerja dan gaming.','tag'=>'LIMITED'],
    ['id'=>5,'name'=>'Nova Earbuds','category'=>'Audio','price'=>299000,'old_price'=>null,'image'=>'https://images.unsplash.com/photo-1606220945770-b5b6c2c55bf1?auto=format&fit=crop&w=700&q=80','description'=>'Earbuds ringan dengan charging case ringkas.','tag'=>null],
    ['id'=>6,'name'=>'Flex Powerbank','category'=>'Aksesori','price'=>219000,'old_price'=>269000,'image'=>'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=700&q=80','description'=>'Daya tambahan praktis untuk mobilitas tinggi.','tag'=>null],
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
