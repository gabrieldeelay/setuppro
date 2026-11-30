<?php
// Shared name matching and order filters. Each token must occur in the full name.
function admin_name_conditions($conn, $name, $alias = '')
{
    $prefix = $alias !== '' ? $alias . '.' : '';
    $parts = preg_split('/[\s\x{00a0}]+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $conditions = [];
    foreach (array_slice($parts ?: [], 0, 20) as $part) {
        $part = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $part);
        $value = $conn->real_escape_string($part);
        $conditions[] = "CONCAT_WS(' ', {$prefix}firstname, {$prefix}lastname) LIKE '%{$value}%' ESCAPE '!'";
    }
    return $conditions;
}

function admin_order_where($conn, array $source)
{
    $conditions = ['o.id > 0'];
    foreach (['product_id' => 'o.product_id', 'status_id' => 'o.status', 'order' => 'o.id'] as $key => $column) {
        if (isset($source[$key]) && ctype_digit((string) $source[$key]) && (int) $source[$key] > 0) {
            $conditions[] = $column . ' = ' . (int) $source[$key];
        }
    }
    foreach (['payment_method' => 'o.payment_method', 'order_number' => 'o.order_numbers', 'customer_phone' => 'cl.phone'] as $key => $column) {
        $value = trim((string) ($source[$key] ?? ''));
        if ($value === '') { continue; }
        $value = $conn->real_escape_string($value);
        $conditions[] = $key === 'order_number' ? "FIND_IN_SET('{$value}', {$column})" : ($key === 'customer_phone' ? "{$column} LIKE '%{$value}%'" : "{$column} = '{$value}'");
    }
    $timezone = new DateTimeZone('America/Sao_Paulo');
    $today = new DateTimeImmutable('today', $timezone);
    $dates = [];
    foreach (['start_date' => $today->modify('-6 days'), 'end_date' => $today] as $key => $fallback) {
        $value = (string) ($source[$key] ?? '');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
        $dates[$key] = $parsed && $parsed->format('Y-m-d') === $value ? $value : $fallback->format('Y-m-d');
    }
    if ($dates['start_date'] > $dates['end_date']) { $dates = ['start_date' => $dates['end_date'], 'end_date' => $dates['start_date']]; }
    $conditions[] = "o.date_created BETWEEN '{$dates['start_date']} 00:00:00' AND '{$dates['end_date']} 23:59:59'";
    $conditions = array_merge($conditions, admin_name_conditions($conn, $source['name'] ?? '', 'cl'));
    return implode(' AND ', $conditions);
}

function admin_receipt_html(array $order, array $customer, $siteName, $host, array $declaration = [])
{
    $e = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
    $money = 'R$ ' . number_format((float) $order['total_amount'], 2, ',', '.');
    $status = [1 => 'Pendente', 2 => 'Pago', 3 => 'Cancelado'][(int) $order['status']] ?? 'Não informado';
    $issued = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y H:i:s');
    $date = static function ($value) { $stamp = strtotime((string) $value); return $stamp ? date('d/m/Y H:i', $stamp) : 'Não informado'; };
    $rows = '';
    foreach (['Nome completo' => trim(($customer['firstname'] ?? '') . ' ' . ($customer['lastname'] ?? '')), 'CPF / CNPJ' => $customer['cpf'] ?? '', 'Telefone' => $customer['phone'] ?? '', 'E-mail' => $customer['email'] ?? '', 'Endereço' => $customer['address'] ?? ''] as $label => $value) {
        if (trim((string) $value) !== '') { $rows .= '<tr><td class="label">' . $e($label) . '</td><td>' . $e($value) . '</td></tr>'; }
    }
    $declarationHtml = '<p>Após a confirmação do pagamento, o produto é entregue ao cliente e usufruído automaticamente, onde a entrega e a utilização podem ser consultadas.</p>';
    if ($declaration && (int) $order['status'] === 2) {
        $declarationHtml = '<p>Produto digital entregue e utilizado pelo cliente. Os registros de entrega e utilização podem ser consultados no site.</p>';
        $purpose = trim((string) ($declaration['purpose'] ?? ''));
        if ($purpose !== '') {
            $declarationHtml .= '<p>' . $e($purpose) . '</p>';
        }
        $declarationHtml .= '<p class="muted">Declaração do operador: ' . $e($declaration['operator'] ?? '') . ' · Registrada em ' . $e($date($declaration['at'] ?? '')) . '. Este registro não equivale à assinatura ou confirmação do cliente.</p>';
    }
    $reference = strtoupper(substr(hash('sha256', $host . ':' . $order['id'] . ':' . ($order['date_created'] ?? '')), 0, 20));
    return '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><style>@page{margin:42px}body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#243247;line-height:1.55}.brand{color:#6750a4;font-size:12px;font-weight:bold;letter-spacing:2px}h1{font-size:25px;line-height:1.2;margin:12px 0 5px;color:#142238}h2{font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#6750a4;margin:26px 0 8px;border-bottom:1px solid #e1e6ee;padding-bottom:7px}.muted{color:#66758b;font-size:9px}.hero{background:#f1f3f9;padding:18px;margin:20px 0;border-left:4px solid #6750a4}.amount{font-size:29px;font-weight:bold;color:#142238}table{border-collapse:collapse;width:100%}td{padding:7px 0;border-bottom:1px solid #eef1f5;vertical-align:top;word-wrap:break-word}.label{width:32%;color:#66758b}.foot{margin-top:30px;padding-top:12px;border-top:2px solid #6750a4;font-size:9px;color:#66758b}</style><body><div class="brand">' . $e($siteName) . '</div><h1>Comprovante do pedido</h1><div class="muted">Pedido #' . (int) $order['id'] . ' · ' . $e($host) . '</div><div class="hero"><div>VALOR TOTAL DO PEDIDO</div><div class="amount">' . $money . '</div><div>Status: ' . $e($status) . '</div></div><h2>Informações do cliente</h2><table>' . $rows . '</table><h2>Detalhes da operação</h2><table><tr><td class="label">Identificação</td><td>#' . (int) $order['id'] . '</td></tr><tr><td class="label">Campanha / operação</td><td>Títulos de Participação</td></tr><tr><td class="label">Data do pedido</td><td>' . $e($date($order['date_created'] ?? '')) . '</td></tr><tr><td class="label">Quantidade</td><td>' . (int) $order['quantity'] . '</td></tr><tr><td class="label">Forma de pagamento</td><td>' . $e($order['payment_method'] ?? '') . '</td></tr><tr><td class="label">Referência da transação</td><td>' . $e($order['id_mp'] ?? 'Não informada') . '</td></tr></table><h2>Finalidade e destinação</h2>' . $declarationHtml . '<div class="foot">Documento emitido pelo sistema em ' . $e($issued) . ' (Brasília). Referência: ' . $reference . '<br>Registro administrativo dos dados disponíveis na emissão. Não é nota fiscal nem documento emitido por órgão público. Pedidos pendentes ou cancelados não constituem quitação.</div></body></html>';
}

// ZIP stored entries: no server extension or public temporary download required.
function admin_zip_add($stream, $name, $bytes, &$directory, &$offset)
{
    $size = strlen($bytes); $crc = crc32($bytes); $length = strlen($name);
    $header = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 33, $crc, $size, $size, $length, 0) . $name;
    fwrite($stream, $header); fwrite($stream, $bytes);
    $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 33, $crc, $size, $size, $length, 0, 0, 0, 0, 0, $offset) . $name;
    $offset += strlen($header) + $size;
}
