# Security notes

This repository is a public demonstration.

- Demo passwords and the API token in `.env.example` are public.
- Do not reuse them on a production host.
- Change `APP_SECRET`, `DEMO_API_TOKEN`, and administrator passwords before exposing the app.
- The default Compose stack publishes only the web port. MariaDB is not published.
- Uploaded files stay in `var/uploads` and `var/templates`. Do not commit real tenant documents.

If you find a security problem in the public demo, open a GitHub issue without including private data.
