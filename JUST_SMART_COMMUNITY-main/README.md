JUST Smart Community

 Overview

JUST Community is a university community web application developed to help students interact through multiple integrated services in one platform. The system provides features for cafeteria meal ordering, student marketplace posting, lost and found management, and administrative approval functionalities.

The project was developed using PHP, MySQL, HTML, CSS, and JavaScript.

---

Main Features

1-User Authentication

* User registration and login
* Secure session handling
* Input validation

2- Cafeteria Ordering System

* Browse cafeterias and meals
* View meal details and prices
* Place food orders with quantity selection

3- Student Marketplace

* Publish products for sale
* Browse student posts
* Admin approval for published items

4- Lost & Found System

* Add lost or found items
* Upload item descriptions and images
* Browse posted items

5- Admin Module

* Approve or reject marketplace posts
* Manage cafeteria requests
* Monitor system activities

-----------------------------

 Technologies Used

* PHP
* MySQL
* HTML5
* CSS3
* JavaScript
* XAMPP

-------------------------------

## Database

The system uses a MySQL relational database to manage:

* Users
* Meals
* Cafeterias
* Orders
* Product
* Product Requests
* Lost & Found Items

---------------------------------


 Installation Guide

1. Install XAMPP.
2. Place the project folder inside the `htdocs` directory.
3. Start Apache and MySQL from XAMPP Control Panel.
4. Import the database SQL file using phpMyAdmin.
5. Open the project in the browser using:

```text
http://localhost/project-folder-name
```

---

## Testing

Manual testing was performed to verify the functionality of the system modules, including:

* Authentication
* Meal ordering
* Marketplace posting
* Lost & Found management
* Admin approval operations

---

 Future Improvements

* Mobile application support
* Real-time notifications
* Online payment integration
* Chat system between users
* Advanced search and filtering

---





This project was developed for academic purposes as part of a Software Engineering graduation project.

## GP2 Features F8, F9 and F10 (Order Management)

The order workflow now includes:

- **F8 – Order Tracking:** students can view their own orders, payment method and payment status. The page refreshes order/payment status asynchronously every two seconds without a full page reload.
- **F9 – Order Status Update:** canteen users can move an order from `preparing` to `completed`. Completed orders are locked against further status changes. Payment status is not editable from this screen.
- **F10 – Payment Processing Simulation:** students can choose `cash` or `online` when placing an order. Online payment has a dedicated simulation page with success/failure outcomes and a payment-attempt history. Cash is confirmed by canteen staff after receiving the cash. No real payment gateway or card data is used.

### Database update for an existing installation

1. Back up the `just_community` database.
2. Open phpMyAdmin and select the `just_community` database.
3. Import `database/migration_f8_f9_f10.sql` **once**.
4. Replace the project files with this updated project folder.

For a fresh installation, import `database/just_community.sql` instead; it already includes the new order/payment schema. Do not import the migration after importing the fresh-install dump.

### Manual acceptance checks

1. As a student, place a cash order. It should appear as `Unpaid / Cash`.
2. As a canteen user, confirm cash received. The order should become `Paid`, and a cash payment record should be saved.
3. As a student, place an online order. The payment simulation page should open.
4. Choose **Simulate Failed Payment**. The order must remain `Unpaid`; a failed attempt should appear in payment history.
5. Retry and choose **Simulate Successful Payment**. The order should become `Paid`, with a unique simulation reference.
6. Open the student's My Orders page and update an order from the canteen account. The student page should reflect the status within approximately two seconds.
7. Try to update an already completed order. The application should reject the update.
8. Verify that a student cannot access another student's order or submit a payment for another user's order.

The PHP files were checked for syntax errors with `php -l`. Full integration testing requires importing the database and running the project in the local XAMPP environment.
