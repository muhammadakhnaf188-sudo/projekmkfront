PASSGO FRONT OFFICE PACKAGE

Copy the frontoffice folder to the Laravel project's public folder. Copy files under integration/ to matching project paths; back up existing files first and merge only if your project contains separate changes.

Run MySQL and Laravel, then open http://127.0.0.1:8000/frontoffice/.
Demo login: username testing, password 12345678. This is front-end simulation only, not production authentication.

PAYMENT FLOW
1. Customer scans the supplied static QRIS and transfers the exact displayed amount.
2. Customer selects "Saya sudah transfer" to request verification. This does not confirm the money arrived.
3. Admin checks the bank/QRIS transaction and selects "Konfirmasi" on the order in the dashboard.
4. Frontoffice checks the order status and displays confirmation after the admin approves it. The bank does not notify this demo automatically.

The integration folder includes the payment-verification admin view (module.blade.php). No .env file or database credentials are included.

SMART BUDGET AND PHOTOS
The planner compares all active destinations. Estimates use ticket per person, one meal per person per day, and one souvenir per group; transport, lodging, and other costs are excluded. Figma photos are bundled under frontoffice/assets.

ORDER STATUS
Order statuses are selected from dropdowns. New orders cannot be marked paid directly; marking an order Dibayar/Lunas from Menunggu Verifikasi records a payment entry. Admin must verify funds before confirming.