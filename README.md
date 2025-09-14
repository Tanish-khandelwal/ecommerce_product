AI-Powered Product Management Form
1. Project Overview
This is a web application for adding new products to an e-commerce system. It features a simple, user-friendly form that is enhanced with an AI-powered description generator to automatically create compelling product descriptions and short summaries.

The application is built using a standard LAMP stack and integrates with a third-party AI service for content generation.

Key Technologies:

Backend: PHP 7.4+

Database: MySQL / MariaDB

Frontend: HTML5, CSS3, JavaScript (ES6+)

Server Communication: Asynchronous Fetch API

AI Service: Cohere API

2. Features
Product Creation: A simple form to input product details like name, price, and category.

Image Upload: Allows users to upload a product image, which is then saved to the server.

AI Description Generation: By providing a product name and some additional details, users can click a button to automatically generate a full description and a short description using the Cohere AI model.

Database Integration: All product information, including the path to the uploaded image, is saved to a MySQL database.

3. Setup and Installation
Follow these steps to set up the project on a local development server.

Prerequisites
A local web server environment (e.g., XAMPP, WAMP, MAMP).

PHP 7.4 or higher.

MySQL or MariaDB database server.

Installation Steps
Step 1: Place Project Files

Copy the entire ecommerce_product project folder into your web server's document root (e.g., C:\xampp\htdocs\).

Step 2: Create the Database

Using a database management tool like phpMyAdmin, create a new database.

Database Name: ecommerce_db

Step 3: Create the products Table

Select the ecommerce_db database you just created.

Navigate to the SQL tab.

Run the following SQL command to create the necessary products table:

SQL

CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text,
  `short_description` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
Step 4: Configure the Application

Open the config.php file and update the database credentials and API key as described in the next section.

4. Configuration
All application settings are stored in the config.php file.

Database Credentials
Update these lines with your local database server details:

PHP

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Your MySQL password, if you have one
define('DB_NAME', 'ecommerce_db');
AI API Key
The application requires a free Trial API key from Cohere.

PHP

// AI Configuration for Cohere (Free Trial Key)
define('COHERE_API_KEY', 'YOUR_NEW_COHERE_API_KEY_HERE'); 
To get your key:

Sign up for a free account at the Cohere Dashboard.

Copy your "Trial API Key" from the dashboard and paste it into the config.php file.

5. File Structure
A brief overview of the key files in the project:

/index.html: The main HTML file that contains the structure of the "Add New Product" form.

/style.css: Contains all the CSS rules for styling the form.

/script.js: Handles all frontend interactivity. It listens for clicks on the "Generate Description" and "Save Product" buttons and uses the Fetch API to communicate with the backend without a page refresh.

/upload.php: The core backend script. It has two main functions based on the action parameter sent from the frontend:

action=generate: Takes product details, sends a request to the Cohere API, and returns the generated descriptions.

action=save: Takes all form data, validates it, handles the image upload, and inserts a new record into the products database table.

/config.php: The central configuration file for database credentials and the API key.

/uploads/: This folder is where all uploaded product images will be stored. The web server must have write permissions for this directory.

6. Usage
Start your Apache and MySQL services in XAMPP.

Navigate to the application in your browser: http://localhost/ecommerce_product/

Fill in the Product Name, Price, Category, and Additional Details fields.

Click the Generate Description button. The AI will populate the Description and Short Description fields.

Click Choose File to select a product image from your computer.

Click the Save Product button. The form will be submitted, the image will be uploaded, the data will be saved to the database, and a success message will appear.