# NEXTMARKET — Dokumentasi Arsitektur, ERD & Keamanan Sistem

## 1. Tinjauan Arsitektur Modular CodeIgniter 4

`NEXTMARKET` dibangun menggunakan arsitektur berlapis di atas **CodeIgniter 4.7 + MySQL 8.0 + Bootstrap 5.3**:

1. **Middleware & Security Layer (`app/Filters/`)**:
   - `CSRF` Global Filter aktif (`session`-based CSRF protection; dikecualikan hanya pada `/api/webhook/*` yang diverifikasi dengan tanda tangan kriptografi SHA-512).
   - `InvalidChars` & `SecureHeaders` aktif secara global.
   - `AuthFilter`: Memastikan sesi pengguna valid dan status akun `active`.
   - `RoleFilter`: Menegakkan RBAC ketat (`admin`, `seller`, `buyer`).
   - `ThrottleFilter`: Membatasi laju request (rate limiting) pada endpoint autentikasi & API publik.

2. **Domain Service Layer (`app/Libraries/`)**:
   - `CheckoutService`: Menjalankan transaksi multi-seller atomik (`$db->transException(true)->transStart()`), validasi ulang harga produk/variasi/flash sale di backend, penguncian baris stok (`SELECT ... FOR UPDATE`), pemecahan `orders` menjadi `sub_orders` per toko, dan pencatatan `order_items`, `shipments`, `voucher_usages`, serta `payments`.
   - `MidtransService`: Pembuatan token Snap Midtrans Sandbox serta verifikasi signature webhook `SHA512(order_id + status_code + gross_amount + ServerKey)`. Menyediakan Simulator Sandbox Development berlabel jelas saat kredensial belum diisi.
   - `FinancialLedgerService`: Mesin keuangan ber-idempotency key (`UNIQUE(idempotency_key)`):
     - `holdEscrowOnPayment()`: Menahan dana bersih penjual di `held_balance` (Escrow), tidak langsung dicairkan saat pembayaran lunas.
     - `releaseEscrowOnCompletion()`: Melepas dana dari `held_balance` ke `available_balance` setelah pesanan selesai, serta mencatat pendapatan komisi marketplace pada `marketplace_commissions` dan `ledger_transactions`.
     - `refundEscrow()`: Membalikkan dana Escrow jika pengajuan refund disetujui.
     - `requestWithdrawal()` & `processWithdrawal()`: Mengelola penarikan saldo tersedia seller hingga pencairan terverifikasi oleh Admin.
   - `ShippingService`: Kalkulasi ongkos kirim berbasis berat & zona kota Indonesia (mendukung API RajaOngkir maupun Simulator Ongkir Development berlabel jelas) serta riwayat tracking paket JSON.
   - `VoucherService`: Validasi kode voucher marketplace & toko di backend (persentase, nominal, gratis ongkir, minimum belanja, maksimum potongan, kuota total, batas pemakaian per pengguna).
   - `UploadService`: Validasi MIME file di sisi server (`finfo`), pembatasan ukuran file, dan penamaan acak kriptografis.
   - `NotificationService` & `AuditService`: Pencatatan notifikasi in-app + pengiriman email / outbox log serta rekam jejak keamanan `audit_logs`.

---

## 2. Daftar 39 Tabel Database MySQL (`nextmarket_db`)

1. `roles`
2. `users`
3. `user_addresses`
4. `seller_stores`
5. `store_documents`
6. `categories`
7. `products`
8. `product_images`
9. `product_variants`
10. `product_stocks`
11. `carts`
12. `cart_items`
13. `wishlists`
14. `wishlist_items`
15. `orders`
16. `order_items`
17. `sub_orders`
18. `payments`
19. `payment_logs`
20. `shipments`
21. `vouchers`
22. `voucher_usages`
23. `reviews`
24. `review_images`
25. `conversations`
26. `messages`
27. `notifications`
28. `banners`
29. `flash_sales`
30. `flash_sale_products`
31. `refunds`
32. `complaints`
33. `seller_balances`
34. `seller_withdrawals`
35. `marketplace_commissions`
36. `ledger_transactions`
37. `settings`
38. `audit_logs`
39. `search_histories`
