# Smart Roommate & Accommodation Management System

A web-based platform that helps students find compatible roommates, manage accommodation details, track shared expenses, send roommate requests, and communicate efficiently, creating a safer and more organized living experience.

**Live demo:** http://smartroommate.infy.click/login.php

## Features

- **Accounts:** sign up and log in; passwords are stored hashed, never as plain text
- **Roommate matching:** compatibility score from budget, sleep schedule, tidiness, smoking and study style
- **Search and filters:** find students by name, budget, sleep, smoking, study style and minimum match
- **Safety tools:** report and block students; blocked students disappear from each other's matches
- **Roommate requests:** send, receive, accept or decline; accepting puts both students in a shared home
- **Accommodation details:** address, rent, rooms, landlord contact, house rules and housemates
- **Shared expenses:** equal splits, clear "who pays whom" lines, recorded payments and a permanent bill and payment history
- **House chat:** group chat for the people in a home, refreshing automatically

## Tech stack

- PHP (PDO with prepared statements)
- MySQL
- HTML, CSS and a little JavaScript (chat auto-refresh)
- Hosted on InfinityFree

## Security

- Passwords hashed with `password_hash`
- Prepared statements against SQL injection
- Output escaped against XSS
- CSRF tokens on every form
- Report and block tools to keep the community safe
- Pages and data limited to the logged-in user and their own home

## Project structure

| File | Purpose |
|------|---------|
| `db.php` | Database connection, sessions and security helpers |
| `config.example.php` | Template for your private database settings |
| `signup.php`, `login.php`, `logout.php` | Accounts |
| `index.php`, `profile.php`, `matches.php` | Home, preferences and matching |
| `requests.php` | Roommate requests |
| `blocked.php` | List of blocked students |
| `home.php`, `expenses.php` | Shared home and expense tracker |
| `talk.php`, `talk_box.php`, `talk_fetch.php` | House chat |
| `header.php`, `footer.php`, `style.css` | Shared layout and styling |
| `database.sql` | Database tables |

## Run it locally

1. Install [XAMPP](https://www.apachefriends.org) and start **Apache** and **MySQL**.
2. Copy this project into `C:\xampp\htdocs\roommate`.
3. In phpMyAdmin, create a database named `roommate_db`, select it, and **Import** `database.sql`.
4. Copy `config.example.php` to `config.php` and fill in your database details.
5. Open `http://localhost/roommate/login.php`.

`config.php` holds private settings and is not included in this repository.

## Known limitations and next steps

- [ ] Email verification for sign-up
- [x] Report and block users
- [x] Search and filters
- [x] Recorded payments and permanent expense history
- [ ] Admin moderation panel
- [ ] Chat using WebSockets instead of refreshing every few seconds

## Author

Built by Priyanka Koranga.
