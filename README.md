# Magento Installation -- Part 1

## 1. Clone the Docker Magento project

Clone Mark Shust's Docker Magento repository:

``` bash
git clone https://github.com/markshust/docker-magento.git
```

This provides the Docker-based development environment.

## 2. Generate Adobe Marketplace credentials

1.  Created an account on Adobe Commerce Marketplace.
2.  Generated a pair of access keys:
    -   Public Key
    -   Private Key

These credentials allow Composer to download Magento packages.

## 3. Automated Magento project setup

Executed the automated installation command:

``` bash
curl -s https://raw.githubusercontent.com/markshust/docker-magento/master/lib/onelinesetup | bash -s -- magento.test community 2.4.9
```

Entered the Adobe Marketplace credentials when prompted:

-   Username: Public Key
-   Password: Private Key

## 4. Composer dependency installation (dependency manager)

Attempted to install dependencies:

``` bash
bin/composer install
```

### Problem: Composer security advisory blocking

Composer blocked the installation of `predis/predis` because of security
advisories.

An initial attempt using:

``` bash
COMPOSER_POLICY_ADVISORIES_BLOCK=0 bin/composer install
```

did not resolve the issue.

### Solution

Executed:

``` bash
bin/composer install --no-security-blocking
```

Composer successfully completed dependency installation.


## 5. Magento application installation

Executed:

``` bash
bin/setup
```

This automated script performed the remaining installation tasks:

-   Started Docker services.
-   Installed Magento and configured the database.
-   Deployed static content.
-   Configured the local domain and SSL.
-   Installed Magento cron.
-   Enabled developer mode.
-   Configured permissions and flushed the cache.

## 6. Installation verification

Verified Magento CLI:

``` bash
bin/magento --version
```

Result:

``` text
Magento CLI 2.4.9
```

Checked the Docker containers and confirmed that the services were
running.

Tested the Magento website from Ubuntu:

``` bash
curl -Ik https://magento.test
```

Result:

``` text
HTTP/2 200
```


## 2. Custom Mindzer Modules

Installed two custom modules:

- `Mindzer_EcoRating`
- `Mindzer_GiftMessagePlus`

**Problems encountered:**

- Initially copied the modules into the wrong directory (`app/code`).
- Corrected their location to `src/app/code/Mindzer/`.
- Enabled both modules.
  bin/magento module:enable Mindzer_EcoRating  Mindzer_GiftMessagePlus
- Ran Magento upgrade and dependency injection compilation.
bin/clinotty bin/magento setup:upgrade
bin/clinotty bin/magento setup:di:compile
bin/clinotty bin/magento cache:flush

**Result:** Both modules were successfully registered and enabled.

## 3. Hyvä Installation

Installed Hyvä through Composer.

**Steps performed:**

- Obtained Hyvä repository credentials.
- Configured the private Composer repository.
- Installed `hyva-themes/magento2-default-theme`.
- Enabled `Hyva_Theme`.
- Ran `setup:upgrade`.
- Ran `setup:di:compile`.
- Selected **Hyvä Default** in Magento Admin.

## 4. Tailwind CSS Configuration


### Problem 1: Hyvä Build Helper Couldn't Find the Theme

`bin/hyva-build` searched:

```text
src/app/design/frontend/
```

However, Composer installed the theme under:

```text
vendor/hyva-themes/magento2-default-theme/
```

**Solution:** Located the actual installation directory and ran the build manually.
bin/clinotty npm --prefix vendor/hyva-themes/magento2-default-theme/web/tailwind run build

### Problem 2: Missing npm Dependencies

The Tailwind directory did not contain `node_modules`.

**Solution:** Installed dependencies using:

```bash
bin/clinotty npm --prefix vendor/hyva-themes/magento2-default-theme/web/tailwind ci
```

## 5. Hyvä Layout Compatibility

### Root Cause Identified and Fixed

