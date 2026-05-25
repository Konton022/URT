<?php

use Bitrix\Main\EventManager;
use Bitrix\Sale\Order;

$eventManager = EventManager::getInstance();
$eventManager->addEventHandler(
    'sale',
    'OnOrderSaved',
    ['OrderExternalSyncHandler', 'handleOrderSaved']
);

class OrderExternalSyncHandler
{
    public static function handleOrderSaved(\Bitrix\Main\Event $event)
    {
        $order = $event->getParameter('ENTITY');

        if (!$order instanceof Order) {
            return;
        }

        if ($event->getParameter('IS_NEW') !== 'Y') {
            return;
        }

        self::setSyncStatus($order->getId(), 'P');
    }

    public static function syncPendingOrders()
    {
        $orders = \Bitrix\Sale\Internals\OrderTable::getList([
            'filter' => [
                '>=DATE_INSERT' => (new \Bitrix\Main\Type\DateTime())->add('-1 hour'),
                '=IS_SYNC_B24' => 'P',
            ],
            'limit' => 50,
        ]);

        while ($orderFields = $orders->fetch()) {
            $order = \Bitrix\Sale\Order::load($orderFields['ID']);
            if ($order) {
                self::sendOrderToExternalService($order);
            }
        }
    }

    private static function sendOrderToExternalService(Order $order)
    {
        try {
            $orderData = self::prepareOrderData($order);

            $http = new \Bitrix\Main\Web\HttpClient();
            $http->setTimeout(5);
            $http->setAuthorization('admin', 'admin');
            $http->setHeader('Content-Type', 'application/json');

            $response = $http->post(
                'https://n8n-smart.duckdns.org/webhook/3763886c-549e-4477-897b-9758d4736e47',
                json_encode($orderData)
            );

            $httpCode = $http->getStatus();
            if ($httpCode >= 200 && $httpCode < 300) {
                self::setSyncStatus($order->getId(), 'Y');
            }

        } catch (\Exception $e) {
            \Bitrix\Main\Application::getInstance()->getLogger()->write(
                ['order_id' => $order->getId(), 'error' => $e->getMessage()],
                'external_sync_error'
            );
        }
    }

    private static function setSyncStatus(int $orderId, string $status)
    {
        \Bitrix\Sale\Internals\OrderTable::update($orderId, ['IS_SYNC_B24' => $status]);
    }

    private static function prepareOrderData(Order $order): array
    {
        return [
            'id' => $order->getId(),
            'account_number' => $order->getField('ACCOUNT_NUMBER'),
            'status' => $order->getField('STATUS_ID'),
            'price' => $order->getPrice(),
            'currency' => $order->getCurrency(),
            'user_id' => $order->getUserId(),
            'date_insert' => $order->getDateInsert()->format('c'),
            'properties' => $order->getPropertyCollection()->getArray(),
            'basket' => self::getBasketData($order->getBasket()),
        ];
    }

    private static function getBasketData($basket): array
    {
        $items = [];
        foreach ($basket as $basketItem) {
            $items[] = [
                'id' => $basketItem->getId(),
                'product_id' => $basketItem->getProductId(),
                'name' => $basketItem->getField('NAME'),
                'quantity' => $basketItem->getQuantity(),
                'price' => $basketItem->getPrice(),
            ];
        }
        return $items;
    }
}
