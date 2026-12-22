# EquipTrack – Campus Equipment Borrowing Management System

## Project Description

EquipTrack is a web-based application designed to manage school equipment, borrowers, borrowing transactions, and equipment returns. It helps administrators monitor equipment availability, track overdue items, and maintain organized borrowing records.

## Technologies Used

- Laravel 13
- Filament 5
- PHP 8.5
- SQLite
- Laravel Herd

## Features

- Administrator authentication
- User management
- Equipment category management
- Equipment inventory management
- Borrowing and returning equipment
- Automatic equipment availability updates
- Overdue borrowing tracking
- Dashboard statistics and charts
- Search, sorting, filtering, and pagination
- Light and dark mode support

## Filament Resources

1. Users
2. Equipment Categories
3. Equipment
4. Borrowing Transactions

## Input Components

- TextInput
- Select
- Textarea
- DatePicker
- Toggle
- Radio
- Checkbox

## Database Relationships

- A category has many equipment items.
- An equipment item belongs to a category.
- A user has many borrowing transactions.
- An equipment item has many borrowing transactions.
- A borrowing transaction belongs to a user and an equipment item.

## How to Run the Application

Open the terminal inside the project directory and execute:

php artisan serve --port=8015

Open http://127.0.0.1:8015/admin in your browser.

## Administrator Login

- Email: admin@equiptrack.test
- Password: Campus!Desk85

## Academic Requirements

- [x] Built using Filament 5
- [x] At least four resources
- [x] Users table resource
- [x] At least four different input types
- [x] At least five columns per resource
- [x] Relationships between resources

## Purpose

This application was developed for academic purposes to demonstrate CRUD operations, database relationships, authentication, form validation, and dashboard customization using Laravel and Filament 5.