**Problem:** The storefront displayed incorrectly, with incompatible Magento default layout elements appearing alongside the Hyvä layout.

Investigation revealed the following module statuses:

| Module | Initial Status |
|---|---|
| `Hyva_Theme` | Enabled |
| `Hyva_BaseLayoutReset` | Disabled |
| `Hyva_CompatModuleFallback` | Disabled |

**Solution:** Enabled both disabled modules:

```bash
bin/magento module:enable Hyva_BaseLayoutReset Hyva_CompatModuleFallback
```

Completed the required Magento upgrade, dependency injection compilation, and cache-clearing steps.

## 6. Creating a Custom Hyvä Child Theme

### Goal



Instead, created a child theme that inherits from `Hyva/default`.

### Steps Performed

**1. Created the child theme directory:**

```text
src/app/design/frontend/Local/hyva/
```

**2. Created the required theme files:**

- `registration.php`
- `theme.xml`

Configured the parent theme as `Hyva/default` and set the theme title to `Local Hyvä`.

**3. Copied the Tailwind files**

Initially, copying files from `src/vendor/...` on the host failed because `vendor/` exists only inside the Docker container.

**Solution:** Executed the copy operation inside the container using:

```bash
bin/clinotty cp -r
```

**4. Installed npm dependencies and built Tailwind CSS**

Installed the required dependencies and generated the CSS inside the child theme.

Generated file:

```text
web/css/styles.css
```

**Result:** Generated CSS file was approximately 49 KB.

**5. Registered the child theme**

Ran:

```bash
bin/magento setup:upgrade
```

Magento successfully registered the theme:

| Property | Value |
|---|---|
| Theme | `Local/hyva` |
| Theme ID | 5 |
| Parent Theme ID | 4 |

**6. Applied the child theme**

- Opened Magento Admin.
- Navigated to the Default Store View configuration.
- Selected **Local Hyvä** as the active theme.

### Verification

Verified that the storefront successfully loads the child theme's generated CSS:

```text
frontend/Local/hyva/en_US/css/styles.css
```



## Part2 

so first i did is found the page shows the error 
https://magento.test/checkout/cart/
1 exception(s):
Exception #0 (ReflectionException): Class "Mindzer\GiftMessagePlus\Model\GiftConfig" does not exist

the class in the file is named Config, but something is asking Magento for GiftConfig

the i Find everything that references GiftConfig

grep -rn "GiftConfig" src/app/code/Mindzer/GiftMessagePlus

which showed
 src/app/code/Mindzer/GiftMessagePlus/etc/di.xml:9:   
          <argument name="config" xsi:type="object">Mindzer\GiftMessagePlus\Model\GiftConfig</argument>

so i changed this to 
<argument name="config" xsi:type="object">Mindzer\GiftMessagePlus\Model\Config</argument>


then i cleared the generated code and rebuild 

bin/clinotty rm -rf generated/code generated/metadata
bin/magento setup:di:compile
bin/magento cache:flush

then to find other problems 

bin/clinotty grep -i "mindzer\|giftmessage" var/log/system.log


 main.INFO: Broken reference: the 'mindzer.gift.form' element cannot be added as child to 'product.info.gift.options', because the latter doesn't exist [] []

 Step 1: Find the layout file that uses it


grep -rn "product.info.gift.options" src/app/code/Mindzer/GiftMessagePlus

then i List the real containers on the Hyvä product page
bin/clinotty grep -rn "product.info" vendor/hyva-themes/magento2-default-theme/Magento_Catalog/layout/catalog_product_view.xml

The list gives us the replacement container. Line 160 shows <container name="product.info.additional" />, an empty container on the Hyvä product page, meant for extra content

so i changed "product.info.gift.options" to "product.info.additional" and flush the cache bin/magento cache:flush 

after that i was able to see the form but The gift message and gift wrap choice never appeared in the cart.

