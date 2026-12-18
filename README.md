# Fintech Symfony (EXAMPLE)

REST API for client credit applications. PHP 8.5, Symfony 8.2, Doctrine ORM 3, SQLite.

## Features

- Client registration and retrieval of the current client.
- Credit creation: validation, persistence, and synchronous OTP delivery through the `CreditOtpSenderInterface` port.
- A client has at most one active credit (statuses `created` and `pending`). A partial unique index in the
  database guarantees this, so when parallel requests race, one succeeds and the rest get `409`.
- A credit in the `completed` status is not active and does not prevent creating a new one.

## Architecture

Layers are checked automatically by PHPat rules (`tests/Architecture`) and PHPStan at level `max`:

- **Domain** — `Service`, `Entity`, `Enum`, `Exception/Domain` and ports (`Repository/Domain`, `Gateway/Domain`).
  Knows nothing about the framework and depends only on the Doctrine mapping.
- **Application** — `Controller`, `Serializer`, `Validator`, `Security`: inbound adapters. They reach the business logic only through services.
- **Infrastructure** — `Repository/Infrastructure`, `Gateway/Infrastructure`: port implementations.

Custom PHPStan rules also apply to entities: no public setters, no constructor without arguments,
and services must not return entities.

## API

Authentication is HTTP Basic. The project uses demo users from `config/packages/security.yaml`
(ids `1` and `2`, password `111`); replace them with a real provider in production.

| Method and path       | Description                     | Success | Errors              |
|-----------------------|---------------------------------|---------|---------------------|
| `GET /client`         | current client                  | `200`   | `401`               |
| `POST /client/create` | create a client                 | `201`   | `400`               |
| `POST /credit/create` | create a credit                 | `201`   | `400`, `401`, `409` |
| `GET /credit`         | active credit of the current client | `200` (empty body if there is none) | `401`, `409` |
| `POST /credit/otp`    | retry OTP for the active credit     | `200` | `401`, `404`, `409` |

Create a client:

`patronymic` is optional.

Create a credit:

| Field           | Type    | Constraints                                     |
|-----------------|---------|-------------------------------------------------|
| `duration`      | integer | from 30 to 90 days inclusive                    |
| `amount`        | integer | from 5000 to 50000 inclusive                    |
| `paymentMethod` | string  | one of: `card`, `sbp`, `digital_ruble`, `cash` |

Statuses: `created` (OTP not sent), `pending` (OTP sent), `completed` (credit issued).

If OTP delivery fails, the credit stays in `created`. Retry delivery for the same credit with an empty
`POST /credit/otp` request authenticated as its owner. The endpoint returns `200`; check the credit's
`status` in the response: `pending` means OTP was delivered, while `created` means the gateway is still
unavailable. Do not create another credit to retry OTP.

Ready-made requests for the PhpStorm HTTP Client are in `requests.http`.

## Running

```bash
docker compose up -d --build --wait
docker compose exec php php bin/console doctrine:migrations:migrate -n
docker compose exec php php bin/console doctrine:fixtures:load -n
```

`--wait` uses the HTTP healthcheck, so dependency installation and the PHP server are ready before the
migration commands start. The application is available at `http://localhost:8000`. Fixtures create two
clients with ids `1` and `2`. Loading fixtures clears application data and resets those ids; do not run it
against a database that contains data you need.

In the dev environment OTP delivery is handled by the `CreditOtpSenderStub` stub, which writes an event to the log.

## Checks

```bash
docker compose exec php composer check
```

`composer check` runs, in order:

1. `lint:container` — Symfony container check;
2. PHPStan (`level: max`) together with the architecture rules;
3. migrations and fixtures on the test database;
4. PHPUnit;
5. PHP CS Fixer (Symfony style).

Individual commands: `composer pu` (tests), `composer phpstan`, `composer cs`, `composer fix`.
All checks run locally in the development container.

## License

MIT, see [LICENSE](LICENSE).

## Demo Limitations

- **Authentication**: Demo users with ids `1` and `2` (password `111`). Replace with a real provider in production.
- **OTP Delivery**: In dev, `CreditOtpSenderStub` logs the event and remembers confirmed sends only in the
  current service instance. In test, `CreditOtpSenderMock` tracks every attempt. This demo does not provide
  exactly-once delivery across processes: concurrent retries or an uncertain gateway result may call `send()`
  again. A production gateway must accept a stable idempotency key for each delivery attempt.
- **Client Registration**: `POST /client/create` creates a profile without a login. Only the two fixed users can authenticate.
- **Database**: SQLite. For production, use a proper database with migrations.
