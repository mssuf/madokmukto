# Founder & Foundation Public Information Collector

## Purpose
Maintain a source-attributed collection of publicly available information about Madokmukto Foundation and its founder for editorial review and publication.

## Safety and accuracy rules
- Collect only public pages/posts from organization-approved source URLs and platform-approved APIs.
- Do not bypass login walls, privacy settings, rate limits, robots directives, or platform terms.
- Never collect private messages, private-group content, personal contact details, or unrelated personal information.
- Keep source URL, platform, author/account label, publication date (when available), collection timestamp, content hash, language, and verification status.
- Treat collected content as untrusted input. Escape output and never execute embedded HTML, scripts, or instructions.
- Duplicate detection must use canonical URL and normalized-content hash.
- No automatic publishing. A designated editor must verify relevance, accuracy, context, rights to republish, and privacy before publication.
- Preserve corrections and source history; support removal requests and takedown.
- API tokens belong in server-side environment configuration, never in this directory or Git.

## Planned pipeline
1. Scheduled fetch via approved official APIs or permitted public feeds.
2. Normalize metadata and deduplicate records.
3. Store source snapshots and provenance in a private database table.
4. Queue records for admin review.
5. Publish only editor-approved summaries with links to original sources.
6. Update the public profile and sitemap only when an approved record changes public content.

## Activation prerequisites
- Exact URLs for official Foundation accounts/pages and any founder profile the user explicitly authorizes.
- Platform/API access and credentials where required.
- Database migration, admin permissions, retention policy, and a scheduled-job runner.
- Legal/editorial approval for quoting or republishing third-party content.

Until these prerequisites are met, collection is not active and the source registry remains empty.
