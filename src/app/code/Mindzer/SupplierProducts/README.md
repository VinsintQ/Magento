# Mindzer_SupplierProducts

Shows the main supplier's product list (name + price) on every product view page.
Products are read from the supplier API and cached; they are **not** imported into the Magento catalog.

## Install

Copy this folder to `src/app/code/Mindzer/SupplierProducts`, then:

```bash
bin/clinotty bin/magento module:enable Mindzer_SupplierProducts
bin/clinotty bin/magento setup:upgrade
bin/clinotty bin/magento cache:enable mindzer_supplier_products
bin/clinotty bin/magento cache:flush
```

## Configure

**Stores > Configuration > Mindzer > Supplier Products**

| Setting | Default |
|---|---|
| Enabled | Yes |
| API URL | `https://supplier-api.mindzerdev.click/v1/products` |
| Token | *(empty: enter it here; stored encrypted)* |
| Private Key | *(empty: enter it here; stored encrypted)* |
| Token / Private Key header names | `Token` / `Private-Key` |
| Request timeout | 10 s |
| Cache lifetime | 900 s |
| Block title (store view) | Products from our supplier |

Or from the CLI (the values are encrypted because the fields use the Encrypted backend model):

```bash
bin/clinotty bin/magento config:set mindzer_supplier_products/api/token "<token>"
bin/clinotty bin/magento config:set mindzer_supplier_products/api/private_key "<private key>"
```

Saving the section in the admin clears the cached products and the product pages that show them.

## Check it works

```bash
# Raw JSON of the first page, exactly as the supplier sends it
bin/clinotty bin/magento mindzer:supplier-products:fetch --raw

# Fetch everything, refresh the cache, print a table of what the storefront will show
bin/clinotty bin/magento mindzer:supplier-products:fetch
```

Then open any product page: the block is at the bottom of the main content.
Problems are logged to `var/log/mindzer_supplier_products.log`.

Hyvä: the template uses standard Tailwind classes. If any look unstyled, rebuild the child
theme's CSS (`npm run build` in `app/design/frontend/Local/hyva/web/tailwind`).

## Tests

`Test/Unit/Model/Api/ResponseParserTest.php` covers the response shapes, price formats and pagination:

```bash
bin/clinotty vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/Mindzer/SupplierProducts/Test/Unit
```
