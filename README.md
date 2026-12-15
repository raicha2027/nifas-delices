# Nifa's Délices – E-Commerce Website

## 1. Project Overview

Nifa's Délices is an e-commerce website developed for a small home-based baking business based in Niamey, Niger.

The system allows customers to browse baked products, create accounts, place orders, make online payments, and request customised cakes. It also provides an administrative section where the business owner can manage products, orders, and custom cake requests.

The website aims to make the ordering process easier for customers while helping the business manage its online sales.

## 2. Main Features

### Customer Features
- Customer registration and login.
- Browse available baked products.
- Search for products.
- View product details, prices, and stock availability.
- Add products to the shopping cart.
- Update product quantities and remove items from the cart.
- Checkout and select delivery or pickup.
- Place orders and make online payments through Paystack.
- View order history and order details.
- Submit custom cake requests with design descriptions and reference images.
- View custom cake request status and quotations.
- Proceed with payment for quoted custom cake requests.
- Contact the business through WhatsApp.

### Admin Features
- Secure admin login.
- Admin dashboard with system statistics.
- Add, edit, and delete products.
- Manage product categories and stock availability.
- View and manage customer orders.
- View order and payment information.
- Update order statuses.
- View and manage custom cake requests.
- Review customer cake designs and provide quotations.
- Manage custom cake request statuses.

## 3. Technologies Used

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Local Development Environment:** XAMPP
- **Database Management:** phpMyAdmin
- **Payment Integration:** Paystack
- **Version Control:** Git and GitHub

## 4. System Requirements

To run the application locally, you need:

- Windows computer.
- XAMPP with Apache and MySQL.
- PHP 8.0 or later.
- Web browser (Google Chrome recommended).
- GitHub Desktop (optional, for managing the source code).

## 5. Installation and Setup

The application is deployed on the Ashesi school server. The following instructions can also be used to run the source code locally for development and testing.

### Local Setup

1. Install XAMPP with Apache, MySQL, and PHP.
2. Copy the `nifas-delices` folder into `C:\xampp\htdocs\`.
3. Create a MySQL database named `nifas_delices` using phpMyAdmin.
4. Import the supplied SQL database file.
5. Configure the database connection in `core/db_cred.php`.
6. Configure Paystack using valid API credentials.

To access the local application, visit:

`http://localhost/nifas-delices/`

**Note:** The deployed school-server version uses the hosting environment's database and configuration settings.



## 6. Admin Login

Admin login page:

`http://169.239.251.102:442/~raicha.ibrahim/E-commerce/nifas-delices/login.php`

Admin credentials are provided separately in the project report.

## 7. Payment Information

The application integrates Paystack to support online payment processing.

Paystack test mode was used during development and testing.

Product prices are displayed in FCFA (XOF), which is the currency used by the business. The payment gateway test account may display a different currency during testing.

## 8. Security Features

The application includes several security measures:

- Password hashing using PHP `password_hash()`.
- Password verification using `password_verify()`.
- Prepared SQL statements to help prevent SQL injection.
- Output escaping to help prevent cross-site scripting (XSS).
- CSRF token validation on protected forms.
- Session-based login and authentication.
- Role-based access control for customer and admin accounts.
- Session regeneration after successful authentication.
- Login and registration rate limiting.
- Server-side form validation.
- Secure image upload validation.
- Payment verification through Paystack.
- Protection of administrative pages against unauthorized access.

## 9. Business Contact

**Business:** Nifa's Délices  
**Location:** Niamey, Niger  
**WhatsApp:** +227 89 51 67 51

## 10. Project Purpose

This project was developed as part of the CS442 E-Commerce course to demonstrate the design and development of an e-commerce application, including product management, customer accounts, order processing, payment integration, database management, and application security.

---

**Project:** Nifa's Délices E-Commerce Website  
**Course:** CS442 – E-Commerce  
**Developer:** Raicha Adamou  
**University:** Ashesi University  
**Academic Year:** 2026
