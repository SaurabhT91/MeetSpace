# MeetSpace

[![CI](https://github.com/SaurabhT91/MeetSpace/actions/workflows/ci.yml/badge.svg)](https://github.com/SaurabhT91/MeetSpace/actions/workflows/ci.yml)

A meeting-room booking app for organisations with several campuses. **Owners** register their campuses and rooms, invite people, and get notified of bookings; **consumers** browse rooms, book a slot, and see their upcoming bookings. Double-bookings are rejected.

Built as a full-stack project: a **Laravel 11 REST API** secured with **Passport (OAuth2)** and a **React + Redux** single-page frontend.

## Features

- Invite-only registration: admins invite owners, owners invite consumers, and the account type comes from the single-use invite (tokens are stored hashed)
- Login with OAuth2 access tokens (Laravel Passport)
- Three roles: admin, owner, consumer
- Owners add campuses and rooms, and only they can manage their own
- Room booking with **time-slot clash detection** (overlapping bookings for the same room and date are refused)
- "My bookings": a user's upcoming bookings with campus, address, room and time
- Email invitations, and email notifications to both the owner and the person booking
- Request debugging with Laravel Telescope in development

## Architecture

```
React + Redux Toolkit (Vite)            Laravel 11 API
┌──────────────────────────┐   HTTPS   ┌───────────────────────────────┐
│ pages: login, dashboard, │  Bearer   │ auth:api (Passport)           │
│ add campus/rooms, book,  │ ────────► │ PremiseManagementController   │
│ calendar, invite         │   token   │ BookMeetingRoomController     │
│ redux-persist for auth   │           │ InvitationController          │
└──────────────────────────┘           │ Mail: owner/consumer notices  │
                                       └──────────────┬────────────────┘
                                                      │ Eloquent
                                                      ▼
                                       MySQL: users, campuses, rooms,
                                              bookings, invites
```

## Project structure

```
meetspace/          # Laravel 11 API
  app/Http/Controllers/   # registration, login, premises, bookings, invitations
  app/Mail/               # owner and consumer notification mails
  app/Models/             # User, Campus, Room, Booking, Invite
  database/migrations/    # schema
  database/seeders/       # sample users, campuses and rooms
  routes/api.php
MeetSpaceClient/    # React frontend (Vite, Redux Toolkit)
  src/pages/              # Login, registration, dashboard, addCampus, bookMeetingRoom, calendar, ...
  src/slices/             # Redux state per feature
  src/services/           # API clients
```

## Tech stack

**Backend:** PHP 8.1+, Laravel 11, Laravel Passport, Laravel Telescope, MySQL
**Frontend:** React 18, Redux Toolkit, redux-persist, React Router, Vite

## Run it locally

**API**
```bash
cd meetspace
composer install
cp .env.example .env          # set DB_DATABASE, DB_USERNAME, DB_PASSWORD and MAIL_* values
php artisan key:generate
php artisan migrate --seed
php artisan passport:install
php artisan serve             # http://localhost:8000
```

The seeder creates `admin@example.com`, `owner@example.com` and `consumer@example.com`, all with the password `password` (local use only).

**Frontend**
```bash
cd MeetSpaceClient
npm install
echo "VITE_API_URL=http://localhost:8000/api" > .env.local
npm run dev                   # http://localhost:5173
```

**Tests** (in-memory SQLite, no MySQL needed)
```bash
cd meetspace
php artisan passport:keys     # once
php artisan test
```

GitHub Actions runs the same 35 tests against **MySQL 8** on every push, after checking that the migrations and seeder load, and builds the React client.

## API overview

| Method | Endpoint | Auth | Purpose |
| --- | --- | --- | --- |
| POST | `/api/register` | invite token | Create an account from an invite |
| POST | `/api/login` | – | Get an access token |
| POST | `/api/getUsers/{admins\|owners\|consumer}` | admin | List users by type |
| POST | `/api/addCampus` | owner | Add a campus |
| POST | `/api/addRoom` | owner | Add rooms to your own campus |
| POST | `/api/ownersCampusAndRooms` | owner | Your campuses and their rooms |
| POST | `/api/MeetingRoomsInformation` | ✓ | List campuses and rooms |
| POST | `/api/bookingRequest` | ✓ | Book a room (clash-checked) |
| POST | `/api/bookingSchedule/{id}` | ✓ | Your own upcoming bookings |
| POST | `/api/sendInvite` | admin, owner | Email an invitation (admin → owner, owner → consumer) |

## Roadmap

- [x] Take the booking user from the access token instead of the request body
- [x] Validate booking requests, and return `409` when the slot is taken
- [x] Restrict user lists to admins, and campus/room management to the owner
- [ ] Remove campuses and rooms (the endpoints exist but do nothing yet)
- [x] Check the invitation token at registration, and take the role from the invite
- [ ] Finish the Manage Campus page (editing timings and availability)
- [ ] Use RESTful routes (`GET /rooms`, `DELETE /rooms/{id}`) instead of POST for everything
- [x] Feature tests for bookings and clash detection
- [x] Feature tests for role permissions
- [ ] Docker Compose setup (API + MySQL + frontend)
- [ ] Screenshots of the dashboard and calendar in this README

## Author

Saurabh Tidgam · [GitHub](https://github.com/SaurabhT91) · [LinkedIn](https://www.linkedin.com/in/saurabh-tidgam-916120291/)
