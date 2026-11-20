# AYZORA – E-commerce CMS

AYZORA is an online shop built with **Laravel**. It has two sides:

- **Store** – customers browse products, add them to a cart, check out and track their orders.
- **Admin panel** – the owner manages products, categories, customers and orders.

The design is warm and minimal, and it works on desktop, tablet and mobile.

---

## Features

### For customers
- Register, log in and log out
- Home page with categories and featured products
- Click a category to see only its products
- Search products
- Product details page with colors, a full description and similar products
- Cart drawer that opens on the side (add to cart without leaving the page)
- Cart page with quantity change and remove
- Checkout with name, phone, email, full delivery address and Cash on Delivery
- Order confirmation page
- Profile page: edit personal information, change password, logout, view personal orders

### For the admin
- Dashboard with totals and recent orders
- Add, edit and delete products and categories
- Product details: brand, colors and a long description
- Users list – click a customer to see their details and all their orders
- Orders list – see customer and delivery information, ordered products, quantities and prices
- Change order status: Pending, Processing, Shipped, Delivered, Cancelled
- The admin can also open every customer page

---

## Tech stack

- PHP 8.3+ and Laravel 13
- Blade templates
- Plain CSS with design tokens (no CSS framework)
- Small vanilla JavaScript file for animations and the cart drawer
- MySQL (SQLite also works)
- Fonts: Inter and Cormorant Garamond (included in the project, no internet needed)

---

## Installation

You need PHP 8.3 or newer, Composer and a database. With **Laragon** everything is already installed.

1. Put the project in `C:\laragon\www\ecommerce-cms`
2. Open the Laragon terminal and go to the folder:
   ```
   cd C:\laragon\www\ecommerce-cms
   ```
3. Install the packages (skip this if the `vendor` folder is already there):
   ```
   composer install
   ```
4. Create the `.env` file and the app key (skip if you already have them):
   ```
   copy .env.example .env
   php artisan key:generate
   ```
5. Open `.env` and set your database name, user and password. Create an empty database with that name first.
6. Create the tables and add demo data:
   ```
   php artisan migrate
   php artisan db:seed
   ```
7. Start the site:
   ```
   php artisan serve
   ```
   Then open **http://127.0.0.1:8000**

If you use Laragon with Apache, you can also open `http://ecommerce-cms.test`.

### Fresh start
To wipe everything and start again with demo data:
```
php artisan migrate:fresh --seed
```

---

## Demo accounts

| Role     | Email               | Password   |
|----------|---------------------|------------|
| Admin    | admin@example.com   | password   |
| Customer | user@example.com    | password   |

You can also register a new customer from the register page.

---

## Demo data

`php artisan db:seed` adds:

- 5 categories
- 25 products (5 per category), each with brand, colors and a description
- the two demo accounts above

Running it again will not create duplicates.

### Real product photos
The demo products use simple illustrations. To download real photos (internet needed):
```
php artisan shop:fetch-images
```

### Hero video (optional)
To show a looping video in the home page hero, save a short muted clip as:
```
public/videos/hero.mp4
```
You can also add a poster image at `public/images/hero.jpg`. Without a video, the hero shows an animated collage of products.

---

## How it works

| Page | Address |
|------|---------|
| Home | `/user/dashboard` |
| Products | `/products` |
| Product details | `/products/{id}` |
| Categories | `/categories` |
| Cart | `/carts` |
| Checkout | `/checkout` |
| My orders | `/orders/list` |
| Profile | `/profile` |
| Admin dashboard | `/admin/dashboard` |
| Admin users | `/list/users` |
| Admin customer details | `/admin/users/{id}` |
| Admin orders | `/admin/orders/list` |

Customers can only open the store pages. The admin can open both the store pages and the admin pages.

### Stock
When a product is added to the cart, one item is taken from stock. Removing it from the cart gives the stock back.

---

## Project structure

```
app/Http/Controllers    Controllers (cart, orders, products, users, profile...)
app/Models              Eloquent models
database/migrations     Database tables
database/seeders        Demo data
resources/views         Blade pages (user, admin, layouts, partials, components)
public/css              Styles (tokens.css holds the colors)
public/js/ayzora.js     Animations, cart drawer, menus
public/fonts            Fonts used by the site
routes/web.php          All routes
```

---

## Design

| Use | Color |
|-----|-------|
| Background | `#F7F3EE` (warm ivory) |
| Main accent | `#B86F52` (terracotta) |
| Text | `#2B211D` (deep espresso) |
| Secondary accent | `#D8C3A5` (champagne beige) |
| Cards | `#FFFFFF` |

All colors are stored in `public/css/tokens.css`. Change them there and the whole site updates.

Animations respect the "reduce motion" setting of the visitor's device.

---

## Notes

- Passwords are never shown anywhere. They are stored hashed.
- Orders placed before delivery details were added show a short notice instead of an address.
- Payment is Cash on Delivery only for now.

---

## Author

Built by *your name here* as a portfolio project.
