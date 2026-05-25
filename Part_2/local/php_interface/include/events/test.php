<?php

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_CHECK', true);

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

if (!\Bitrix\Main\Loader::includeModule('sale')) {
    echo "Module sale not loaded\n";
    exit;
}

echo "Starting sync...\n";
\OrderExternalSyncHandler::syncPendingOrders();
echo "Done.\n";
