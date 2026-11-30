<?php
ob_start();
require_once dirname(__DIR__, 2) . '/settings.php';
require_once dirname(__DIR__, 2) . '/includes/admin_order_tools.php';
function order_tools_fail($message, $status = 400)
{
    while (ob_get_level()) { ob_end_clean(); }
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE); exit;
}
function order_tools_json(array $value)
{
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8'); echo json_encode($value, JSON_UNESCAPED_UNICODE); exit;
}
if (empty($_SESSION['userdata']['id']) || (int) ($_SESSION['userdata']['type'] ?? 0) !== 1) { order_tools_fail('Acesso restrito ao administrador.', 403); }
$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');
if (empty($_SESSION['orders_tools_csrf'])) { $_SESSION['orders_tools_csrf'] = bin2hex(random_bytes(32)); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['orders_tools_csrf'], (string) ($_POST['csrf'] ?? ''))) { order_tools_fail('Sessão inválida. Atualize a página.', 403); }
if ($action === 'select') {
    $where = admin_order_where($conn, $_GET);
    $result = $conn->query("SELECT o.id FROM order_list o INNER JOIN customer_list cl ON cl.id=o.customer_id INNER JOIN product_list p ON p.id=o.product_id WHERE {$where} ORDER BY o.id LIMIT 5001");
    $ids = []; while ($row = $result->fetch_assoc()) { $ids[] = (int) $row['id']; }
    if (count($ids) > 5000) { order_tools_fail('Há mais de 5.000 pedidos. Restrinja os filtros antes de selecionar todos.'); }
    order_tools_json(['ok' => true, 'ids' => $ids]);
}
$rawIds = $_POST['ids'] ?? [$_GET['id'] ?? 0];
if (!is_array($rawIds) || count($rawIds) > 5000) { order_tools_fail('Seleção inválida.'); }
$ids = [];
foreach ($rawIds as $value) { if (!ctype_digit((string) $value) || (int) $value <= 0) { order_tools_fail('Pedido inválido.'); } $ids[] = (int) $value; }
$ids = array_values(array_unique($ids)); sort($ids, SORT_NUMERIC);
if (!$ids) { order_tools_fail('Selecione pelo menos um pedido.'); }
$idSql = implode(',', $ids);
$operator = trim((string) ($_SESSION['userdata']['firstname'] ?? '') . ' ' . (string) ($_SESSION['userdata']['lastname'] ?? ''));
$operator .= ' (usuário #' . (int) $_SESSION['userdata']['id'] . ')';
if ($action === 'delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { order_tools_fail('Use POST.', 405); }
    $conn->begin_transaction();
    try {
        $orders = $conn->query("SELECT id,status,product_id,quantity FROM order_list WHERE id IN ({$idSql}) ORDER BY product_id,id FOR UPDATE");
        if ($orders->num_rows !== count($ids)) { throw new RuntimeException('Um dos pedidos foi alterado ou excluído. Atualize a seleção.'); }
        $adjustments = [];
        while ($row = $orders->fetch_assoc()) {
            $pid = (int) $row['product_id']; $status = (int) $row['status'];
            if (!isset($adjustments[$pid])) { $adjustments[$pid] = [1 => 0, 2 => 0]; }
            if ($status === 1 || $status === 2) { $adjustments[$pid][$status] += max(0, (int) $row['quantity']); }
        }
        ksort($adjustments);
        foreach ($adjustments as $pid => $amounts) {
            $statement = $conn->prepare('UPDATE product_list SET pending_numbers=GREATEST(0,CAST(pending_numbers AS SIGNED)-?), paid_numbers=GREATEST(0,CAST(paid_numbers AS SIGNED)-?) WHERE id=?');
            $statement->bind_param('iii', $amounts[1], $amounts[2], $pid); if (!$statement->execute()) { throw new RuntimeException('Falha ao atualizar a campanha.'); } $statement->close();
        }
        if (!$conn->query("DELETE FROM order_items WHERE order_id IN ({$idSql})") || !$conn->query("DELETE FROM order_list WHERE id IN ({$idSql})")) { throw new RuntimeException('Falha ao excluir pedidos.'); }
        foreach (array_keys($adjustments) as $pid) {
            if (!$conn->query("UPDATE product_list SET status=1,status_display='1' WHERE id={$pid} AND status>1 AND (CAST(pending_numbers AS UNSIGNED)+CAST(paid_numbers AS UNSIGNED))<CAST(qty_numbers AS UNSIGNED)")) { throw new RuntimeException('Falha ao atualizar a campanha.'); }
        }
        $log = $conn->prepare("INSERT INTO logs (origin,description) VALUES ('ORDER',?)");
        foreach ($ids as $id) { $description = 'Pedido #' . $id . ' excluído em lote por ' . $operator; $log->bind_param('s', $description); if (!$log->execute()) { throw new RuntimeException('Falha ao registrar a exclusão.'); } }
        $log->close(); $conn->commit(); order_tools_json(['ok' => true, 'count' => count($ids)]);
    } catch (Throwable $error) { $conn->rollback(); error_log('[orders] bulk deletion failed'); order_tools_fail('Não foi possível excluir o lote. Nenhum pedido foi excluído.', 409); }
}
if (!in_array($action, ['pdf', 'zip', 'declare', 'preview'], true)) { order_tools_fail('Ação inválida.'); }
if (in_array($action, ['pdf', 'preview', 'declare'], true) && count($ids) !== 1) { order_tools_fail('Selecione um pedido.'); }
if ($action === 'zip' && count($ids) > 100) { order_tools_fail('Baixe até 100 comprovantes por ZIP. Reduza a seleção e tente novamente.'); }
$orders = [];
$result = $conn->query("SELECT * FROM order_list WHERE id IN ({$idSql}) ORDER BY id");
while ($row = $result->fetch_assoc()) { $orders[] = $row; }
if (count($orders) !== count($ids)) { order_tools_fail('Pedido não encontrado. Atualize a lista.', 404); }
if ($action === 'declare') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { order_tools_fail('Use POST.', 405); }
    if ((int) $orders[0]['status'] !== 2) { order_tools_fail('A declaração só pode ser registrada em pedidos pagos.'); }
    $purpose = trim((string) ($_POST['purpose'] ?? ''));
    if (strlen($purpose) < 10 || strlen($purpose) > 2000 || ($_POST['confirmed'] ?? '') !== '1') { order_tools_fail('Descreva a finalidade (10 a 2.000 caracteres) e confirme a declaração.'); }
    $declaration = ['order_id' => $ids[0], 'purpose' => $purpose, 'operator' => $operator, 'at' => date('Y-m-d H:i:s')];
    $description = 'receipt:' . $ids[0] . ':' . json_encode($declaration, JSON_UNESCAPED_UNICODE);
    $stmt = $conn->prepare("INSERT INTO logs (origin,description) VALUES ('ORDER',?)"); $stmt->bind_param('s', $description);
    if (!$stmt->execute()) { order_tools_fail('Não foi possível registrar a declaração.', 500); } $stmt->close();
    order_tools_json(['ok' => true]);
}
function order_tools_declaration($conn, $id)
{
    $prefix = 'receipt:' . (int) $id . ':';
    $like = $prefix . '%';
    $stmt = $conn->prepare("SELECT description FROM logs WHERE origin='ORDER' AND description LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('s', $like); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    return $row ? (json_decode(substr($row['description'], strlen($prefix)), true) ?: []) : [];
}
$siteName = (string) $_settings->info('name');
$host = (string) parse_url(BASE_URL, PHP_URL_HOST);
function order_tools_html($conn, array $order, $siteName, $host)
{
    $id = (int) $order['customer_id']; $customer = $conn->query("SELECT * FROM customer_list WHERE id={$id} LIMIT 1")->fetch_assoc() ?: [];
    return admin_receipt_html($order, $customer, $siteName, $host, order_tools_declaration($conn, (int) $order['id']));
}
if ($action === 'preview') {
    $html = order_tools_html($conn, $orders[0], $siteName, $host);
    while (ob_get_level()) { ob_end_clean(); } header('Content-Type: text/html; charset=utf-8');
    echo str_replace('</body>', '<p><a href="tools.php?action=pdf&amp;id=' . $ids[0] . '">Baixar PDF</a> · <a href="../?page=orders">Voltar aos pedidos</a></p></body>', $html); exit;
}
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
function order_tools_pdf($html)
{
    $options = new Dompdf\Options(); $options->set('isRemoteEnabled', false); $options->set('isPhpEnabled', false); $options->set('defaultFont', 'DejaVu Sans');
    $pdf = new Dompdf\Dompdf($options); $pdf->setPaper('A4'); $pdf->loadHtml($html, 'UTF-8'); $pdf->render(); return $pdf->output();
}
try {
    if ($action === 'pdf') {
        $bytes = order_tools_pdf(order_tools_html($conn, $orders[0], $siteName, $host));
        while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="comprovante-pedido-' . $ids[0] . '.pdf"'); header('Content-Length: ' . strlen($bytes)); echo $bytes; exit;
    }
    set_time_limit(180); $stream = tmpfile(); if (!$stream) { throw new RuntimeException('Temporary storage unavailable'); }
    $directory = ''; $offset = 0;
    foreach ($orders as $order) { $bytes = order_tools_pdf(order_tools_html($conn, $order, $siteName, $host)); admin_zip_add($stream, 'comprovante-pedido-' . (int) $order['id'] . '.pdf', $bytes, $directory, $offset); unset($bytes); }
    fwrite($stream, $directory); fwrite($stream, pack('VvvvvVVv', 0x06054b50, 0, 0, count($orders), count($orders), strlen($directory), $offset, 0));
    $length = ftell($stream); rewind($stream);
    while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="comprovantes-' . date('Ymd-His') . '.zip"'); header('Content-Length: ' . $length); fpassthru($stream); fclose($stream); exit;
} catch (Throwable $error) { error_log('[orders] receipt export failed: ' . get_class($error)); order_tools_fail('Não foi possível gerar os comprovantes. Reduza o lote ou tente novamente.', 500); }
