<?php
// ВРЕМЕННЫЙ скрипт: XML-фид model + фото включённых товаров. Удалить после использования.
const FEED_KEY = 'change-me-1234';

require_once __DIR__ . '/config.php';

if (PHP_SAPI !== 'cli' && (!isset($_GET['key']) || !hash_equals(FEED_KEY, (string)$_GET['key']))) {
    http_response_code(403);
    exit('Forbidden');
}

$db = new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT);
if ($db->connect_error) {
    http_response_code(500);
    exit('DB error');
}
$db->set_charset('utf8mb4');

function img_url($path) {
    $path = preg_replace('#^(\./|/)+#', '', trim($path));
    $parts = array_map('rawurlencode', explode('/', $path));
    return rtrim(HTTP_SERVER, '/') . '/image/' . implode('/', $parts);
}

$products = [];
$res = $db->query("SELECT product_id, model, image FROM " . DB_PREFIX . "product WHERE status = 1 ORDER BY product_id");
while ($r = $res->fetch_assoc()) {
    $products[$r['product_id']] = ['model' => $r['model'], 'images' => $r['image'] !== '' ? [$r['image']] : []];
}

$res = $db->query("SELECT pi.product_id, pi.image FROM " . DB_PREFIX . "product_image pi
    JOIN " . DB_PREFIX . "product p ON p.product_id = pi.product_id
    WHERE p.status = 1 AND pi.image <> '' ORDER BY pi.product_id, pi.sort_order, pi.product_image_id");
while ($r = $res->fetch_assoc()) {
    $products[$r['product_id']]['images'][] = $r['image'];
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/xml; charset=utf-8');
}

$x = new XMLWriter();
$x->openURI('php://output');
$x->setIndent(true);
$x->startDocument('1.0', 'UTF-8');
$x->startElement('products');
foreach ($products as $p) {
    $x->startElement('product');
    $x->writeElement('model', $p['model']);
    $x->startElement('images');
    foreach (array_unique($p['images']) as $img) {
        $x->writeElement('image', img_url($img));
    }
    $x->endElement();
    $x->endElement();
}
$x->endElement();
$x->endDocument();
$x->flush();
