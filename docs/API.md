# JSON API

All `/api/v1` endpoints require:

```http
Authorization: Bearer demo-api-token
```

A missing or invalid token returns `401`.

## Units

```bash
curl -H 'Authorization: Bearer demo-api-token' http://127.0.0.1:8087/api/v1/units
curl -H 'Authorization: Bearer demo-api-token' http://127.0.0.1:8087/api/v1/units/1
```

## Document metadata

```bash
curl -X POST http://127.0.0.1:8087/api/v1/units/1/documents \
  -H 'Authorization: Bearer demo-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"type":"INNE","title":"Inspection note"}'
```

## Payment month

```bash
curl -X POST http://127.0.0.1:8087/api/v1/contracts/1/payment-months \
  -H 'Authorization: Bearer demo-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"year":2026,"month":6}'
```

## Draft and confirm

Create a draft first. Confirming applies the change.

```bash
curl -X POST http://127.0.0.1:8087/api/v1/intents \
  -H 'Authorization: Bearer demo-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"action":"amend_contract","payload":{"unit_id":1,"end_date":"2027-06-30"}}'
```

```bash
curl -X POST http://127.0.0.1:8087/api/v1/intents/1/confirm \
  -H 'Authorization: Bearer demo-api-token'
```

Supported actions: `create_contract`, `amend_contract`, `create_amendment`, `mark_payment_month`.

An amendment draft on a vacant unit returns an error in the draft and `409` on confirm.
