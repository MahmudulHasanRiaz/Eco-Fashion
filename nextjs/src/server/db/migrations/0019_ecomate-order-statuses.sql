-- Order statuses become SAME-TO-SAME with EcoMate's exact 16
-- (pending, payment_pending, payment_verifying, hold, recall, no_response,
-- confirmed, packed, packing_hold, shipping, delivered, partial,
-- return_pending, returned, damaged, cancelled). No column change:
-- orders.status / last_pushed_status are varchar(32) and the longest slug
-- (payment_verifying, 17 chars) fits. Convert existing rows:
--   processing -> packed      (was being prepared; EcoMate: Packed)
--   on_hold    -> hold
--   shipped    -> shipping
--   completed  -> delivered
--   refunded   -> cancelled   (refunded is a PAYMENT event, not a
--                              physical return: goods may never have
--                              shipped or come back, so it must never
--                              become 'returned'. payment_status is set
--                              to 'refunded' below where money had been
--                              taken, preserving it. Only a real goods
--                              return earns the 'returned' status.)
-- pending/confirmed/delivered/cancelled/returned are unchanged.
UPDATE `orders` SET `payment_status` = 'refunded'
  WHERE `status` = 'refunded'
    AND `payment_status` IN ('paid', 'pending_verification', 'refund_due');--> statement-breakpoint
UPDATE `orders` SET `status` = CASE `status`
    WHEN 'processing' THEN 'packed'
    WHEN 'on_hold' THEN 'hold'
    WHEN 'shipped' THEN 'shipping'
    WHEN 'completed' THEN 'delivered'
    WHEN 'refunded' THEN 'cancelled'
    ELSE `status` END
  WHERE `status` IN ('processing', 'on_hold', 'shipped', 'completed', 'refunded');--> statement-breakpoint
UPDATE `orders` SET `last_pushed_status` = CASE `last_pushed_status`
    WHEN 'processing' THEN 'packed'
    WHEN 'on_hold' THEN 'hold'
    WHEN 'on-hold' THEN 'hold'
    WHEN 'shipped' THEN 'shipping'
    WHEN 'completed' THEN 'delivered'
    WHEN 'refunded' THEN 'cancelled'
    ELSE `last_pushed_status` END
  WHERE `last_pushed_status` IN ('processing', 'on_hold', 'on-hold', 'shipped', 'completed', 'refunded');
