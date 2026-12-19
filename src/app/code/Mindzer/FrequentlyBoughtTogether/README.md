# Mindzer_FrequentlyBoughtTogether (Part 4)

A "Frequently Bought Together" block for the Hyvä product page. It shows the current product
plus up to 3 of its **Related Products**, shows a combined total that updates as soon as a box
is ticked or unticked, adds everything ticked to the cart with one button, and refreshes the
mini cart without reloading the page.

## Requirements, and how each is met

| Requirement | Implementation |
|---|---|
| Up to 3 products from Related Products | `ViewModel\FrequentlyBoughtTogether::getItems()` reads `$product->getRelatedProductCollection()` in admin position order. It keeps only enabled, visible, salable simple or virtual products with no required options, and stops at 3 (admin setting, clamped to 1–3). |
| Combined total updates instantly | An Alpine.js getter `total = main price × qty + sum of ticked prices`. It reacts to the checkboxes, to the main product's qty box, and to Hyvä's `update-prices-{id}` event (configurable or custom-option price changes). It is formatted with `hyva.formatPrice()`. The server prints the initial total, so the right number shows before Alpine loads. |
| One button adds main and ticked products | One `fetch` POST to the product form's own action (`checkout/cart/add`), sending the main product form's `FormData` (qty, `super_attribute[]`, `options[]`…) plus `related_product=12,34`. The core `Cart\Add` controller already supports `related_product`: it is what Luma's related-products checkboxes use. **No custom controller is needed.** |
| Mini cart updates without reload | After a successful add, `reload-customer-section-data` is dispatched. Hyvä re-fetches the private customer sections, and the header cart counter and cart drawer re-render. `toggle-cart` then opens the drawer. |

## How Hyvä differs from Luma, and how that shaped the solution

| | Luma | Hyvä |
|---|---|---|
| JS stack | RequireJS, jQuery and jQuery UI widgets, KnockoutJS, UI components, `x-magento-init` / `data-mage-init` | Alpine.js only. No RequireJS, no jQuery, no Knockout; Luma's JS is removed. |
| CSS | LESS, compiled by Magento's static content pipeline | Tailwind CSS, compiled by the theme's npm build. Unused classes are purged. |
| Where frontend logic lives | Separate JS modules in `view/frontend/web/js`, loaded asynchronously and often extended by mixins | Small Alpine components written inline in the `.phtml` template, next to the markup they control |
| Server side for templates | Often a custom Block class per feature | Generic `Template` block, with data from **view models** via `$viewModels->require()` |
| Private content (cart, customer) | `Magento_Customer/js/customer-data`; the mini cart is a Knockout UI component bound to the `cart` section | Hyvä's own section loader. Components listen to `private-content-loaded`; you trigger a refresh with `reload-customer-section-data`. |
| Layout | Full Luma container and block tree | Same layout XML system, but many Luma containers and blocks are removed or renamed. (This broke GiftMessagePlus in Part 2: `product.info.gift.options` doesn't exist in Hyvä.) |
| Third-party modules | Work out of the box | Luma frontend code needs a Hyvä compatibility module or a rewrite |

What this changed in the build:

1. **No JS widget, no RequireJS, no mixins.** In Luma I would have written a jQuery widget or
   Knockout component in `web/js`, wired it with `x-magento-init`, and called
   `customerData.reload(['cart'])`. None of those exist in Hyvä. The whole frontend is one Alpine
   component in the template, using plain `fetch` and browser events.
2. **The mini cart is refreshed through Hyvä's event**, not through `customer-data.js`. The block
   doesn't need to know anything about the header: it fires `reload-customer-section-data`, and
   every component that shows cart data updates itself.
3. **View model, not a Block class.** All data loading lives in an `ArgumentInterface` view model
   that the template requires through Hyvä's `$viewModels` registry. Because the view model
   implements `IdentityInterface`, Hyvä adds the related products' cache tags to the product page.
   A price or stock change on a bundled product therefore clears the cached page as well.
4. **Tailwind instead of LESS.** Styling is done with utility classes plus Hyvä's `card` and
   `btn btn-primary` components, so the block matches the theme and needs no stylesheet. Tailwind
   purges classes it hasn't seen, so the module registers itself with Hyvä (observer on
   `hyva_config_generate_before`) and ships `view/frontend/tailwind/` files. That way the
   theme's build scans its templates.
