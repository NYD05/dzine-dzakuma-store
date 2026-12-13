# Dzine Dzakuma
Deploy this private repository as one Railway web service. Mount a persistent volume at /data and generate a Railway domain. Redeploy after assigning the domain. Keep checkout closed while configuring the store. The six listings start visible on Railway with zero inventory. Use the owner’s verified registration email with php admin.php in the container to grant staff access. Set real stock in Studio.

In Railway service variables set DZINE_PAYSTACK_SECRET to the Dzine Live Secret Key. Leave DZINE_WEBHOOK_SECRET unset for X-Paystack-Signature verification with the live key. Only set DZINE_WEBHOOK_SECRET when Paystack sends timestamped Paystack-Signature headers and supplies a dedicated whsec_ signing secret. Register https://YOUR-DOMAIN/index.php?p=webhook with Paystack. Check the HTTPS storefront and run php readiness.php as www-data. Confirm the merchant, delivery terms and stock before setting DZINE_CHECKOUT=open. Remove this flag to stop new payments. Existing payment links can still settle. Back up the volume privately.

Run php checks.php for isolated tests. No customer records or secrets belong in Git.
