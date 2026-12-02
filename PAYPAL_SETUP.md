# PayPal Checkout setup

PayPal checkout is disabled until API credentials are present in the server environment. Create a REST app in the PayPal Developer Dashboard and configure:

```dotenv
PAYPAL_MODE=sandbox
PAYPAL_CLIENT_ID=your-client-id
PAYPAL_CLIENT_SECRET=your-client-secret
PAYPAL_USD_VND_RATE=25000
PAYPAL_MIN_USD=50
```

Use sandbox credentials and test buyer accounts first. After testing, set `PAYPAL_MODE=live` and replace both credentials with the live app credentials. Keep the client secret on the server; never add it to frontend code or commit it to source control. Clear Laravel's cached configuration after changing environment values with `php artisan config:clear` (or rebuild the config cache).

The PayPal tab displays while unconfigured, but checkout remains disabled until both credentials are set. The conversion rate and $50 minimum can be changed through the environment variables above. A successful payer return is captured and verified by the server before the account balance is credited.
