# Practice 1
Alejandro Pérez Bueno
Dec 02, 2026

- [Overview](#overview)
  - [Deployment in XAMPP](#deployment-in-xampp)
  - [File structure](#file-structure)
- [1. Database design](#1-database-design)
  - [Database user](#database-user)
- [2. Store structure](#2-store-structure)
- [3. Shopping cart](#3-shopping-cart)
  - [SESSION or COOKIE](#session-or-cookie)
  - [How it works](#how-it-works)
- [4. Purchase process](#4-purchase-process)
  - [Tables and fields used](#tables-and-fields-used)
  - [Use of the POST method](#use-of-the-post-method)
  - [Programming logic for both
    options](#programming-logic-for-both-options)
  - [Registered customer](#registered-customer)
  - [Guest customer](#guest-customer)
  - [Result in the database](#result-in-the-database)
- [5. Administration panel](#5-administration-panel)
- [General comments](#general-comments)
- [Known limitations](#known-limitations)
- [Personal assessment](#personal-assessment)
- [External resources](#external-resources)
- [References](#references)



## Overview

The store I built is called Sport+. It is a small sports shop with
running, football, cycling and swimming products, same theme as the
loyalty program of CA 2. Everything is writen from scratch in PHP, HTML
and CSS (no framework, no template) and the data is saved in a MySQL
database (MariaDB in XAMPP). I did all the points from 1 to 5 so the
store also has an admin panel with the list of orders and the detail of
each one.

### Deployment in XAMPP

1.  Copy the `sportplus` folder into `htdocs` (`C:\xampp\htdocs` in
    Windows or `/opt/lampp/htdocs` in Linux).
2.  Start Apache and MySQL from the XAMPP control panel.
3.  Open phpMyAdmin and in *Import* select
    `sportplus/database/sportplus_store.sql`. This creates the database
    `sportplus_store` with all the tables and some sample data. It also
    creates the MySQL user that the store uses to connect.
4.  Open <http://localhost/sportplus/> in the browser.

> [!NOTE]
>
> The admin panel is in <http://localhost/sportplus/admin/> and you can
> log in with the user `admin` and the password `admin2026`.

### File structure

``` bash
sportplus/
    index.php              # home page with the categories
    category.php           # products of a category (?id=)
    product.php            # product page (?id=)
    cart.php               # cart contents
    cart_action.php        # add, update, remove and empty the cart (POST)
    checkout.php           # step 1, registered or guest and the form
    summary.php            # step 2, validation and summary
    place_order.php        # step 3, saves the order
    order_confirmed.php    # confirmation page
    config.php             # database user and admin credentials
    includes/              # bootstrap, functions, header and footer
    admin/                 # login, list of orders and order detail
    assets/css/style.css
    assets/img/            # images of the categories and products
    database/sportplus_store.sql
```



## 1. Database design

I started from the conceptual model of the module “Information
management” ([Alavedra i Martí and Rius Gavidia
2022](#ref-alavedra2022)) and simplifed it as the statement allows. The
store is only in one language, so the IDIOMA entity and the per-language
description tables were not needed. Each product belongs to a single
category so instead of the M-N relationship PERTENECER I put the foreign
key `category_id` directly in `product`. There is no billing either and
the shipping data that the module keeps in a separate entity goes
directly into the order.

``` mermaid
erDiagram
    category ||--o{ product : contains
    customer ||--o| registered_customer : "is a"
    customer ||--|{ orders : places
    order_status ||--o{ orders : has
    orders ||--|{ order_line : "is made of"
    product ||--o{ order_line : "appears in"
```

| Table | Main fields | Purpose |
|----|----|----|
| `category` | `category_id`, `name`, `description`, `image` | Categories of the home page and the menu |
| `product` | `product_id`, `category_id`, `name`, `short_description`, `long_description`, `price`, `stock`, `image` | Catalogue with a foreign key to its category |
| `customer` | `customer_id`, `customer_type`, `created_at` | Every customer that buys, registered or guest |
| `registered_customer` | `customer_id`, `full_name`, `email` (unique), `password_hash`, `address`, `city`, `postcode` | Extra data of registered customers |
| `orders` | `order_id`, `customer_id`, `status_id`, `order_date`, `contact_email`, `ship_name`, `ship_address`, `ship_city`, `ship_postcode`, `order_total` | Order header |
| `order_line` | `order_id`, `line_number`, `product_id`, `units`, `unit_price`, `line_total` | Lines of each order |
| `order_status` | `status_id`, `description` | Received, Processing, Shipped and Cancelled |

The customers follow the same idea as the module. `customer` is the
supertype that every order points to and `registered_customer` is the
specialization with the personal data and the password. A guest is just
a row in `customer` with the type `guest`. The email and the address of
a guest are saved in the order itself and I do the same for registered
customers. This way the order keeps the address where it was sent even
if the customer changes it later. It is the same reason the module gives
for its BILLING_SHIPING entity.

`order_line` is a weak entity of `orders` so its primary key is
`(order_id, line_number)`. It also saves the `unit_price` at the moment
of the purchase. If the price of a product changes tomorrow the old
orders still show what the customer actually paid.

### Database user

The PHP files do not connect as `root`. The SQL script creates the user
`sportplus_app` that only has `SELECT`, `INSERT`, `UPDATE` and `DELETE`
permissions on `sportplus_store`. So even if someone found an SQL
injection they could not drop tables or read other databases. The
credentials are in `config.php`:

``` php
define('DB_HOST', 'localhost');
define('DB_USER', 'sportplus_app');
define('DB_PASS', 'Sp0rtPlus-2026');
define('DB_NAME', 'sportplus_store');
```

> [!TIP]
>
> Categories and products are never hardcoded in the HTML. Every page
> reads them from the database so adding a new category or product in
> phpMyAdmin is enough to see it in the menu, in the home page and in
> its category.



## 2. Store structure

Every page starts by including `includes/bootstrap.php`. This file loads
the configuration, starts the sesion, opens the connection with `mysqli`
(the same functions used in the module ([Figueres Boquera
2022](#ref-figueres2022))) and loads the helper functions. Then each
page includes the common header and footer. The header builds the menu
from the `category` table and shows the cart with the number of units it
has so the cart can be opened from any page of the store.

THe category and the product arrive by GET in the URL
(`category.php?id=1`, `product.php?id=1`). As the id comes from the user
I convert it to an integer, and the query uses a prepared statement
([The PHP Group n.d.b](#ref-php_prepare)) wich avoids SQL injection.
Every value printed in the HTML also goes through `htmlspecialchars()`.
If the id does not exist the page returns a 404 with a “not found”
message instead of breaking.

``` php
$categoryId = isset($_GET['id']) ? (int) $_GET['id'] : 0;   // <1>
$products = db_select(
    $db,
    'SELECT product_id, name, short_description, price, stock, image
       FROM product WHERE category_id = ? ORDER BY name',       // <2>
    'i',
    [$categoryId]
);
```

1.  I convert the id of the URL to an integer.
2.  The value goes as a parameter of the prepared statement and never
    inside the SQL text.

<div id="fig-home">

![](./img/01-home.png)

Figure 1: Home page with the categories loaded from the database

</div>

<div id="fig-category">

![](./img/02-category.png)

Figure 2: Category page with its products

</div>

<div id="fig-product">

![](./img/03-product.png)

Figure 3: Product page with the button to add it to the cart

</div>



## 3. Shopping cart

### SESSION or COOKIE

I chose `$_SESSION` for the cart. With a session the cart is saved on
the server and the browser only has the session id so the customer can
not edit the cart directly. With a cookie the whole cart goes to the
browser and comes back in every request. The annex example also reads it
with `unserialize()` and the PHP manual warns not to pass untrusted user
input to that function ([The PHP Group n.d.e](#ref-php_unserialize)). A
cookie is user input so I prefer to avoid it. Cookies are also limited
to around 4 kB.

The downside is that the session ends when the browser is closed or
after some time without activity and the cart is lost. For a practice
like this that is fine. In a real store I would save the cart of logged
in customers in the database so it survives between visits.

### How it works

The cart is an array `$_SESSION['cart']` where the key is the product id
and the value is the number of units. I do not save the name or the
price because is not needed. Every time the cart is shown the function
`cart_lines()` reads the current data of those products from the
database so a price can never come from the browser.

Every change of the cart (add, update units, remove a product and empty
the cart) is a POST form sent to `cart_action.php`. That file applies
the change and redirects to `cart.php`. This is the Post/Redirect/Get
pattern so reloading the cart page does not send the form again and does
not add the product twice.

When a product that is allready in the cart is added again I add the
units to the existing line instead of creating a new one. The units can
not go above the stock of the product. ALso setting them to 0 removes
the line.

``` php
case 'add':
    $product = product_stock($db, $productId);
    $newUnits = ($_SESSION['cart'][$productId] ?? 0) + $units;   // <1>
    if ($newUnits > $product['stock']) {                          // <2>
        $newUnits = (int) $product['stock'];
        flash(['type' => 'error', 'text' => 'Only ' . $product['stock'] . ' units ...']);
    }
    $_SESSION['cart'][$productId] = $newUnits;
    redirect('cart.php');                                         // <3>
```

1.  If the product was already in the cart I add the new units to the
    ones it had.
2.  The units never go above the stock in the database.
3.  Post/Redirect/Get.

<div id="fig-cart-add">

<div id="fig-cart-added">

<img src="./img/04-cart-added.png" data-ref-parent="fig-cart-add" />

(a) First unit added

</div>

<div id="fig-cart-same">

<img src="./img/05-cart-same-product.png"
data-ref-parent="fig-cart-add" />

(b) Same product added again with 2 more units, now the line has 3

</div>

Figure 4: Adding the same product twice

</div>

<div id="fig-cart-edit">

<div id="fig-cart-three">

<img src="./img/06-cart-three-products.png"
data-ref-parent="fig-cart-edit" />

(a) Cart with three products

</div>

<div id="fig-cart-updated">

<img src="./img/07-cart-updated.png" data-ref-parent="fig-cart-edit" />

(b) T-shirt changed to 1 unit and the watch removed

</div>

Figure 5: Updating units and removing a product

</div>



## 4. Purchase process

The purchase consists on three steps and they are the same for both
types of customer:

1.  `checkout.php`: the customer chooses between registering or buying
    as a guest and fills the form.
2.  `summary.php`: receives the form by POST, validates it and shows a
    summary with the data and the products.
3.  `place_order.php`: when the customer confirms it saves everything in
    the database and redirects to `order_confirmed.php`.

### Tables and fields used

| Table | Registered customer | Guest customer |
|----|----|----|
| `customer` | New row with `customer_type = 'registered'` | New row with `customer_type = 'guest'` |
| `registered_customer` | `full_name`, `email`, `password_hash`, `address`, `city`, `postcode` | Not used |
| `orders` | `contact_email`, `ship_name` (full name), `ship_address`, `ship_city`, `ship_postcode`, `order_total`, `status_id = 1` | Same fields with `ship_name` empty |
| `order_line` | One row per product with `units`, `unit_price` and `line_total` | Same |
| `product` | `stock` goes down by the units bought | Same |

### Use of the POST method

The choice between registered and guest goes by GET
(`checkout.php?type=guest`) because it is only navigation and it does
not carry any data. The forms with personal data use `method="post"` and
PHP reads them with `$_POST` ([The PHP Group n.d.a](#ref-php_post)).
With GET the email, the address and especially the password would end up
in the URL, in the browser history and in the server logs. POST sends
them in the body of the request and has no length limit.

The browser already checks part of the form (`required`, `type="email"`,
the postcode pattern) but anything that comes from the client can be
modified. So `summary.php` validates everything again on the server. It
checks the email with `filter_var()`, the postcode with a regular
expression, the password lenght and that both passwords match. For
registered customers it also checks that the email is not registered
yet. If something is wrong the errors and the values entered are saved
in the session and the customer goes back to the form with the fields
filled in again (except the passwords).

``` php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'customer_type' => $type,
        'email'         => trim($_POST['email'] ?? ''),   // <1>
        ...
    ];
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'The email address is not valid.';   // <2>
    }
    ...
    $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);   // <3>
    $_SESSION['checkout'] = $data;
    $_SESSION['checkout_token'] = bin2hex(random_bytes(16));              // <4>
    redirect('summary.php');
}
```

1.  The data comes from the form in `$_POST`.
2.  Validation in the server.
3.  I only keep the hash of the password.
4.  One-time token for the confirmation.

Between the summary and the confirmation I do not send the data again in
hidden fields. It stays in the session where the customer can not change
it after it was validated. The confirmation form only sends a random
token by POST. `place_order.php` checks it with `hash_equals()` and
deletes it after saving the order so a double click or reloading the
page can not create the same order twice.

### Programming logic for both options

Both options use the same pages and what is saved depends of the type of
customer. A registered customer fills the full name, email, password
(twice), address, city and postcode. The password is saved with
`password_hash()` ([The PHP Group n.d.c](#ref-php_password)) and never
in plain text. The email has to be unique so I check it when validating
the form to show a clear messgae. The `UNIQUE` index of the table is a
second protection in case two people register with the same email at the
same time. A guest only fills the email, address, city and postcode. In
that case only a `customer` row is created and the rest goes into the
order.

`place_order.php` saves the order in a single transaction. If any step
fails (for insatnce if another customer bought the last units of a
product in the meantime) everything is rolled back and nothing is saved.
So there can not be orders without lines or a stock that does not match.
This is a simplified version of the code:

``` php
mysqli_begin_transaction($db);
try {
    mysqli_stmt_execute($insertCustomer);              // <1>
    if ($data['customer_type'] === 'registered') {
        mysqli_stmt_execute($insertRegistered);        // <2>
    }
    mysqli_stmt_execute($insertOrder);                 // <3>
    foreach ($lines as $l) {
        mysqli_stmt_execute($updateStock);             // <4>
        if (mysqli_stmt_affected_rows($updateStock) !== 1) {
            throw new RuntimeException('There are not enough units ...');
        }
        mysqli_stmt_execute($insertLine);              // <5>
    }
    mysqli_commit($db);
} catch (Throwable $e) {
    mysqli_rollback($db);                              // <6>
}
```

1.  Row in `customer` for both types.
2.  Row in `registered_customer` only for registered customers.
3.  Order header with the shipping data and the total.
4.  `UPDATE product SET stock = stock - ? WHERE product_id = ? AND stock >= ?`
    only works if there are enough units.
5.  Order line with the price read from the database.
6.  If anything fails nothing is saved.

The total of the order is calculated on the server with the prices of
the database and never with values sent by the browser. Once the order
is saved the cart and the checkout data are removed from the session and
the confirmation page shows the order number. Only the customer who just
placed the order can open that page.



### Registered customer

<div id="fig-choice">

![](./img/08-checkout-choice.png)

Figure 6: Choosing the type of purchase

</div>

<div id="fig-reg-form">

<img src="./img/09-registered-form.png" style="width:85.0%" />

Figure 7: Registration form filled in

</div>

<div id="fig-reg-error">

<img src="./img/10-registered-error.png" style="width:85.0%" />

Figure 8: Validation in the server when the passwords do not match

</div>

<div id="fig-reg-summary">

![](./img/11-registered-summary.png)

Figure 9: Summary of a registered customer before confirming

</div>

<div id="fig-reg-confirmed">

![](./img/12-registered-confirmed.png)

Figure 10: Order confirmed and saved

</div>



### Guest customer

<div id="fig-guest-form">

![](./img/13-guest-form.png)

Figure 11: Guest form with only the email and the shipping address

</div>

<div id="fig-guest-summary">

![](./img/14-guest-summary.png)

Figure 12: Summary of a guest before confirming

</div>

<div id="fig-guest-confirmed">

![](./img/15-guest-confirmed.png)

Figure 13: Guest order confirmed

</div>

### Result in the database

After the two purchases these are the rows saved in the database. The
registered customer has a row in `registered_customer` with the hashed
password and the guest only exists in `customer` with the email and the
address in the order:

``` sql
SELECT o.order_id, c.customer_type, o.contact_email, o.ship_name, o.order_total
  FROM orders o JOIN customer c USING (customer_id);

order_id  customer_type  contact_email               ship_name              order_total
1         registered     laura.martinez@example.com  Laura Martínez Soler   289.96
2         guest          marc.soler@example.com      NULL                   134.96

SELECT customer_id, full_name, email, LEFT(password_hash, 25) AS password_hash
  FROM registered_customer;

customer_id  full_name             email                       password_hash
1            Laura Martínez Soler  laura.martinez@example.com  $2y$10$FfIuYGRYCJFDc.cQc9
```



## 5. Administration panel

The admin user is predefinied in `config.php` as the statement allows. I
did not write the password there in plain text but its bcrypt hash and
the login checks it with `password_verify()`. When the login is correct
the session gets the flag `$_SESSION['admin']` and its id is
regenerated. Every protected page includes `admin/auth.php` at the top
and this file sends the user back to the login if the flag is missing.

The panel has two pages. `orders.php` lists all the orders with their
date, customer, type, units, total and status. For that it joins
`orders` with `customer`, `registered_customer` and `order_status`.
`order.php?id=` shows the customer and shipping data of one order and
all its lines.

<div id="fig-admin-login">

<img src="./img/16-admin-login-error.png" style="width:85.0%" />

Figure 14: Login of the admin panel with a wrong password

</div>

<div id="fig-admin-orders">

![](./img/17-admin-orders.png)

Figure 15: List of orders

</div>

<div id="fig-admin-detail">

<div id="fig-admin-reg">

<img src="./img/18-admin-order-registered.png"
data-ref-parent="fig-admin-detail" />

(a) Registered customer

</div>

<div id="fig-admin-guest">

<img src="./img/19-admin-order-guest.png"
data-ref-parent="fig-admin-detail" />

(b) Guest customer

</div>

Figure 16: Detail of an order

</div>



## General comments

Compared with the model of the module I kept the parts that the store
needs (the CUSTOMER and REGISTERED_COSTUMER split, orders with lines as
a weak entity and the order statuses) and left out languages, billing
and the hierarchy of product types. If the store grew I would add the
IDIOMA tables and the M-N relationship between products and categories
like in the module.

Apart from what the statement asks I added a couple of things I think a
real store needs. The first one is stock control: the cart does not let
the customer add more units than there are and the confirmation reduces
the stock in the same transaction as the order, so two people can not
buy the last unit at the same time.

The second one is security. Prepared statements in every query,
`htmlspecialchars()` in every output, passwords with `password_hash()`,
a database user without admin permissions and the admin password saved
as a hash. Basically the ideas of the module “Security in e-commerce”
applied to the code. Post/Redirect/Get and the one-time token also make
sure that reloading a page never repeats an action.

The design is responsive and the prices use the spanish format (89,99
€).

## Known limitations

- There is no login for registered customers as the statement says it is
  not necessary. Because of that a customer who alredy registered can
  not use the same email again and the store tells them to use another
  email or to buy as a guest.
- The stock is checked when adding to the cart and when confirming but
  it is not reserved while the products are in the cart. If someone else
  buys the last units in the meantime the confirmation fails with a
  clear message and nothing is saved.
- There is no payment step and every order is saved with the status
  “Received”. The admin panel only shows the orders so changing the
  status or managing products and categories would be the next thing I
  would add.

## Personal assessment

I liked this practice becuase it ties together a lot of what we saw in
the theory modules. The database comes from the module of information
management and the decisions around the cart and the forms are basically
the security module applied to PHP.

The hardest part was the purchase proccess. Moving the data from one
step to the next without trusting the browser, and making sure an order
is either saved completely or not saved at all, took me more time
thinking than writing the pages. What I found most interesting was the
choice between SESSION and COOKIE. AT first they look the same, but whem
you think about what the user can modify the answer is pretty clear.

As a suggestion I would update the XAMPP version. The statement
recommends PHP 8.1 and that version stopped receiving security updates
at the end of 2025 ([The PHP Group n.d.d](#ref-php_supported)). The code
of this practice works the same with newer versions so recommending a
current one would make more sense.

## External resources

> [!NOTE]
>
> The images of the categories and products are free photos from
> [Pexels](https://www.pexels.com) and [Unsplash](https://unsplash.com).
> Both sites let anyone use their photos for free without asking for
> permission. I only cropped and resized them to 800x600 pixels.



## References

<div id="refs" class="references csl-bib-body hanging-indent"
data-entry-spacing="0">

<div id="ref-alavedra2022" class="csl-entry">

Alavedra i Martí, Òscar, and M. Àngels Rius Gavidia. 2022. “Information
Management.” Fundació Universitat Oberta de Catalunya.

</div>

<div id="ref-figueres2022" class="csl-entry">

Figueres Boquera, Meritxell. 2022. “Website Development and
Administration with Databases.” Fundació Universitat Oberta de
Catalunya.

</div>

<div id="ref-php_post" class="csl-entry">

The PHP Group. n.d.a. “\$\_POST: HTTP POST Variables.” Accessed December
2, 2026. <https://www.php.net/manual/en/reserved.variables.post.php>.

</div>

<div id="ref-php_prepare" class="csl-entry">

The PHP Group. n.d.b. “Mysqli::prepare.” Accessed December 2, 2026.
<https://www.php.net/manual/en/mysqli.prepare.php>.

</div>

<div id="ref-php_password" class="csl-entry">

The PHP Group. n.d.c. “Password_hash.” Accessed December 2, 2026.
<https://www.php.net/manual/en/function.password-hash.php>.

</div>

<div id="ref-php_supported" class="csl-entry">

The PHP Group. n.d.d. “Supported Versions.” Accessed December 2, 2026.
<https://www.php.net/supported-versions.php>.

</div>

<div id="ref-php_unserialize" class="csl-entry">

The PHP Group. n.d.e. “Unserialize.” Accessed December 2, 2026.
<https://www.php.net/manual/en/function.unserialize.php>.

</div>

</div>
