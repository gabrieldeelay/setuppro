<?php
require_once dirname(__DIR__, 2) . '/includes/admin_order_tools.php';

function strcasecmp_utf8($str1, $str2)
{
    return strcasecmp(mb_strtolower($str1, 'UTF-8'), mb_strtolower($str2, 'UTF-8'));
}

$status = isset($_GET['status']) ? $_GET['status'] : '';
$stat_arr = ['Pending Orders', 'Packed Orders', 'Our for Delivery', 'Completed Order'];
$product_id = isset($_GET['product_id']) && ctype_digit((string) $_GET['product_id']) ? (int) $_GET['product_id'] : 0;
$status_id = isset($_GET['status_id']) && in_array((int) $_GET['status_id'], [1, 2, 3], true) ? (int) $_GET['status_id'] : 0;
$order = trim(isset($_GET['order']) ? $_GET['order'] : '');
$order_number = trim(isset($_GET['order_number']) ? $_GET['order_number'] : '');
$customer_phone = trim(isset($_GET['customer_phone']) ? $_GET['customer_phone'] : '');
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-6 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$tod = '';
$name = trim(isset($_GET['name']) ? $_GET['name'] : '');
$payment_methods = [
    'MercadoPago' => 'Mercado Pago',
    'Paggue' => 'Paggue',
    'Gerencianet' => 'Efí / Gerencianet',
    'OpenPix' => 'OpenPix / Woovi',
    'Pay2m' => 'Pay2M',
    'VenoPag' => 'VenoPag',
    'BSPay' => 'BSPay',
    'Manual' => 'Manual',
];
$payment_method = isset($_GET['payment_method'], $payment_methods[$_GET['payment_method']]) ? $_GET['payment_method'] : '';
$sort_options = [
    'newest' => 'Mais recentes',
    'value_desc' => 'Maior valor primeiro',
    'value_asc' => 'Menor valor primeiro',
];
$sort_order = isset($_GET['sort_order'], $sort_options[$_GET['sort_order']]) ? $_GET['sort_order'] : 'newest';

foreach (['start_date', 'end_date'] as $dateKey) {
    $dateValue = ${$dateKey};
    $dateObject = DateTime::createFromFormat('Y-m-d', (string) $dateValue);
    if (!$dateObject || $dateObject->format('Y-m-d') !== $dateValue) {
        ${$dateKey} = $dateKey === 'start_date' ? date('Y-m-d', strtotime('-6 days')) : date('Y-m-d');
    }
}

if ($start_date > $end_date) {
    [$start_date, $end_date] = [$end_date, $start_date];
}

if ($product_id) {
    $qry = $conn->query('SELECT type_of_draw FROM `product_list` WHERE id = ' . $product_id);

    if (0 < $qry->num_rows) {
        $row = $qry->fetch_assoc();
        $tod = $row['type_of_draw'];
    }
}
?>


