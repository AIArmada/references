---
title: Troubleshooting
---

# Troubleshooting

## Slugs are duplicated

Slugs are unique per owner (plus a separate global namespace) via partial unique indexes on PostgreSQL, so the same slug can exist under different owners. The slug generator still appends a numeric suffix when a slug already exists anywhere; if you need a different source field, change `REFERENCES_SLUG_SOURCE`.

## Parent references are not linked

`parent_id` is intentionally a plain reference column, not a database foreign key.

1. Confirm the parent reference exists before saving the child
2. Validate the parent in application logic
3. Make sure the parent and child use the same table prefix if you overrode the table name

## JSON data does not match the database

Ensure the schema was created from the current PostgreSQL migrations, which use JSONB.

## Reference deletion rejects cross-connection media

Reference deletion is one database transaction. If `media-library.media_model` explicitly uses a different connection than the reference, `DeleteReference` throws before writing any rows. Use a media model on the reference connection, or delete the cross-connection media outside the package cascade; the package does not coordinate a two-connection transaction or outbox.

## Tables are missing

Run the package migrations:

```bash
php artisan migrate
```

If you changed the table prefix, confirm the config and environment variables point to the same table name.