5. **CSP-ready Alpine.** Magento 2.4.7+ ships a Content Security Policy, and Hyvä supports
   Alpine's CSP build. The component is registered with `Alpine.data()`. Attribute
   expressions are only property names or method names (no inline JS, no `x-model`). Server
   data comes in through a `data-config` attribute, and the script is registered with
   `$hyvaCsp->registerInlineScript()`.
6. **The backend was reused, not rebuilt.** Luma and Hyvä both post to the same
   `checkout/cart/add` controller. Only the frontend differs. The JSON contract (`backUrl` means
   redirect) is handled the same way Luma's `catalog-add-to-cart.js` handles it.

## Design decisions and limits

- **Only simple or virtual related products without required options are offered.** The core
  `related_product` parameter adds each id with qty 1 and no options, so a configurable T-shirt
  can't be added that way. Filtering them out is better than showing a box that fails.
- **The main product can be any type.** Its data comes from the real product form, so a chosen
  size or colour is included. If options are missing, the browser's validation on that form is
  triggered and the block shows "Please choose the options…".
- **The block is placed outside the add-to-cart form**, so its checkboxes never change what the
  normal "Add to Cart" button posts.
- **Errors:** if Magento rejects the add, it stores the error in the session and returns
  `backUrl`. The page then goes to that URL and shows Magento's own message, the same as on
  Luma. A network error or non-JSON reply (e.g. an expired form key) shows an inline error.
- If the store is set to *"After Adding a Product Redirect to Shopping Cart = Yes"*, the shopper
  is sent to the cart. That is expected and follows the store setting.

## Files

```
Mindzer/FrequentlyBoughtTogether/
├── registration.php, composer.json
├── etc/module.xml                     depends on Catalog, Checkout, Hyva_Theme
├── etc/config.xml                     defaults: enabled, 3 items
├── etc/adminhtml/system.xml           Stores > Config > Catalog > Catalog > Frequently Bought Together
├── etc/frontend/events.xml            hyva_config_generate_before
├── Observer/RegisterModuleForHyvaConfig.php
├── Model/Config.php
├── ViewModel/FrequentlyBoughtTogether.php
├── i18n/en_US.csv
└── view/frontend/
    ├── layout/catalog_product_view.xml
    ├── templates/product/frequently-bought-together.phtml
    └── tailwind/tailwind.config.js (TW v3) + tailwind-source.css (TW v4)
```

## Install

Copy the folder to `src/app/code/Mindzer/FrequentlyBoughtTogether`, then:

```bash
bin/clinotty bin/magento module:enable Mindzer_FrequentlyBoughtTogether
bin/clinotty bin/magento setup:upgrade
bin/clinotty bin/magento hyva:config:generate      # adds the module to app/etc/hyva-themes.json
# rebuild the child theme's Tailwind CSS (Local/hyva)
cd src/app/design/frontend/Local/hyva/web/tailwind && npm run build-prod
bin/clinotty bin/magento cache:flush
```

If the block shows but looks unstyled, the Tailwind build didn't scan the module. Check that
`app/etc/hyva-themes.json` lists `app/code/Mindzer/FrequentlyBoughtTogether`. As a fallback, add
`'../../../../../../../app/code/Mindzer/**/*.phtml'` to the child theme's Tailwind content paths.

## Test plan

1. Admin: open a simple product, go to **Related Products, Up-Sells, and Cross-Sells → Add
   Related Products**, and add 4–5 simple products. Make one of them out of stock and one of them
   a configurable product.
2. Storefront: the block shows the main product plus 3 related products. The out-of-stock and
   configurable products are skipped. The order follows the admin positions.
3. Untick and tick boxes: the total and the button label ("Add all 4 to Cart" → "Add to Cart")
   change at once. Change the main qty to 2: the total changes.
4. Click the button: one `POST checkout/cart/add` request appears in DevTools with
   `related_product=…`. The page does not reload, the header counter changes, and the cart drawer
   opens with all items.
5. On a configurable main product, click the button without choosing options: the browser points
   at the missing option. Choose options: the total follows the option price, and the add works.
6. Disable the feature in config: the block disappears.
