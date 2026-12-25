<?php
/**
 * cartlib.php — سبد خرید مبتنی بر سشن + ثبت سفارش
 * Session-based cart + order placement.
 */

declare(strict_types=1);

/** سبد جاری / current cart: [productId => qty] */
function cart_items(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function cart_add(int $productId, int $qty = 1): void
{
    $items = cart_items();
    $qty = max(1, min($qty, 99));
    $items[$productId] = min(99, ($items[$productId] ?? 0) + $qty);
    $_SESSION['cart'] = $items;
}

function cart_set(int $productId, int $qty): void
{
    $items = cart_items();
    if ($qty <= 0) {
        unset($items[$productId]);
    } else {
        $items[$productId] = min(99, $qty);
    }
    $_SESSION['cart'] = $items;
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

/** تعداد کل آیتم‌ها / total item count */
function cart_count(): int
{
    return array_sum(cart_items());
}

/** برچسب شمارنده هدر (ارقام فارسی مثل طرح اصلی) / header counter label */
function cart_count_label(): string
{
    return fa_num(cart_count());
}

/** ردیف‌های سبد با جزئیات محصول / cart rows with product details */
function cart_rows(): array
{
    $items = cart_items();
    if (!$items) {
        return [];
    }
    $ids = array_map('intval', array_keys($items));
    $ph = implode(',', array_fill(0, count($ids), '?'));
    global $LANG;
    $rows = q_all("SELECT `id`, `slug`, `title_fa`, `title_en`, `price`, `price_usd`, `image`, `stock`
                   FROM `" . T('products') . "` WHERE `id` IN ($ph) AND `status` = 1", $ids);
    foreach ($rows as &$r) {
        $r['qty'] = (int)($items[(int)$r['id']] ?? 0);
        $r['title'] = $LANG === 'en' ? $r['title_en'] : $r['title_fa'];
    }
    unset($r);
    // ترتیب مطابق ترتیب افزودن / keep insertion order
    usort($rows, static fn($a, $b) => array_search((int)$a['id'], array_map('intval', array_keys($items)))
        <=> array_search((int)$b['id'], array_map('intval', array_keys($items))));
    return $rows;
}

function cart_subtotal(): int
{
    $sum = 0;
    foreach (cart_rows() as $r) {
        $sum += (int)$r['price'] * $r['qty'];
    }
    return $sum;
}

/** هزینه ارسال / shipping cost */
function cart_shipping(int $subtotal): int
{
    $freeOver = (int)s('shipping_free_over', '500000');
    $flat = (int)s('shipping_cost', '40000');
    if ($freeOver > 0 && $subtotal >= $freeOver) {
        return 0;
    }
    return $flat;
}

/** ثبت سفارش از سبد جاری / place order from current cart */
function order_place(array $data): ?int
{
    $rows = cart_rows();
    if (!$rows) {
        return null;
    }
    $subtotal = cart_subtotal();
    $shipping = cart_shipping($subtotal);
    // اعمال کد تخفیف سشن (در صورت معتبر بودن) / apply session coupon if still valid
    [$coupon, $discount, $shipping] = coupon_cart_calc($subtotal, $shipping);
    $total = $subtotal - $discount + $shipping;
    $user = current_user();

    return db_txn(function ($pdo) use ($rows, $data, $subtotal, $shipping, $discount, $coupon, $total, $user) {
        $code = 'PS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $st = $pdo->prepare('INSERT INTO `' . T('orders') . '`
            (`code`, `user_id`, `name`, `phone`, `email`, `city`, `address`, `postal_code`, `note`,
             `subtotal`, `shipping`, `discount`, `coupon_code`, `total`, `status`, `created_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            $code,
            $user ? (int)$user['id'] : null,
            $data['name'], $data['phone'], $data['email'] ?: null,
            $data['city'], $data['address'], $data['postal_code'] ?: null,
            $data['note'] ?: null,
            $subtotal, $shipping, $discount, $coupon ? (string)$coupon['code'] : null,
            $total, 'pending', date('Y-m-d H:i:s'),
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $stItem = $pdo->prepare('INSERT INTO `' . T('order_items') . '`
            (`order_id`, `product_id`, `title_fa`, `title_en`, `price`, `qty`)
            VALUES (?, ?, ?, ?, ?, ?)');
        $stStock = $pdo->prepare('UPDATE `' . T('products') . '` SET `stock` = GREATEST(0, `stock` - ?) WHERE `id` = ?');
        foreach ($rows as $r) {
            $stItem->execute([$orderId, (int)$r['id'], $r['title_fa'], $r['title_en'],
                (int)$r['price'], $r['qty']]);
            $stStock->execute([$r['qty'], (int)$r['id']]);
        }
        // ثبت یک بار استفاده از کد تخفیف / count coupon usage
        if ($coupon) {
            $pdo->prepare('UPDATE `' . T('coupons') . '` SET `used_count` = `used_count` + 1 WHERE `id` = ?')
                ->execute([(int)$coupon['id']]);
        }
        return $orderId;
    });
}

/** برچسب وضعیت سفارش / order status label */
function order_status_label(string $status): string
{
    $map = [
        'pending'    => 'در انتظار بررسی',
        'processing' => 'در حال پردازش',
        'shipped'    => 'ارسال شده',
        'delivered'  => 'تحویل شده',
        'canceled'   => 'لغو شده',
    ];
    return $map[$status] ?? $status;
}
