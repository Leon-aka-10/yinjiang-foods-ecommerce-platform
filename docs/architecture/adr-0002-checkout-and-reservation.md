# ADR-0002: Checkout, pricing and stock reservation

Status: accepted

Decisions
- Prices are never trusted from the browser or the cart. Every checkout re-prices from the database inside the order transaction.
- Order currency = the visitor's chosen currency if every cart line has a retail price in it, otherwise the default currency, otherwise checkout is blocked. No currency conversion.
- Stock is reserved at order placement (inventory.quantity_reserved) under SELECT ... FOR UPDATE, locking variants in ascending id order to avoid deadlocks. A CHECK constraint (reserved <= on hand) is the last line of defence.
- Duplicate submissions are prevented by orders.idempotency_key (unique). A double click or retry returns the same order.
- Unpaid retail orders hold stock for CHECKOUT_RESERVATION_MINUTES. The scheduler cancels them and releases stock, unless payment is already being processed (Phase 5).
- Orders store immutable snapshots: SKU, names, packaging, unit price, currency precision, addresses.

Deviations from the SRS blueprint
- No checkout_sessions table: the server recalculates at confirmation, so there is nothing to persist.
- cart_items has no unit_price_snapshot: cart prices are always recomputed and never used as a commercial record.
- Shipping uses flat rates per shipping zone and currency (shipping_zone_countries added so one zone covers many countries).

Inventory movement sign convention
- reservation: +qty (reserved up), release: -qty (reserved down), sale: -qty on hand and reserved (Phase 6), receipt: +qty on hand, adjustment: +/-qty on hand.
