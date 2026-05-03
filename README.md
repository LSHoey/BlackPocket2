# BlackPocket — Webhook Event Processing System

A Laravel-based webhook ingestion and notification pipeline that receives events from external sources (GitHub, Stripe, Monitoring), evaluates alert rules, and dispatches notifications to project subscribers.

---

## Table of Contents

- [Requirements](#requirements)
- [Setup](#setup)
- [Database](#database)
- [Architecture Overview](#architecture-overview)
- [API Documentation](#api-documentation)
- [Design Decisions](#design-decisions)

---

## Requirements

- PHP 8.1+
- Composer
- MySQL 8.0+ or PostgreSQL 14+
- Redis (for queues)
- Node.js 18+ (optional, for frontend assets)

---

## Setup

### 1. Clone and install dependencies

```bash
git clone https://github.com/your-org/blackpocket.git
cd blackpocket
composer install
```

### 2. Environment configuration

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your credentials:

```env
APP_NAME=BlackPocket
APP_ENV=local
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_DATABASE=database/database.sqlite

QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### 3. Run migrations

```bash
php artisan migrate
```

### 4. Seed the database

```bash
php artisan db:seed --class=OrganizationSeeder
```

This seeds 2 organizations, each with:

- 1 project
- 5 subscribers
- 3 webhook sources (`github`, `stripe`, `monitoring`)
- 9 alert rules (3 sources × 3 event types: `push`, `payment_intent.payment_failed`, `alert.triggered`)
- 2 notifications

### 5. Start the queue worker

```bash
php artisan queue:work --queue=default
```

### 6. Serve the application

```bash
php artisan serve
```

---

## Database

### Schema Overview

```
organizations
    └── projects
            ├── subscribers
            ├── webhook_sources
            ├── alert_rules       (source_type, event_type)
            └── notifications     (subscriber_id, alert_rule_id, channel, status)
```

### Key Tables

**`organizations`** — Top-level tenant. All resources are scoped under an organization.

**`projects`** — Belongs to an organization. The primary unit of isolation; webhook sources, rules, and subscribers all belong to a project.

**`webhook_sources`** — Represents an inbound webhook endpoint for a project. Tracks `source_type` (`github`, `stripe`, `monitoring`, `custom`) and a unique `source_key` used to route incoming requests.

**`alert_rules`** — Defines what events to listen for on a given source. Scoped to a `project_id` with `source_type` and `event_type` fields. Supports `action` (`notify`, `escalate`, `digest`) and `priority` (`low`, `medium`, `high`, `critical`).

**`subscribers`** — People or endpoints subscribed to notifications within a project.

**`notifications`** — One record per rule match per subscriber. Tracks `channel`, `status`, `sent_at`, and the full event `payload`.

---

## Architecture Overview

### Webhook Ingestion Flow

```
Incoming HTTP Request
        │
        ▼
WebhookController
        │  resolves Project + WebhookSource by source_key
        ▼
ProcessWebhookEvent (Queue Job)
        │
        ▼
Pipeline
        ├── DeduplicationHandler       — prevents duplicate event processing
        ├── ValidationHandler          — validates payload structure per source type
        ├── SubscriberMatchHandler     — resolves active subscriber for the project
        ├── RuleEvaluationHandler      — matches alert rules by source_type + event_type
        └── NotificationDispatchHandler — creates Notification records + dispatches jobs
                │
                ▼
        SendNotification (Job)
                │
                ▼
        NotificationCreated (Event)
```

### Pipeline System

Each handler extends the abstract `Handler` class and returns a `HandlerState`:

- `CONTINUE` — proceed to the next handler
- `QUIT` — stop the pipeline (e.g. duplicate event, no matching rules)
- `SKIP_TO_DISPATCH` — bypass remaining middleware-style handlers and jump to dispatch

The pipeline passes a shared `$payload` array between handlers. Each handler can read from and write to `$payload` using underscore-prefixed keys (`_rules`, `_subscriber`) to distinguish enriched data from the raw event payload.

### Queue Strategy

`ProcessWebhookEvent` implements `ShouldBeUnique` using a hash of the project, source, and sorted payload to prevent duplicate processing during retries or network hiccups. It retries up to 3 times with exponential backoff (10s, 60s, 300s).

---

## API Documentation

### Receive a Webhook Event

```
POST /webhook/{source_key}
```

**URL Parameters**

| Parameter    | Type   | Description                              |
| ------------ | ------ | ---------------------------------------- |
| `source_key` | string | Unique identifier for the webhook source |

**Headers**

| Header         | Value              |
| -------------- | ------------------ |
| `Content-Type` | `application/json` |

**Request Body**

Raw JSON event payload from the upstream source (GitHub, Stripe, etc.). The structure varies by source type.

**Example — GitHub push event**

```json
{
  "event_type": "push",
  "ref": "refs/heads/main",
  "commits": [...],
  "repository": { "name": "my-repo" },
  "sender": { "login": "octocat" }
}
```

**Example — Stripe payment failed**

```json
{
    "event_type": "payment_intent.payment_failed",
    "id": "evt_123",
    "data": {
        "object": {
            "amount": 2000,
            "currency": "usd"
        }
    }
}
```

**Responses**

| Status | Meaning                                |
| ------ | -------------------------------------- |
| `202`  | Accepted — event queued for processing |
| `404`  | Webhook source not found or inactive   |
| `422`  | Payload validation failed              |

---

### Notification Channels

| Channel   | Description                                           |
| --------- | ----------------------------------------------------- |
| `webhook` | Triggered when event originates from a webhook source |
| `email`   | Fallback for non-webhook originated notifications     |

Channel is resolved automatically from `WebhookSource.source_type` at dispatch time.

---

## Design Decisions

### Pipeline over monolithic job logic

Rather than a single fat job class, event processing is broken into small, single-responsibility handlers. This makes it trivial to add, remove, or reorder steps (e.g. inserting a rate-limiting handler) without touching unrelated logic.

### Payload enrichment via underscore keys

Handlers communicate through a shared `$payload` array using `_prefixed` keys (`_rules`, `_subscriber`). This keeps raw event data untouched and makes it easy to distinguish framework-injected values from upstream event fields.

### Batch insert for notifications

`Notification::insert()` is used instead of looping `Notification::create()` to avoid N queries per event. Timestamps (`created_at`, `updated_at`) are set explicitly since `insert()` bypasses Eloquent's auto-timestamping.

### `ShouldBeUnique` on the queue job

Webhook providers frequently retry delivery on network errors. The unique ID is derived from a hash of the project, source, and sorted payload, ensuring the same event is never processed twice concurrently — without needing a separate deduplication table lock.
