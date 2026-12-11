# MeetSpace

A meeting-room booking app for organisations with several campuses. **Owners** register their campuses and rooms, invite people, and get notified of bookings; **consumers** browse rooms, book a slot, and see their upcoming bookings. Double-bookings are rejected.

Built as a full-stack project: a **Laravel 11 REST API** secured with **Passport (OAuth2)** and a **React + Redux** single-page frontend.

## Features

- Registration and login with OAuth2 access tokens (Laravel Passport)
- Three roles: admin, owner, consumer
- Owners add and remove campuses and rooms, and see everything they manage in one view
- Room booking with **time-slot clash detection** (overlapping bookings for the same room and date are refused)
- "My bookings": a user's upcoming bookings with campus, address, room and time
- Email invitations with a one-time token, and email notifications to both the owner and the person booking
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

## API overview

| Method | Endpoint | Auth | Purpose |
| --- | --- | --- | --- |
| POST | `/api/register` | – | Create an account |
| POST | `/api/login` | – | Get an access token |
| POST | `/api/addCampus`, `/api/removeCampus` | ✓ | Manage campuses |
| POST | `/api/addRoom`, `/api/removeRoom` | ✓ | Manage rooms |
| POST | `/api/ownersCampusAndRooms` | ✓ | Everything an owner manages |
| POST | `/api/MeetingRoomsInformation` | ✓ | List campuses and rooms |
| POST | `/api/bookingRequest` | ✓ | Book a room (clash-checked) |
| POST | `/api/bookingSchedule/{id}` | ✓ | A user's upcoming bookings |
| POST | `/api/sendInvite` | ✓ | Email an invitation |

## Roadmap

- [x] Take the booking user from the access token instead of the request body
- [x] Validate booking requests, and return `409` when the slot is taken
- [ ] Protect `/getUsers` behind authentication and role checks
- [ ] Use RESTful routes (`GET /rooms`, `DELETE /rooms/{id}`) instead of POST for everything
- [x] Feature tests for bookings and clash detection
- [ ] Feature tests for role permissions
- [ ] Docker Compose setup (API + MySQL + frontend)
- [ ] Screenshots of the dashboard and calendar in this README

## Author

Saurabh Tidgam · [GitHub](https://github.com/SaurabhT91) · [LinkedIn](https://www.linkedin.com/in/saurabh-tidgam-916120291/)
