# Omanido

A deliberately vulnerable demo banking application that I secured step by step as a web-security assignment (MBO-4 Software Development).

The original application is by [CarloRuheAlfa](https://github.com/CarloRuheAlfa). The security fixes are mine and can be followed in the commit history.

> For local learning only. The database passwords and demo accounts in this repository are public.

## What was fixed

| Topic | Solution |
|---|---|
| SQL injection | PDO prepared statements |
| Cross-site scripting (XSS) | User input is escaped with `htmlspecialchars` |
| Authentication | Password rules, `password_verify`, new session ID after login |
| Broken access control | Only admins can open the user list; users see only their own transactions |
| Cryptography | Passwords are stored with `password_hash` |
| Data validation | Amount, receiver and description are checked on the server |
| CSRF | Token on the transfer form |
| Data integrity | A transfer runs in one database transaction and cannot overdraw an account |

## Tech stack

PHP 8.1 (Apache), MySQL, PDO, Tailwind CSS, Docker Compose

## Getting started

Requires [Docker](https://www.docker.com/).

```bash
git clone https://github.com/Raadwajeeh/omanido.git
cd omanido
docker compose up --build
```

- Application: <http://localhost:8000>
- phpMyAdmin: <http://localhost:8080>

`docker-compose.yml` uses `linux/arm64/v8` images (Apple Silicon). On an Intel or AMD computer, remove those `platform` lines.

The tables and demo accounts are created on the first visit to the login page. If you ran an older version, reset the database first with `docker compose down -v`. This deletes all local data.

| Demo user | Password | Role |
|---|---|---|
| `Admin` | `AlfaBankAdminAccount` | Admin |
| `RoyBos` | `qwerty` | User |

## Project structure

```text
omanido/
├── index.php          Login
├── register.php       Registration
├── dashboard.php      Balance and money transfer
├── transacties.php    Own transactions
├── users.php          User list (admins only)
├── includes/          Database connection, header and table setup
├── Dockerfile
└── docker-compose.yml
```

## License

MIT, see [LICENSE](LICENSE).
