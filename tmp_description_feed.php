<?php
// ВРЕМЕННЫЙ скрипт: XML-фид model + description (укр.) включённых товаров. Удалить после использования.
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

$res = $db->query("SELECT language_id FROM " . DB_PREFIX . "language WHERE code IN ('uk-ua','ua-uk','uk','ua') ORDER BY status DESC, language_id LIMIT 1");
$row = $res->fetch_assoc();
if (!$row) {
    http_response_code(500);
    exit('Ukrainian language not found');
}
$lang_id = (int)$row['language_id'];

$products = [];
$res = $db->query("SELECT product_id, model FROM " . DB_PREFIX . "product WHERE status = 1 ORDER BY product_id");
while ($r = $res->fetch_assoc()) {
    $products[$r['product_id']] = ['model' => $r['model'], 'description' => ''];
}

$res = $db->query("SELECT pd.product_id, pd.language_id, pd.description FROM " . DB_PREFIX . "product_description pd
    JOIN " . DB_PREFIX . "product p ON p.product_id = pd.product_id
    WHERE p.status = 1 AND pd.language_id = $lang_id AND pd.description <> '' ORDER BY pd.product_id");
while ($r = $res->fetch_assoc()) {
    $products[$r['product_id']]['description'] = $r['description'];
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
    $x->startElement('description');
    // В БД OpenCart описание хранится в виде HTML-сущностей — декодируем в обычный HTML, теги не трогаем
    $x->writeCdata(str_replace(']]>', ']]]]><![CDATA[>', html_entity_decode($p['description'], ENT_QUOTES, 'UTF-8')));
    $x->endElement();
    $x->endElement();
}
$x->endElement();
$x->endDocument();
$x->flush();
