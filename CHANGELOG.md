# Changelog

## v1.1.0 — 2026-12-06

- Make the declarative `DataSource` the primary API. Use configuration for standard reports and subclass it for application-specific history queries and series.
- Support minute, hour, day, month, and quarter snapshots in UTC with inclusive history intervals and open ends.
- Use typed series binding and normalize history bounds before aggregation. Keep native integer comparisons when possible and retain string series IDs.
- Preserve the existing `AnalyticsEngine`, `AnalyticsContext`, and subject/source interfaces for existing integrations.
- Add English and Russian documentation, runnable PostgreSQL examples, and release-branch CI on PHP 8.0–8.5.
