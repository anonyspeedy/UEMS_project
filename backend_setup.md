# Backend Setup Guide (Ubuntu)

This guide will walk you through setting up the University Event System backend using PHP and MySQL specifically on an Ubuntu system. 

Since the project consists of three distinct parts (Student, Faculty Advisor, and Administrator) that are completely separated, each folder has its own `backend` API and frontend website.

## Prerequisites

If you haven't installed PHP and MySQL on your Ubuntu system, open your terminal and run the following commands:

```bash
# Update package manager
sudo apt update

# Install PHP and the PHP MySQL extension
sudo apt install php-cli php-mysql

# Install MySQL Server
sudo apt install mysql-server
```

## Step 1: Database Setup

1. **Start the MySQL Service (if not already running):**
   ```bash
   sudo systemctl start mysql
   sudo systemctl enable mysql
   ```

2. **Create the Database and Import Schema:** 
   Navigate to the project's root folder (`/home/mina/Desktop/Final_Project`) and log in to MySQL:
   
   ```bash
    # 1. Log into MySQL
    sudo mysql -u root

    # 2. Create the Database
    CREATE DATABASE IF NOT EXISTS uni_events;

    # 3. Create the App User (Crucial for PHP access)
    CREATE USER 'uni_admin'@'localhost' IDENTIFIED BY 'password123';
    GRANT ALL PRIVILEGES ON uni_events.* TO 'uni_admin'@'localhost';
    FLUSH PRIVILEGES;
    EXIT;

    # 4. Import the schema
    sudo mysql -u root uni_events < Administrator/backend/config/schema.sql
    ```

## Step 2: Database Configuration

1. For each `backend` folder, you will find a `config/db.php` file:
   - `Student/backend/config/db.php`
   - `Faculty_Advisor/backend/config/db.php`
   - `Administrator/backend/config/db.php`
   
2. Ensure the credentials in all three conform to your local MySQL settings:
    ```php
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'uni_events');
    define('DB_USER', 'uni_admin');
    define('DB_PASS', 'password123');
    ```

## Step 3: Running the Servers (Frontend + Backend)

To make things easy, we will run the PHP server from the root of each website folder so it serves both your HTML Pages and your Backend API at the same time!

Open three separate terminal tabs/windows, and run the following commands in each respectively:

### 1. Student Interface (Port 8000)
```bash
cd /home/mina/Desktop/Final_Project/Student
php -S localhost:8000
```
- **View Website:** `http://localhost:8000/`
- **Backend APIs:** `http://localhost:8000/backend/api/...`

### 2. Faculty Advisor Interface (Port 8001)
```bash
cd /home/mina/Desktop/Final_Project/Faculty_Advisor
php -S localhost:8001
```
- **View Website:** `http://localhost:8001/`
- **Backend APIs:** `http://localhost:8001/backend/api/...`

### 3. Administrator Interface (Port 8002)
```bash
cd /home/mina/Desktop/Final_Project/Administrator
php -S localhost:8002
```
- **View Website:** `http://localhost:8002/`
- **Backend APIs:** `http://localhost:8002/backend/api/...`

## Step 4: Connecting the Frontends

Ensure your frontend JavaScript files in each respective folder point to the updated backend API endpoints:
- **Student** APIs should fetch from `http://localhost:8000/backend/api/`
- **Faculty** APIs should fetch from `http://localhost:8001/backend/api/`
- **Admin** APIs should fetch from `http://localhost:8002/backend/api/`

## Step 5: Default Login Credentials (for testing)

Once the database is imported, you can use these seeded accounts to log in:

### 1. Administrator
- **Email**: `admin@uni.edu`
- **Password**: `password123`

### 2. Faculty Advisor
- **Email**: `alem@fac.uni.edu`
- **Password**: `password123`

### 3. Student
- **Email**: `abebe@std.uni.edu`
- **Password**: `password123`


