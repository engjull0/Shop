Shop

About the Project

Shop is a fictional Black Market web application developed using HTML, CSS, JavaScript, PHP, and MySQL.

The project simulates an online black market environment, combining frontend design with backend functionality and database management.

It was developed as a web development project and achieved 2nd place at Ferizaj CodeFest 2026.

Achievement

2nd Place – Ferizaj CodeFest 2026

Shop was presented at Ferizaj CodeFest 2026, where it received second place.

Features

- User authentication
- Product management
- Shopping cart functionality
- Admin panel
- Bank administration
- MySQL database integration
- Interactive frontend

Technologies Used

- HTML – Structure of the website
- CSS – Styling and layout
- JavaScript – Frontend interactivity
- PHP – Backend functionality
- MySQL – Database management

Project Structure

Shop/
│
├── personalProject/
│
├── admin.php
├── admin_bank.php
├── admin_products.php
├── auth.php
├── cart.php
├── config.php
├── index.php
├── neon_market.sql
├── product.php
├── test.php
│
└── README.md

Installation and Setup

Requirements

To run this project locally, you need:

- XAMPP or another local PHP server
- PHP
- MySQL
- A web browser

1. Clone the Repository

git clone https://github.com/Engjull0/Shop.git

2. Move the Project

Move the project folder into your local server directory.

For XAMPP, use:

C:\xampp\htdocs\Shop

3. Set Up the Database

1. Start Apache and MySQL using XAMPP.
2. Open phpMyAdmin at "http://localhost/phpmyadmin".
3. Create the required database.
4. Import the "neon_market.sql" file.

4. Configure the Database Connection

Open "config.php" and configure the database credentials.

Example:

$host = "localhost";
$user = "root";
$password = "";
$database = "neon_market";

Make sure the credentials match your local MySQL configuration.

5. Run the Project

Open your browser and navigate to:

http://localhost/Shop/

The application should now run on your local server.

Database

The project includes the following SQL file:

- "neon_market.sql" – Contains the database structure and initial data.

The database connection is configured through "config.php".

Purpose of the Project

The main purpose of this project is to demonstrate practical web development using frontend and backend technologies through a fictional Black Market platform.

It provides experience with PHP, MySQL, database integration, authentication, product management, and shopping cart functionality.

Project Disclaimer

Shop is a fictional Black Market simulation developed for educational and demonstration purposes. It does not represent a real marketplace or facilitate actual illegal transactions.

Future Improvements

- Improved user interface and responsiveness.
- Enhanced security and input validation.
- Additional product filtering options.
- Improved database management.
- Additional application functionality.

AI Assistance

Parts of the project were initially generated with assistance from Qwen AI, developed by Alibaba Group, and later reviewed and refined.

Acknowledgments

Special thanks to Ferizaj CodeFest 2026 for providing the opportunity to present this project and participate in the competition.

Author

Engjull0

GitHub: "https://github.com/Engjull0" (https://github.com/Engjull0)

License

This project was created for educational and personal development purposes.