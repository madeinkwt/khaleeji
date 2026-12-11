# Khaleeji mobile API (v1)

Base URL: `{APP_URL}/api/v1` (currently `https://water.nrunited.com/api/v1`)

- Send `Accept-Language: ar` or `en` (default Arabic). All text in responses follows it.
- After login send `Authorization: Bearer <token>`.
- Money is in KWD with 3 decimals. Errors are JSON: `{"message": "...", "errors": {...}}` (422), `401` when the token is missing or revoked.

## Login (OTP)
| Method | Path | Body | Returns |
|---|---|---|---|
| POST | /auth/send-code | `phone` (8-digit Kuwaiti mobile), `channel` (`whatsapp` or `sms`, optional) | `phone`, `channel`, `demo`, `code_length`, `resend_after` (seconds), `expires_in`. 422 if the Kapso sandbox session is not active, 429 when resend is on cooldown or the number is rate limited (`retry_after` seconds), 503 if the message could not be sent |
| POST | /auth/verify | `phone`, `code`, `device_name` | `token`, `user`. 422 when the code is wrong, expired, or out of attempts |
| POST | /auth/logout | | revokes this token |
| GET / PATCH | /me | `name`, `email`, `locale` | user (wallet balance, points) |

`GET /config` lists the offered channels in `otp_channels` (first is the default) and the active mode in `otp_provider` (`demo`, `kapso`, or `meta`) and `otp_demo`. It also returns `otp_length` and `otp_resend_after`. While `otp_demo` is true the code is always 1234. With `otp_provider=kapso`, WhatsApp codes are a random 4 to 6 digit code (`OTP_LENGTH`, default 4), sent as bilingual plain text.

## Catalogue (no login needed)
GET /config, /home, /products?category=slug&mosque=1, /products/{id}, /areas, /mosques?area_id=&q=, /faq, /notifications, /terms, /packages, /coupon-books

`GET /config` also returns `support_email`.

`GET /home` returns `banners` (every active banner, in sort order), `categories`, `featured`, `offers` (named bundles with `items` of `product_id`, `qty` and `product`), `packages` (each with `compare_total` and `save_percent`), and `contact` (`phone`, `whatsapp`, `email`). Send a bearer token to also receive `wallet` (`balance`, `points`), `recent_orders` and `unread_notifications`. `save_percent` is the whole percent saved versus buying the package's deliveries separately, or `null` when the package does not cost less.

`GET /notifications` lists active promo notifications (`id`, `title`, `body`, `link`, `read`, `created_at`) and `unread` (0 until you are logged in). `GET /terms` returns `{title, body}` in the request language. The body is empty until an admin writes it.

## Notifications and reorder (login required)
| Method | Path | Returns |
|---|---|---|
| POST | /notifications/read-all | `{unread: 0}` after every current promo is marked read |
| POST | /notifications/{id}/read | `{unread}` after that promo is marked read |
| POST | /orders/{number}/reorder | `{added, items:[{product_id, qty, product}]}` — add these to the cart on the phone. 422 when none of the products can be ordered |

## Addresses and mosques
GET/POST /addresses, PUT/DELETE /addresses/{id}
Body: `type` (house, apartment, office), `area_id`, `block`, `street`, `building`, optional `avenue`, `floor`, `apartment`, `label`, `notes`, `is_default`.
POST /mosque-requests: `mosque_name`, `area_id`, optional `block`, `street`, `notes`.

## Cart and orders
The cart lives on the phone. Send it with every quote and order:
```json
{"items":[{"product_id":1,"qty":3}],"destination":"home","address_id":2,"payment_method":"knet","use_points":true,"notes":""}
```
- POST /cart/quote gives lines, delivery fee, redeemable points, discount and total.
- POST /orders places the order. It returns `order` and `payment_url`. `payment_url` is null when the order was paid from the wallet.
- GET /orders, GET /orders/{number}

For a mosque order, use `destination: "mosque"` with `mosque_id`. Only mosque-eligible products are kept.

## Wallet, points, packages, coupons
- GET /wallet (balance and transactions). POST /wallet/topup with `amount` (at least 1) and `payment_method` (knet, card or apple_pay) returns `payment_url`.
- GET /points
- POST /packages/{id}/subscribe with `destination`, `address_id` or `mosque_id`, `payment_method` and `auto_renew`.
- GET /subscriptions. POST /subscriptions/{id}/toggle-renew.
- GET /coupons lists my coupons. POST /coupon-books/{id}/buy takes `payment_method`.
- POST /coupons/redeem takes `code`, for a paper coupon. POST /coupons/{id}/use takes `qty` and `address_id`.

## Online payments
Every endpoint that takes `payment_method` (knet, card or apple_pay) returns a `payment_url`. Open it in a web view. When the payment ends, the page goes to `/pay/app/{uuid}/done`. Close the web view at that point and reload the order, wallet or subscription. Paying with `wallet` finishes straight away.
