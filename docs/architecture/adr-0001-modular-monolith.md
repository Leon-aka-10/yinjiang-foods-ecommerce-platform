# ADR-0001: Laravel modular monolith

Status: accepted
Context: single-vendor hybrid B2B/B2C platform, one developer, ~12-week MVP.
Decision: one Laravel deployable, business logic in app/Domain/<Module>, controllers stay thin.
Consequences: simple ops (one image, one DB). Modules must not reach into each other's tables directly; use actions/services.
Deviation: Spatie permission tables are used instead of custom role_user/permission_role tables.