<style>
    ::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #555;
    }

    ::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    ::-webkit-scrollbar {
        width: 10px;
    }


    .theme-dark #closeModal {
        fill: #fff;
    }

    #closeModal {
        fill: #000
    }

    .theme-dark #numbersModal {
        background: none 0% 0% / auto repeat scroll padding-box border-box rgb(17, 19, 21);

    }

    .theme-dark #numbersModal #modal-title {
        color: #fff;
    }

    #numbersModal {
        background: #fff;
        color: #000;
    }

    @media (max-width: 600px) {

        #numbersModal {
            width: 100% !important;

        }
    }

    .theme-dark .view_numbers {
        color: #ffffff;
        box-shadow: 0 0 0 2px #ffffff4a inset;

    }

    .view_numbers {
        color: #000000af;
        box-shadow: 0 0 0 2px #0000004a inset;

    }

    .wd-1 {
        width: 35px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-2 {
        width: 36px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-3 {
        width: 42px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-4 {
        width: 48px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-5 {
        width: 60px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-6 {
        width: 66px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-7 {
        width: 72px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-8 {
        width: 78px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-9 {
        width: 84px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .wd-10 {
        width: 90px !important;
        letter-spacing: 0.2px;
        text-align: center;
        white-space: nowrap;

    }

    .alert-success {
        color: #0f5132;
        background-color: #d1e7dd;
        border-color: #badbcc;
    }

    .modal-content {
        position: relative;
        display: flex;
        flex-direction: column;
        width: 100%;
        color: var(--bs-modal-color);
        pointer-events: auto;
        background-color: var(--bs-modal-bg);
        background-clip: padding-box;
        border: var(--bs-modal-border-width) solid var(--bs-modal-border-color);
        border-radius: var(--bs-modal-border-radius);
        outline: 0;
    }

    .modal.show .modal-dialog {
        transform: none;
    }

    .modal.fade .modal-dialog {
        transition: transform .3s ease-out;
        transform: translate(0, -50px);
    }

    @media (min-width: 576px) {
        .modal-dialog {
            max-width: var(--bs-modal-width);
            margin-right: auto;
            margin-left: auto;
        }
    }

    .modal-dialog {
        position: relative;
        width: auto;
        margin: var(--bs-modal-margin);
        pointer-events: none;
    }

    @media (min-width: 576px) {
        .modal {
            --bs-modal-margin: 1.75rem;
            --bs-modal-box-shadow: var(--bs-box-shadow);
        }
    }

    .modal {
        --bs-modal-zindex: 1055;
        --bs-modal-width: 500px;
        --bs-modal-padding: 1rem;
        --bs-modal-margin: 0.5rem;
        --bs-modal-color: ;
        --bs-modal-bg: var(--bs-body-bg);
        --bs-modal-border-color: var(--bs-border-color-translucent);
        --bs-modal-border-width: var(--bs-border-width);
        --bs-modal-border-radius: var(--bs-border-radius-lg);
        --bs-modal-box-shadow: var(--bs-box-shadow-sm);
        --bs-modal-inner-border-radius: calc(var(--bs-border-radius-lg) -(var(--bs-border-width)));
        --bs-modal-header-padding-x: 1rem;
        --bs-modal-header-padding-y: 1rem;
        --bs-modal-header-padding: 1rem 1rem;
        --bs-modal-header-border-color: var(--bs-border-color);
        --bs-modal-header-border-width: var(--bs-border-width);
        --bs-modal-title-line-height: 1.5;
        --bs-modal-footer-gap: 0.5rem;
        --bs-modal-footer-bg: ;
        --bs-modal-footer-border-color: var(--bs-border-color);
        --bs-modal-footer-border-width: var(--bs-border-width);
        position: fixed;
        top: 0;
        left: 0;
        z-index: var(--bs-modal-zindex);
        display: none;
        width: 100%;
        height: 100%;
        overflow-x: hidden;
        overflow-y: auto;
        outline: 0;
    }

    .fade {
        transition: opacity .15s linear;
    }

    .style-0 {
        padding: 8px 12px;
        white-space: nowrap;
        border-radius: 8px;
        font-size: 13px;
        display: flex;
        justify-content: center;
        align-items: center;
        font-weight: 700;
        text-align: center;
        transition: 0.2s;
        font-family: Inter, sans-serif;
        box-sizing: border-box;
        outline: rgba(252, 252, 252, 0.25) none 0px;
        margin: 0px;
        border: 0px none rgba(252, 252, 252, 0.277);
        cursor: pointer;
    }

    .style-1 {
        box-sizing: border-box;
        outline: rgb(252, 252, 252) none 0px;
        margin: 0px;
        padding: 0px;
        border: 0px none rgb(252, 252, 252);
        vertical-align: baseline;
    }

    .style-2 {
        fill: rgb(252, 252, 252);
        margin-left: 8px;
        transition: 0.2s;
        width: 16px;
        height: 15.9961px;
        vertical-align: middle;
        box-sizing: border-box;
    }

    .style-3 {
        box-sizing: border-box;
    }

    .schedule__product {
        max-width: 170px;
        margin-bottom: 4px;
        font-weight: 700;
    }

    .schedule__link {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2307692308;
        color: #9A9FA5;
    }


    .aprovar {
        --tw-bg-opacity: 1;
        background-color: rgb(0 114 124 / 0.5);
        color: #fff;
    }
    
    
    .pago {
        --tw-bg-opacity: 1;
        background-color: rgb(0 171 85 / 0.5);
        color: #fff;
    }

    .pendente {
        --tw-bg-opacity: 1;
        background-color: rgb(220 38 38 / 0.5);
        color: #fff;
    }

    .cancelado {
        --tw-bg-opacity: 1;
        background-color: rgb(251 191 36 / 0.5);
        color: #000;
    }

    .order_numbers {
        white-space: normal;
    }

    tr.text-gray-700.dark\:text-gray-400 {
        vertical-align: text-bottom;
    }

    .exportar-contatos {
        display: inline-block;
        margin-bottom: 10px;
    }

    .filtro-busca {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: .5rem;
    }

    .filtro-busca > * {
        margin-right: 0 !important;
    }

    @media all and (max-width:72em) {
        .filtro-busca {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media all and (max-width:40em) {
        .filtro-busca {
            grid-template-columns: 1fr;
        }
    }

    span#approve-payment {
        background: #2271b1;
        padding: 6px;
        display: inline-block;
        margin-top: 6px;
        border-radius: 4px;
        color: #fff;
        cursor: pointer;
    }

    td.px-4.py-3.text-sm {
        max-width: 240px;
        text-wrap: pretty;
    }

    @media only screen and (max-width:600px) {
        .fb-2 {
            margin-top: 10px;
            width: 100%;
        }
    }

    @media only screen and (max-width:600px) {
        .fb-2 {
            margin-top: 10px;
            width: 100%;
        }
    }

    .badge {
        padding: 5px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;

        white-space: nowrap;

    }

    .aprovar {
        margin-top: 4px
    }

    .orders-shell{display:block!important;width:100%;max-width:1280px;padding:30px 24px 56px}.orders-heading{display:flex;align-items:center;gap:12px;margin:0 0 12px!important;color:#f8fafc!important;font-size:28px!important;font-weight:800!important;letter-spacing:-.03em}.orders-heading #create_new button{min-height:40px;border-radius:10px!important}.orders-cleanup{min-height:40px;padding:0 14px;border:1px solid #475569;border-radius:10px;background:#172033;color:#dbeafe;font-size:13px;font-weight:750;transition:.18s}.orders-cleanup:hover{border-color:#60a5fa;background:#1e293b;color:#fff}.orders-cleanup:disabled{cursor:wait;opacity:.58}.orders-cleanup-feedback{display:none;margin:0 0 14px;padding:11px 13px;border:1px solid #334155;border-radius:10px;background:#111827;color:#cbd5e1;font-size:13px}.orders-cleanup-feedback.success{display:block;border-color:rgba(16,185,129,.46);background:rgba(6,78,59,.3);color:#a7f3d0}.orders-cleanup-feedback.error{display:block;border-color:rgba(248,113,113,.46);background:rgba(127,29,29,.25);color:#fecaca}.orders-filter{margin-bottom:14px!important;padding:16px;border:1px solid #2d3748;border-radius:14px;background:linear-gradient(145deg,rgba(30,41,59,.72),rgba(17,24,39,.96))}.orders-filter input,.orders-filter select{min-height:42px!important;margin-top:0!important;border:1px solid #3f4d63!important;border-radius:9px!important;background:#111827!important;color:#f8fafc!important;box-shadow:none!important}.orders-filter input:focus,.orders-filter select:focus{border-color:#8b5cf6!important;box-shadow:0 0 0 3px rgba(139,92,246,.14)!important}.orders-table-card{overflow:hidden;border:1px solid #2d3748!important;border-radius:14px!important;background:#151b27!important;box-shadow:0 16px 38px rgba(0,0,0,.14)!important}.orders-empty{height:150px;padding:28px!important;color:#94a3b8!important;font-size:14px;font-weight:600;vertical-align:middle!important}.orders-empty:before{display:block;margin:0 auto 9px;content:'⌕';color:#8b5cf6;font-size:32px;line-height:1}.orders-pagination{min-height:50px}@media(max-width:700px){.orders-shell{padding:22px 14px 44px}.orders-heading{align-items:stretch;flex-direction:column;font-size:24px!important}.orders-heading #create_new,.orders-heading #create_new button,.orders-cleanup{width:100%}.orders-filter{padding:13px}}
    .orders-shell .order-tools {
        gap: 8px;
        margin: 0 0 12px;
        padding: 12px 14px;
        background: #151b27;
        border-color: #2d3748;
    }

    .orders-shell .order-tools strong {
        margin-inline-end: auto;
        color: #e9e4ff;
        font-size: 13px;
    }

    .orders-shell .order-tools button {
        min-height: 34px;
        padding: 6px 10px;
        border-color: #3f4a60;
        background: #202838;
        font-weight: 600;
    }

    .orders-shell .order-tools button:not(:disabled):hover { background: #303b53; }
    .orders-shell .order-tools #order-download:not(:disabled) {
        background: #6235bf;
        border-color: #8b5cf6;
    }
    .orders-shell .order-tools #order-download:not(:disabled):hover { background: #7242d5; }
    .orders-shell .order-tools #order-delete:not(:disabled) {
        background: #48232d;
        border-color: #854151;
        color: #fecdd3;
    }
    .orders-shell .order-tools #order-delete:not(:disabled):hover { background: #602a39; }
    .orders-shell .order-tools-status { color: #aab7ce; }
    .orders-table-card { container: orders-list / inline-size; }

    .orders-table {
        table-layout: fixed;
        border-collapse: collapse;
        white-space: normal;
    }

    .orders-table th,
    .orders-table td {
        padding: 12px 9px;
        text-align: start;
        vertical-align: top;
        overflow-wrap: anywhere;
        box-sizing: border-box;
    }

    .orders-table th:first-child,
    .orders-table td:first-child { text-align: center; }
    .orders-table th:nth-child(1) { width: 4%; }
    .orders-table th:nth-child(2) { width: 16%; }
    .orders-table th:nth-child(3) { width: 10%; }
    .orders-table th:nth-child(4) { width: 15%; }
    .orders-table th:nth-child(5) { width: 11%; }
    .orders-table th:nth-child(6) { width: 9%; }
    .orders-table th:nth-child(7) { width: 9%; }
    .orders-table th:nth-child(8) { width: 13%; }
    .orders-table th:nth-child(9) { width: 13%; }

    .orders-table .orders-total {
        color: #e5e9f5;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .orders-table tbody .orders-empty {
        text-align: center;
        vertical-align: middle;
    }

    .orders-table .order-select { vertical-align: middle; }
    .orders-table .order-select-label { display: none; }
    .orders-table .view_numbers {
        max-width: 100%;
        min-height: 32px;
        padding: 5px 7px;
        font-size: 12px;
        white-space: normal;
        line-height: 1.3;
    }

    .orders-status-stack { display: grid; justify-items: start; gap: 4px; }
    .orders-table .badge {
        display: inline-block;
        padding: 4px 6px;
        font-size: 11px;
        line-height: 1.25;
        text-transform: none;
        white-space: normal;
    }
    .orders-table .aprovar { margin-top: 0; cursor: pointer; }

    .orders-row-actions,
    .orders-action-list { display: grid; gap: 4px; }

    .orders-row-actions .orders-action {
        display: block;
        width: 100%;
        padding: 5px 6px;
        border: 1px solid transparent;
        border-radius: 6px;
        background: transparent;
        color: #cbd5e1;
        cursor: pointer;
        font-size: 12px;
        line-height: 1.35;
        text-align: start;
        text-decoration: none;
    }

    .orders-row-actions .orders-action:hover,
    .orders-row-actions .orders-action:focus-visible {
        background: #282f43;
        color: #fff;
    }
    .orders-row-actions .orders-action-primary {
        border-color: #454064;
        background: #28243e;
        color: #ede9fe;
        font-weight: 700;
    }
    .orders-row-actions summary.orders-action { display: list-item; }
    .orders-row-actions .orders-action-danger { color: #fda4af; }
    .orders-action-list {
        margin-top: 3px;
        padding: 3px;
        border: 1px solid #353e50;
        border-radius: 8px;
        background: #161b26;
    }

    @container orders-list (max-width: 839px) {
        .orders-table,
        .orders-table thead,
        .orders-table tbody { display: block; }

        .orders-table thead th:not(:first-child) {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }

        .orders-table thead th:first-child {
            display: block;
            width: auto;
            padding: 10px 14px;
            text-align: start;
        }

        .orders-table .order-select-label {
            display: inline;
            margin-inline-start: 5px;
            cursor: pointer;
            vertical-align: middle;
        }

        .orders-table tbody tr {
            position: relative;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 16px;
            padding: 14px;
        }

        .orders-table tbody td { max-width: none; padding: 0; }
        .orders-table tbody td:first-child:not(.orders-empty) {
            position: absolute;
            inset: 15px auto auto 14px;
        }
        .orders-table .orders-order {
            grid-column: 1 / -1;
            padding-inline-start: 30px;
        }

        .orders-table td[data-label]::before {
            display: block;
            margin-bottom: 3px;
            color: #aab7ce;
            content: attr(data-label);
            font-size: 11px;
        }

        .orders-table .orders-action-cell,
        .orders-table .orders-empty { grid-column: 1 / -1; }
        .orders-table .orders-action-cell { padding-top: 9px; border-top: 1px solid #353e50; }
        .orders-table .orders-empty { display: grid; align-content: center; }
        .orders-row-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .orders-row-actions:has(details[open]) details { grid-column: 1 / -1; }
        .orders-row-actions:has(details[open]) .orders-action-primary { grid-column: 1 / -1; }
        .orders-action-list { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .orders-row-actions .orders-action { padding: 8px; }
    }

    @media (max-width: 700px) {
        .orders-shell .order-tools {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .orders-shell .order-tools strong,
        .orders-shell .order-tools-status { grid-column: 1 / -1; }
        .orders-shell .order-tools button { min-height: 42px; }
    }

</style>
<main class="h-full pb-16 overflow-y-auto">
    <div class="container grid px-6 mx-auto orders-shell">
        <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200 orders-heading">
            Pedidos
            <a href="./?page=orders/create_order" id="create_new">
                <button
                    class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
                    Cadastrar novo
                </button>
            </a>
            <button type="button" id="cleanup-inactive-orders" class="orders-cleanup" title="Confere os gateways e remove somente pedidos cancelados ou expirados.">
                Limpar cancelados e expirados
            </button>
        </h2>
        <div id="orders-cleanup-feedback" class="orders-cleanup-feedback" role="status" aria-live="polite"></div>
        <form action="?page=orders&" id="filter-form" class="orders-filter" method="GET">
            <div class="flex filtro-busca">
                <input type="hidden" name="page" value="orders">
                <select name="product_id" id="product_id"
                    class="mr-2 block w-full mt-1 text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:focus:shadow-outline-gray">
                    <option value="">Todos as campanhas</option>
                    <?php
                    $qry = $conn->query('SELECT * FROM `product_list`');
                    while ($row = $qry->fetch_assoc()) {
                        echo '<option value="' . $row['id'] . '"' . ($product_id == $row['id'] ? ' selected' : '') . '>' . $row['name'] . '</option>';
                    }
                    ?>
                </select>
                <select name="status_id" id="status_id"
                    class="mr-2 block w-full mt-1 text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:focus:shadow-outline-gray">
                    <option value="">Todos os status</option>
                    <option value="2" <?= $status_id == '2' ? 'selected' : '' ?>>Pago</option>
                    <option value="1" <?= $status_id == '1' ? 'selected' : '' ?>>Pendente</option>
                    <option value="3" <?= $status_id == '3' ? 'selected' : '' ?>>Cancelado</option>
                </select>
                <select name="payment_method" id="payment_method"
                    class="mr-2 block w-full mt-1 text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:focus:shadow-outline-gray">
                    <option value="">Todos os pagamentos</option>
                    <?php foreach ($payment_methods as $method_value => $method_label): ?>
                        <option value="<?= htmlspecialchars($method_value, ENT_QUOTES, 'UTF-8') ?>" <?= $payment_method === $method_value ? 'selected' : '' ?>><?= htmlspecialchars($method_label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sort_order" id="sort_order"
                    class="mr-2 block w-full mt-1 text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:focus:shadow-outline-gray">
                    <?php foreach ($sort_options as $sort_value => $sort_label): ?>
                        <option value="<?= htmlspecialchars($sort_value, ENT_QUOTES, 'UTF-8') ?>" <?= $sort_order === $sort_value ? 'selected' : '' ?>><?= htmlspecialchars($sort_label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="name" id="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                    class="mr-2 block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                    placeholder="Nome">
                <input name="order" id="order" value="<?= htmlspecialchars($order, ENT_QUOTES, 'UTF-8') ?>"
                    class="mr-2 block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                    placeholder="Pedido">
                <input name="order_number" id="order_number" value="<?= htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') ?>"
                    class="mr-2 block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                    placeholder="Cota">
                <input name="customer_phone" id="customer_phone" value="<?= htmlspecialchars($customer_phone, ENT_QUOTES, 'UTF-8') ?>"
                    class="mr-2 block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                    placeholder="Telefone">
                <input name="start_date" id="start_date" type="date"
                    value="<?= $start_date ?: date('Y-m-d', strtotime('-7 days')) ?>"
                    class="mr-2 block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input">
                <input name="end_date" id="end_date" type="date" value="<?= $end_date ?: date('Y-m-d') ?>"
                    class="mr-2 block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input">
                <button id="set-filter"
                    class="fb-2 px-5 py-3 font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple filtrar">
                    Filtrar</button>
            </div>
        </form>
        <?php
        
        if ((!empty($product_id) || !empty($status_id) || !empty($order) || !empty($order_number) || !empty($customer_phone)) && $_settings->userdata('type') == '1') {
            echo "\t\t" . '<button class="px-5 py-3 font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple exportar-contatos" onclick="export_raffle_contacts();">Exportar Pedidos</button>' . "\r\n\t";
        }
        
        ?>

        <div class="w-full overflow-hidden rounded-lg shadow-xs orders-table-card">
            <div class="w-full overflow-x-auto">

                <table class="w-full orders-table" role="table" aria-label="Pedidos">
                    <thead role="rowgroup">
                        <tr role="row"
                            class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
                            <th scope="col" role="columnheader">
                                <input type="checkbox" class="order-select" id="order-select-page" aria-label="Selecionar pedidos desta página">
                                <label for="order-select-page" class="order-select-label">Selecionar página</label>
                            </th>
                            <th scope="col" role="columnheader">Pedido</th>
                            <th scope="col" role="columnheader">Reserva</th>
                            <th scope="col" role="columnheader">Cliente</th>
                            <th scope="col" role="columnheader">Números</th>
                            <th scope="col" role="columnheader">Total</th>
                            <th scope="col" role="columnheader">Pagamento</th>
                            <th scope="col" role="columnheader">Status</th>
                            <th scope="col" role="columnheader">Ações</th>


                        </tr>
                    </thead>
                    <tbody role="rowgroup" class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
                        <?php
        $perPage = 20;
        $page = max(1, (int) ($_GET['pg'] ?? 1));
        $offset = $perPage * ($page - 1);
        $i = 1;
        $where = ' AND ' . admin_order_where($conn, $_GET);

        $orderBy = [
            'newest' => 'o.date_created DESC, o.id DESC',
            'value_desc' => 'o.total_amount DESC, o.date_created DESC, o.id DESC',
            'value_asc' => 'o.total_amount ASC, o.date_created DESC, o.id DESC',
        ][$sort_order];

        $countQuery = $conn->query("SELECT COUNT(*) AS total FROM order_list o INNER JOIN customer_list cl ON o.customer_id = cl.id INNER JOIN product_list p ON o.product_id = p.id WHERE o.id > 0 $where");
        $totalResults = (int) ($countQuery->fetch_assoc()['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalResults / $perPage));
        $page = min($page, $totalPages);
        $offset = $perPage * ($page - 1);
        $qry = $conn->query("SELECT o.*, cl.firstname, cl.lastname, cl.phone, p.name AS product FROM order_list o INNER JOIN customer_list cl ON o.customer_id = cl.id INNER JOIN product_list p ON o.product_id = p.id WHERE o.id > 0 $where ORDER BY $orderBy LIMIT $offset, $perPage");
        $records = $qry->num_rows;

        $ordersPageUrl = static function ($targetPage) use ($product_id, $status_id, $payment_method, $sort_order, $name, $order, $order_number, $customer_phone, $start_date, $end_date) {
            return './?' . http_build_query([
                'page' => 'orders',
                'product_id' => $product_id ?: '',
                'status_id' => $status_id ?: '',
                'payment_method' => $payment_method,
                'sort_order' => $sort_order,
                'name' => $name,
                'order' => $order,
                'order_number' => $order_number,
                'customer_phone' => $customer_phone,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'pg' => $targetPage,
            ]);
        };
        

        while ($row = $qry->fetch_assoc()) {
            $i++;
        ?>
                        <tr role="row" class="text-gray-700 dark:text-gray-400">
                            <td role="cell"><input type="checkbox" class="order-select order-select-row" value="<?= (int) $row['id'] ?>" aria-label="Selecionar pedido <?= (int) $row['id'] ?>"></td>
                            <td role="cell" class="text-sm orders-order">
                                <div class="schedule__details">
                                    <div class="schedule__product">
                                        #<?= $row['id'] ?>
                                    </div>
                                    <div class="schedule__link">
                                        <?= $row['product_name'] ?>
                                    </div>


                                </div>

                            </td>


                            <td role="cell" class="text-sm" data-label="Reserva"><?= date('d/m/Y H:i', strtotime($row['date_created'])) ?></td>




                            <td role="cell" class="text-sm" data-label="Cliente"><?= ucwords($row['firstname'] . ' ' . $row['lastname']) ?>
                            </td>






                            <td role="cell" class="text-sm order_numbers" data-label="Números">


                                <button class="style-0 view_numbers" type="button" data-bs-toggle="modal"
                                    data-bs-target="#numbersModal" id="" data-id="<?= $row['id'] ?>">
                                    <span class="style-1">Ver números</span>

                                </button>
                            </td>


                            <td role="cell" class="text-sm orders-total" data-label="Total">R$<?= number_format($row['total_amount'], 2, ',', '.') ?></td>

                            <td role="cell" class="text-sm" data-label="Pagamento"><?= htmlspecialchars($payment_methods[$row['payment_method']] ?? ($row['payment_method'] ?: 'Não informado'), ENT_QUOTES, 'UTF-8') ?></td>

                            <td role="cell" class="text-sm" data-label="Status">
                                <?php if ($row['status'] == 1) : ?>
                                <div class="orders-status-stack">
                                    <span class="badge badge-primary bg-red-500 pendente" data-id="<?= $row['id'] ?>">⏳
                                        aguardando</span>
                                    <span class="badge badge-primary bg-red-500 aprovar"
                                      data-id="<?= $row['id'] ?>">Aprovar pedido</span>
                                </div>
                                <?php elseif ($row['status'] == 2) : ?>
                                <span class="badge badge-success bg-green-500 pago" data-id="<?= $row['id'] ?>">✔
                                    Confirmado</span>
                                <?php elseif ($row['status'] == 3) : ?>
                                <span class="badge badge-danger bg-yellow-500 cancelado" data-id="<?= $row['id'] ?>">❌
                                    Cancelado</span>
                                <?php endif; ?>
                            </td>


                            <td role="cell" class="orders-action-cell">
                                <div class="orders-row-actions">
                                    <?php
                                    
                                    $phone = $row['phone'];
                                    $customer = ucwords($row['firstname'] . ' ' . $row['lastname']);
                                    $raffle = $row['product_name'];
                                    $total = number_format($row['total_amount'], 2, ',', '.');
                                    $status = $row['status'];
                                    $siteUrl = BASE_URL;
                                    $code = $row['order_token'];
                                    $siteName = $_settings->info('name');
                                    
                                    if ($status == 1) {
                                        $message = '⚠️ Olá *' . $customer . '*, evite o cancelamento da sua reserva, o próximo ganhador pode ser você. 😉' . "\r\n\r\n" . '    ------------------------------------' . "\r\n" . '    *CAMPANHA:* ' . $raffle . "\r\n" . '    *NÚMERO(S):* GERADO APÓS PAGAMENTO' . "\r\n" . '    *VALOR TOTAL:* R$ ' . $total . "\r\n" . '    *STATUS*: 🟠 PENDENTE' . "\r\n" . '    ------------------------------------' . "\r\n\r\n" . '    *Para pagar agora, clique no link abaixo* ⤵️' . "\r\n" . '    ' . $siteUrl . 'compra/' .($code) . "\r\n\r\n" . '   _Só ganha quem joga!_' . "\r\n\r\n" . '   *' . $siteName . '*' . "\r\n" . ' ';
                                        $text = urlencode($message);
                                    }
                                    
                                    if ($status == 2) {
                                        $message = 'Oii *' . $customer . '*, seu pagamento foi confirmado com sucesso! ✅' . "\r\n\r\n" . '    ------------------------------------' . "\r\n" . '    *CAMPANHA:* ' . $raffle . "\r\n" . '    *VALOR TOTAL:* R$ ' . $total . "\r\n" . '    *STATUS:* 🟢 PAGO' . "\r\n" . '    ------------------------------------' . "\r\n\r\n" . '    _Boa Sorte!_ 🤞🏽🍀' . "\r\n\r\n" . '    *' . $siteName . '*' . "\r\n" . '    ';
                                        $text = urlencode($message);
                                    }
                                    
                                    if ($status == 3) {
                                        $message = '❌ RESERVA CANCELADA' . "\r\n" . '            ' . "\r\n" . '    Olá *' . $customer . '*, sua reserva *#' . $order . '*, da campanha ' . $raffle . ', *foi cancelada pois não foi paga.*.' . "\r\n\r\n" . '    🚨 Os números da reserva foram novamente disponibilizados automaticamente na campanha. ' . "\r\n\r\n" . '    _Atenciosamente,_' . "\r\n" . ' ' . "\r\n" . '    *' . $siteName . '*' . "\r\n" . '    ';
                                        $text = urlencode($message);
                                    }
                                    
                                    $href = "https://api.whatsapp.com/send?phone=55$phone&text=$text";
                                    ?>

                                    <a class="orders-action orders-action-primary" href="./?page=orders/view_order&amp;id=<?= (int) $row['id'] ?>">Ver pedido</a>
                                    <details>
                                        <summary class="orders-action">Mais ações</summary>
                                        <div class="orders-action-list">
                                            <a class="orders-action" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>admin/orders/tools.php?action=preview&amp;id=<?= (int) $row['id'] ?>" target="_blank" rel="noopener">Ver comprovante</a>
                                            <button type="button" class="orders-action order-receipt-download" data-id="<?= (int) $row['id'] ?>">Baixar PDF</button>
                                            <?php if ((int) $row['status'] === 2): ?>
                                            <button type="button" class="orders-action order-receipt-declare" data-id="<?= (int) $row['id'] ?>">Registrar entrega</button>
                                            <?php endif; ?>
                                            <a class="orders-action" href="/compra/<?=$row['order_token']?>" target="_blank" rel="noopener">Página da compra</a>
                                            <a class="orders-action" href="<?= $href ?>" target="_blank" rel="noopener">WhatsApp</a>
                                            <button type="button" class="orders-action orders-action-danger delete_pedido" @click="openModal" data-id="<?= (int) $row['id'] ?>">Excluir pedido</button>
                                        </div>
                                    </details>
                                </div>
                            </td>

                        </tr>
                        <?php } ?>

                        <?php if ($records == 0) : ?>
                        <tr role="row">
                            <td role="cell" class="orders-empty" colspan="9">Nenhum pedido encontrado para os filtros selecionados.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div
                class="orders-pagination grid px-4 py-3 text-xs font-semibold tracking-wide text-gray-500 uppercase border-t dark:border-gray-700 bg-gray-50 sm:grid-cols-9 dark:text-gray-400 dark:bg-gray-800">
                <span class="flex items-center col-span-3"></span>
                <span class="col-span-2"></span>

                <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
                    <?php if ($totalResults > 0): ?>
                        <nav aria-label="Paginação dos pedidos">
                            <ul class="inline-flex items-center">
                                <?php if ($page > 1): ?>
                                    <li><a class="px-3 py-1 rounded-md" href="<?= htmlspecialchars($ordersPageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>">Anterior</a></li>
                                <?php endif; ?>
                                <?php for ($number = max(1, $page - 2); $number <= min($totalPages, $page + 2); $number++): ?>
                                    <li><a class="px-3 py-1 rounded-md <?= $number === $page ? 'text-white bg-purple-600' : '' ?>" href="<?= htmlspecialchars($ordersPageUrl($number), ENT_QUOTES, 'UTF-8') ?>"><?= $number ?></a></li>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                    <li><a class="px-3 py-1 rounded-md" href="<?= htmlspecialchars($ordersPageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>">Próxima</a></li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </span>
            </div>

        </div>
    </div>
    </div>
</main>

<!-- Modal Delete -->
<div x-show="isModalOpen" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-30 flex items-end bg-black bg-opacity-50 sm:items-center sm:justify-center"
    style="display: none;">
    <!-- Modal -->
    <div x-show="isModalOpen" x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 transform translate-y-1/2" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0  transform translate-y-1/2" @click.away="closeModal"
        @keydown.escape="closeModal"
        class="w-full px-6 py-4 overflow-hidden bg-white rounded-t-lg dark:bg-gray-800 sm:rounded-lg sm:m-4 sm:max-w-xl"
        role="dialog" id="modal" style="display: none;">
        <!-- Remove header if you don't want a close icon. Use modal body to place modal tile. -->
        <header class="flex justify-end">
            <button
                class="inline-flex items-center justify-center w-6 h-6 text-gray-400 transition-colors duration-150 rounded dark:hover:text-gray-200 hover: hover:text-gray-700"
                aria-label="close" @click="closeModal">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" role="img" aria-hidden="true">
                    <path
                        d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                        clip-rule="evenodd" fill-rule="evenodd"></path>
                </svg>
            </button>
        </header>
        <div class="mt-4 mb-6">
            <p class="mb-2 text-lg font-semibold text-gray-700 dark:text-gray-300">
                Deseja excluir?
            </p>
            <p class="text-sm text-gray-700 dark:text-gray-400">
                Você realmente deseja excluir esse pedido?
            </p>
        </div>
        <footer
            class="flex flex-col items-center justify-end px-6 py-3 -mx-6 -mb-4 space-y-4 sm:space-y-0 sm:space-x-6 sm:flex-row bg-gray-50 dark:bg-gray-800">
            <button @click="closeModal"
                class="w-full px-5 py-3 text-sm font-medium leading-5 text-white text-gray-700 transition-colors duration-150 border border-gray-300 rounded-lg dark:text-gray-400 sm:px-4 sm:py-2 sm:w-auto active:bg-transparent hover:border-gray-500 focus:border-gray-500 active:text-gray-500 focus:outline-none focus:shadow-outline-gray">
                Não
            </button>
            <button
                class="delete_data w-full px-5 py-3 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg sm:w-auto sm:px-4 sm:py-2 active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
                Sim
            </button>
        </footer>
    </div>
</div>

<!-- End Modal Delete -->


<!-- Button trigger modal -->

<div class="hidden" id="numbersModal"
    style="transform:matrix(1, 0, 0, 1, 0, 0);position:fixed;top:0px;left:0px;bottom:0px;z-index:30;flex-direction:column;width: 340px;padding:24px 12px;overflow: auto;transition:transform 0.3s, -webkit-transform 0.3s;box-sizing:border-box;outline:rgb(252, 252, 252) none 0px;margin:0px;border:0px none rgb(252, 252, 252);vertical-align:baseline;">
    <div
        style="display:flex;align-items:center;margin-bottom:12px;padding:12px;box-sizing:border-box;outline:rgb(252, 252, 252) none 0px;margin:0px 0px 12px;border:0px none rgb(252, 252, 252);vertical-align:baseline;">

        <div id="modal-title"
            style="font-size:16px;line-height:24px;box-sizing:border-box;outline:rgb(252, 252, 252) none 0px;margin:0px;padding:0px;border:0px none rgb(252, 252, 252);vertical-align:baseline;">
            Números do pedido
        </div>

        <button id="closeModal"
            style="margin-left: auto;font-family:Inter, sans-serif;box-sizing:border-box;outline:rgb(255, 255, 255) none 0px;padding:0px;border:0px none rgb(0, 0, 0);cursor:pointer;">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="" class="bi bi-x"
                viewBox="0 0 16 16">
                <path
                    d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708" />
            </svg>
        </button>
    </div>
    <div id="modal-content"
        style="border-color:rgba(111, 118, 126, 0.2);margin-bottom: auto;padding:24px 0px;border-top:1.25px solid rgba(111, 118, 126, 0.2);box-sizing:border-box;outline:rgb(252, 252, 252) none 0px;margin:0px;vertical-align:baseline;">

    </div>

</div>

<script>
    $(document).ready(function() {
        $('.delete_pedido').click(function() {
            var id = $(this).attr('data-id');
            $('.delete_data').attr('data-id', id);
        });
        $('.delete_data').click(function() {
            var id = $(this).attr('data-id');
            delete_order(id);
        });
        $('.send-whatsapp').click(function() {
            var id = $(this).attr('data-post-id');
            update_whatsapp_status(id);
        });
        $('.corrigir_pedido').click(function() {
            var id = $(this).attr('data-id');
            correct_order(id);
        });
        $('.corrigir_array').click(function() {
            var oid = $(this).attr('data-id');
            var pid = $(this).attr('product-id');
            correct_array(oid, pid);
        });
        $('.corrigir_quantity').click(function() {
            var id = $(this).attr('data-id');
            var qtd = $(this).attr('quantity');
            correct_quantity(id, qtd);
        });

        $('.aprovar').each(function() {
            var id = $(this).attr('data-id');
            $(this).click(function() {
                update_order_status(id, 2);
            });
        });
        $('#closeModal').click(function() {
            $('#numbersModal').hide();
        });

        $('.view_numbers').each(function() {
            $(this).click(function() {
                var id = $(this).attr('data-id');
                openModal(id);



            });
        });
    });

    function openModal(id) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=view_numbers",
            method: "POST",
            data: {
                id: id
            },
            dataType: "json",
            error: function(err) {
                console.log(err);
                alert("[AO05] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    var number = resp.order_numbers;
                    var numbers = number.split(',');
                    var html = '';
                    for (var i = 0; i < numbers.length; i++) {

                        var length = numbers[i].length;

                        html +=
                            '<span class="badge badge-primary   alert-success  me-1 wd-' +
                            length +
                            '" style="border-radius: 5px !important;display: inline-block;padding: 5px;border-radius: 2px;margin: 4px;">' +
                            numbers[i] + '</span> ';
                    }


                    $('#modal-title').html('Números do pedido #' + id);
                    $('#modal-content').html(html);
                    $('#numbersModal').show()

                } else {
                    alert("[AO06] - An error occured.");
                }
            }
        });
    }

    function delete_order(id) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=delete_order",
            method: "POST",
            data: {
                id: id
            },
            dataType: "json",
            error: function(err) {
                console.log(err);
                alert("[AO01] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    location.reload();
                } else {
                    alert("[AO02] - An error occured.");
                }
            }
        });
    }

    function correct_quantity(id, qtd) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=correct_quantity",
            method: "POST",
            data: {
                id: id,
                qtd: qtd
            },
            dataType: "json",
            error: function(err) {
                console.log(err);
                alert("[AO15] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    location.reload();
                } else {
                    alert("[AO16] - An error occured.");
                }
            }
        });
    }

    function correct_order(id) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=correct_order",
            method: "POST",
            data: {
                id: id
            },
            dataType: "json",
            error: function(err) {
                console.log(err);
                alert("[AO03] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    location.reload();
                } else {
                    alert("[AO04] - An error occured.");
                }
            }
        });
    }

    function correct_array(oid, pid) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=correct_array",
            method: "POST",
            data: {
                oid: oid,
                pid: pid
            },
            dataType: "json",
            error: function(err) {
                console.log(err);
                alert("[AO10] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    location.reload();
                } else {
                    alert("[AO11] - An error occured.");
                }
            }
        });
    }

    function update_whatsapp_status(id) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=update_whatsapp_status",
            method: "POST",
            data: {
                id: id
            },
            dataType: "json",
            error: function(err) {
                console.log(err);
                alert("[AO03] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    location.reload();
                } else {
                    alert("[AO04] - An error occured.");
                }
            }
        });
    }

    function export_raffle_contacts() {
        var raffle = $('#product_id').val();
        var status = $('#status_id').val();

        // Montar a URL do download
        var downloadURL = _base_url_ + "class/Main.php?action=export_raffle_contacts2&raffle=" + raffle + "&status=" +
            status;

        // Redirecionar o navegador para a URL de download
        window.location.href = downloadURL;
    }

    function update_order_status($id, $status) {
        $.ajax({
            url: _base_url_ + "class/Main.php?action=update_order_status_sys",
            method: "POST",
            data: {
                id: $id,
                status: $status
            },
            dataType: "json",
            error: err => {
                console.log(err)
                alert("[AO13] - An error occured.");
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    alert('Status atualizado com sucesso!');
                    location.reload();
                } else {
                    alert("[AO14] - An error occured.");
                }
            }
        })
    }

    document.getElementById('cleanup-inactive-orders')?.addEventListener('click', async function() {
        if (!window.confirm('O sistema verificará os gateways e removerá apenas pedidos cancelados ou expirados. Pedidos pagos serão preservados. Continuar?')) {
            return;
        }

        const button = this;
        const feedback = document.getElementById('orders-cleanup-feedback');
        button.disabled = true;
        button.textContent = 'Conferindo pagamentos...';
        feedback.className = 'orders-cleanup-feedback';
        feedback.textContent = '';

        try {
            const response = await fetch(_base_url_ + 'class/System.php?action=cleanup_inactive_orders', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || 'Não foi possível concluir a limpeza.');
            }
            feedback.className = 'orders-cleanup-feedback success';
            feedback.textContent = 'Limpeza concluída: ' + Number(result.deleted || 0)
                + ' removido(s), ' + Number(result.expired || 0)
                + ' expirado(s), ' + Number(result.recovered || 0)
                + ' pagamento(s) recuperado(s) e ' + Number(result.skipped || 0)
                + ' preservado(s) para nova conferência.';
            window.location.reload();
        } catch (error) {
            feedback.className = 'orders-cleanup-feedback error';
            feedback.textContent = error.message || 'Não foi possível concluir a limpeza.';
        } finally {
            button.disabled = false;
            button.textContent = 'Limpar cancelados e expirados';
        }
    });
</script>

<?php require __DIR__ . '/bulk_controls.php'; ?>
