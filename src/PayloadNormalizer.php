<?php

class PayloadNormalizer
{
    /**
     * Mengubah JSON mentah dari GoFood, GrabFood, atau ShopeeFood menjadi 1 format seragam
     */
    public static function normalize(string $platform, array $raw): array
    {
        return match ($platform) {
            'grabfood'   => self::fromGrabFood($raw),
            'gofood'     => self::fromGoFood($raw),
            'shopeefood' => self::fromShopeeFood($raw),
            default      => throw new InvalidArgumentException("Platform tidak dikenal: $platform"),
        };
    }

    private static function fromGrabFood(array $raw): array
    {
        $items = [];
        foreach ($raw['items'] ?? [] as $item) {
            $modifiers = array_map(fn($m) => $m['name'] ?? '', $item['modifiers'] ?? []);
            $items[] = [
                'sku'      => $item['id'] ?? '',
                'name'     => $item['name'] ?? 'Item Grab',
                'qty'      => (int)($item['quantity'] ?? 1),
                'price'    => (float)(($item['price'] ?? 0) / 100), // Grab sering mengirim dalam sen
                'notes'    => trim(($item['specifications'] ?? '') . ' ' . implode(', ', $modifiers)),
            ];
        }

        return [
            'platform'       => 'grabfood',
            'external_id'    => $raw['orderID'] ?? uniqid('GRB-'),
            'short_order_no' => $raw['shortOrderNumber'] ?? '-',
            'customer_name'  => $raw['eater']['name'] ?? 'Pelanggan GrabFood',
            'total_amount'   => (float)(($raw['price']['subtotal'] ?? 0) / 100),
            'items'          => $items,
        ];
    }

    private static function fromGoFood(array $raw): array
    {
        $order = $raw['data']['order'] ?? $raw;
        $items = [];
        foreach ($order['order_items'] ?? [] as $item) {
            $variants = array_map(fn($v) => $v['name'] ?? '', $item['variants'] ?? []);
            $items[] = [
                'sku'      => $item['external_id'] ?? $item['id'] ?? '',
                'name'     => $item['name'] ?? 'Item GoFood',
                'qty'      => (int)($item['quantity'] ?? 1),
                'price'    => (float)($item['price'] ?? 0),
                'notes'    => trim(($item['notes'] ?? '') . ' ' . implode(', ', $variants)),
            ];
        }

        return [
            'platform'       => 'gofood',
            'external_id'    => $order['order_id'] ?? uniqid('GF-'),
            'short_order_no' => $order['order_number'] ?? '-',
            'customer_name'  => $order['customer']['name'] ?? 'Pelanggan GoFood',
            'total_amount'   => (float)($order['total_price'] ?? 0),
            'items'          => $items,
        ];
    }

    private static function fromShopeeFood(array $raw): array
    {
        $order = $raw['data'] ?? $raw;
        $items = [];
        foreach ($order['items'] ?? [] as $item) {
            $items[] = [
                'sku'      => $item['item_sku'] ?? (string)($item['item_id'] ?? ''),
                'name'     => $item['item_name'] ?? 'Item ShopeeFood',
                'qty'      => (int)($item['quantity'] ?? 1),
                'price'    => (float)($item['item_price'] ?? 0),
                'notes'    => $item['note'] ?? '',
            ];
        }

        return [
            'platform'       => 'shopeefood',
            'external_id'    => $order['order_sn'] ?? uniqid('SPF-'),
            'short_order_no' => substr($order['order_sn'] ?? '0000', -4),
            'customer_name'  => $order['buyer_username'] ?? 'Pelanggan ShopeeFood',
            'total_amount'   => (float)($order['total_amount'] ?? 0),
            'items'          => $items,
        ];
    }

    /**
     * Menghitung harga jual channel berdasarkan markup di config.php (dibulatkan ke ratusan terdekat)
     */
    public static function calculateChannelPrice(float $basePrice, string $platform, array $config): float
    {
        $percent = $config['features']['channel_markup_percent'][$platform] ?? 0;
        $markedUp = $basePrice * (1 + ($percent / 100));
        return ceil($markedUp / 100) * 100;
    }
}
