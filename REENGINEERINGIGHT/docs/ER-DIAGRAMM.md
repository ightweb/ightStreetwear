# ER-Diagramm (A02)

Quelle: `database/schema.sql`. Das Diagramm wird in VS Code (Markdown-Vorschau mit Mermaid-Erweiterung) und auf GitHub direkt gezeichnet.

```mermaid
erDiagram
    roles ||--o{ users : "hat"
    users ||--o{ password_resets : "fordert an"
    users ||--o| carts : "besitzt"
    carts ||--o{ cart_items : "enthält"
    product_variants ||--o{ cart_items : "liegt in"
    categories ||--o{ products : "gruppiert"
    products ||--|{ product_variants : "hat"
    users ||--o{ orders : "bestellt"
    orders ||--|{ order_items : "enthält"
    product_variants |o--o{ order_items : "Snapshot von"
    coupons ||--o{ coupon_redemptions : "eingelöst"
    users ||--o{ coupon_redemptions : "löst ein"
    orders ||--o| coupon_redemptions : "nutzt"
    order_items ||--o{ returns : "Retoure"
    users |o--o{ event_log : "Akteur"
    users ||--o{ wishlist_items : "merkt"
    products ||--o{ wishlist_items : "gemerkt"
    users ||--o{ loyalty_points : "sammelt"
    users |o--o{ online_sessions : "aktiv"

    roles { tinyint id PK  varchar name UK }
    users {
        int id PK
        tinyint role_id FK
        varchar email UK
        varchar name
        varchar password_hash "Argon2id"
        varchar totp_secret_enc "verschlüsselt"
        bigint totp_last_step "Replay-Schutz"
        smallint totp_failed_attempts
        datetime totp_locked_until
        varchar street
        varchar zip
        varchar city
    }
    password_resets { int id PK  int user_id FK  char token_hash UK  datetime expires_at  datetime used_at }
    categories { smallint id PK  varchar slug UK  varchar name }
    products {
        int id PK
        smallint category_id FK
        varchar sku UK
        varchar name
        varchar slug UK
        varchar image
        varchar image_alt
        tinyint active
    }
    product_variants { int id PK  int product_id FK  varchar sku UK  varchar label  int price_cents  int stock "UNSIGNED" }
    carts { int id PK  int user_id FK,UK }
    cart_items { int id PK  int cart_id FK  int variant_id FK  tinyint quantity "1-99" }
    coupons { int id PK  varchar code UK  tinyint percent  int min_subtotal_cents  datetime valid_until  tinyint active }
    orders {
        int id PK
        varchar order_number UK
        int user_id FK
        char checkout_token "UK mit user_id"
        enum status
        int goods_cents
        int item_discount_cents
        int subtotal_cents
        int coupon_discount_cents
        int shipping_cents
        int total_cents
        datetime cancelled_at
        tinyint stock_restored
    }
    order_items {
        int id PK
        int order_id FK
        int variant_id FK
        varchar product_name "Snapshot"
        varchar variant_label "Snapshot"
        int unit_price_cents "Snapshot"
        tinyint quantity
        tinyint discount_percent
        int final_cents
    }
    coupon_redemptions { int id PK  int coupon_id FK  int user_id FK  int order_id FK }
    returns { int id PK  int order_item_id FK  tinyint quantity  enum status  char request_token UK  tinyint restocked  int refund_cents }
    event_log { bigint id PK  int actor_user_id FK  varchar action  varchar entity_type  int entity_id  text detail }
    newsletter_subscribers { int id PK  varchar email UK }
    wishlist_items { int user_id PK,FK  int product_id PK,FK }
    loyalty_points { int id PK  int user_id FK  int points  enum reason  varchar reference }
    online_sessions { char session_hash PK  int user_id FK  datetime last_seen }
```

## Wichtige Schlüssel und Regeln

| Regel | Umsetzung in der DB |
|---|---|
| E-Mail eindeutig (A05) | `UNIQUE uq_users_email` |
| Gutschein einmal je Kunde (A22) | `UNIQUE uq_coupon_user (coupon_id, user_id)` |
| Keine Doppelbestellung (A25) | `UNIQUE uq_orders_checkout (user_id, checkout_token)` |
| Bestand nie negativ (A24) | `stock INT UNSIGNED` + `UPDATE … WHERE stock >= ?` in der Transaktion |
| Menge 1–99 (A16) | `CHECK (quantity BETWEEN 1 AND 99)` in `cart_items` |
| Retoure nicht doppelt (A32a) | `UNIQUE uq_returns_token`, Flag `restocked` |
| Storno nur einmal zurückbuchen (A32) | Flag `stock_restored`, bedingtes UPDATE |
| Treuepunkte einmalig (Bonus) | `UNIQUE uq_points_once (user_id, reason, reference)` |
| Reset-Token nicht im Klartext (A08) | nur `token_hash` (SHA-256) gespeichert |
