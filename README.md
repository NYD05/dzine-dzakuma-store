# Dzine Dzakuma
Deploy this private repository as one Railway web service. Mount a persistent volume at /data and generate a Railway domain. Redeploy after assigning the domain. Keep checkout closed while configuring the store. The listings start visible on Railway with zero inventory. Use the owner’s verified registration email with php admin.php in the container to grant staff access. Set real stock in Studio.

In Railway service variables set DZINE_PAYSTACK_SECRET to the Dzine Live Secret Key. Leave DZINE_WEBHOOK_SECRET unset for X-Paystack-Signature verification with the live key. Only set DZINE_WEBHOOK_SECRET when Paystack sends timestamped Paystack-Signature headers and supplies a dedicated whsec_ signing secret. Register https://YOUR-DOMAIN/index.php?p=webhook with Paystack. Check the HTTPS storefront and run php readiness.php as www-data. Confirm the merchant, delivery terms and stock before setting DZINE_CHECKOUT=open. Remove this flag to stop new payments. Existing payment links can still settle. Back up the volume privately.

Run php checks.php for isolated tests. php uploadcheck.php tests photo conversion during the Docker build. No customer records or secrets belong in Git.

## Studio access
The production service is deployed with Railway CLI. A Git push alone does not publish it.
Registration always creates a customer. For a private one-use invitation, set DZINE_INVITE to the lowercase email, Unix expiry and SHA-256 digest of a random 32-byte invitation separated by | characters. Separate several invitations with semicolons. Never store the invitation itself in Git. Sign in, open /?p=claim, confirm the password and invitation, and link a time-based authenticator. Future staff logins require a fresh code. Inspect account ownership before using the private CLI tools. php access.php disable EMAIL revokes access. After identity checks php access.php reset-factor EMAIL removes the old device and invalidates sessions. For lost credentials disable access until a safe recovery is arranged.
Studio > Add product or Edit > Upload a product photo. Upload first, then complete the form and save. Files use the persistent volume. Back up media, database and auth.key separately in secure storage. maintenance.php keeps up to 14 daily database snapshots on the same volume.
Customers can opt in under Account security. Password recovery uses a linked authenticator. Email delivery is not enabled.

## AI declaration

I used ChatGPT/Codex and Claude to help develop Dzine Dzakuma. My contribution is described in two parts.

- **Original store code:** I estimate that I independently wrote about 80% of the original store code, which came from my earlier e-commerce labs, with about 20% AI assistance. 
- **AI-generated files:** The main store files (`actions.php`, `app.php`, `views.php`, `public/index.php`, `store.css` and `store.js`) average about 33% AI-assisted and 67% independent. The figure for all 19 files is given below the table.

I used AI to debug PHP and checkout errors, adapt pages for mobile screens, add button feedback and work on the catalogue.




### Table 18. Estimated contributions by source file

| Files | Independent | AI |
| --- | ---: | ---: |
| `actions.php` | 60% | 40% |
| `app.php`, `views.php`, `public/assets/store.css` | 65% | 35% |
| `public/index.php`, `public/assets/store.js` | 80% | 20% |
| `config.php`, `public/collection/looks.css` | 85% | 15% |
| `admin.php`, `Dockerfile` | 90% | 10% |
| `payments.php`, `readiness.php`, `checks.php`, `start.sh` | 95% | 5% |
| `security.php`, `account.php`, `access.php`, `maintenance.php`, `uploadcheck.php` | 100% | 0% |

The opening comments in these 19 files give rough estimates. For this snapshot I weighted each file by its nonblank lines after removing the contribution header (1,460 lines in total). The result is approximately 19.2% AI-assisted and 80.8% independent. This calculation summarises the estimates. Some files record student requirements or testing feedback where independent coding cannot be traced separately.