so i Added a fresh item with a message and checked quote_item, which was still empty. In the browser console, document.querySelector('#mindzer_gift_message').form showed the fields were attached to product_addtocart_form, so the browser was sending them. That left the server side. then in  ItemProcessorPlugin.php
 then listed the methods in core Processor.php and found prepare(), not prepareItem() and  Processor.php doesnt has a prepareItem() method 

The plugin's afterPrepareItem hooks a method that doesn't exist(PrepareItem), so Magento never calls it. The message and wrap choice are never copied from the request to the cart item, and the database columns stay NULL and 0. Magento gives no error for this, which is why it went unnoticed.

The fix is to rename the plugin method to afterPrepare.

then delete the generated files and rebuild 
bin/clinotty rm -rf generated/code generated/metadata
bin/magento setup:di:compile
bin/magento cache:flush

## part 3 : 
i created a category and added some product inside it and went the category page to measure the time through network in browser and it take around 4-6 second to load the page  

i started looking at files then found that 
Mindzer/EcoRating/view/frontend/layout/catalog_category_view.xml, line 9. A single cacheable="false"
this make the page uncachble so i make it chachable but that has no effect till now so i searched for other problems 


then i noticed in the  src/app/code/Mindzer/EcoRating/Block/CategoryEcoPanel.php

getRatings() gets all product IDs in the category, then calls productRepository->getById() for each one. That is a full product load per product, with EAV, stock, media and so on. It also ignores pagination, so the panel lists every product in the category,

The only change i made  is that the products come back loaded from a single query instead of one getById() call each.

now the load time is milliseconds 

## part 4 :

so to add a feature i needed to create a module so i created a folder FrequentlyBoughtTogether 
that the module will be inside 

Luma is Magento's default storefront theme. Hyvä replaces Luma's entire frontend layer while keeping Magento's backend, layout system and business logic unchanged. The differences below shaped how the Frequently Bought Together block was built.
JavaScript

Luma's frontend is built on RequireJS, which loads JavaScript modules asynchronously, together with jQuery, jQuery UI widgets, KnockoutJS and Magento's UI component framework. This stack is powerful but heavy and complex to extend. Hyvä removes all of it and uses only Alpine.js, a lightweight library for adding reactive behaviour directly in the HTML. Interactive features on a Hyvä store are therefore written as small Alpine components instead of jQuery widgets or Knockout view models.

Styling

Luma is styled with LESS stylesheets that Magento compiles during static content deployment. Hyvä uses Tailwind CSS, a utility-first framework where styling is applied through class names directly in the templates. The CSS is compiled by the theme's own npm build, which scans the templates and removes any class that isn't used. The result is a much smaller stylesheet. It also means every module's templates must be included in that scan, or their styles will be missing.

Performance

Luma loads a large amount of JavaScript through many separate requests, which slows page rendering, especially on mobile. Hyvä ships a very small amount of JavaScript and CSS. That gives significantly faster page loads and better Core Web Vitals scores, the main reason merchants move to it.

Impact on this solution

Behaviour: an Alpine.js component instead of a jQuery or Knockout widget.
Styling: Tailwind classes instead of LESS.
Data: a view model instead of a custom Block class.
Mini cart refresh: Hyvä's reload-customer-section-data event instead of Luma's customer-data.js.
Placement: the layout targets a container that exists in Hyvä.
Backend: Magento's core add-to-cart controller is reused unchanged, since the backend is the same in both themes.

part 5 :

How the supplier products API is handled

Settings. The API URL, token and private key are set in the admin under Stores > Configuration > Mindzer > Supplier Products

The module sends GET /v1/products with the token and private key in the Token and Private-Key headers.
The products are never saved to the Magento catalog. They're stored only in a dedicated cache
The block sits at the bottom of every product page and is built with Hyvä and Tailwind. It shows each product's name and current price.

A command-line tool, bin/magento mindzer:supplier-products:fetch, shows the raw API response (with --raw) so i dont need the make assumption about the data 