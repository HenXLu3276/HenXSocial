<div align="center">

# HenXSocial

**A modern, lightweight, zero-dependency 5-in-1 social extension for MediaWiki (1.43+).**

[![MediaWiki](https://img.shields.io/badge/MediaWiki-1.43%2B-006699?logo=mediawiki&logoColor=white)](https://www.mediawiki.org/wiki/Extension:HenXSocial)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-22c55e)](LICENSE)
[![CI](https://github.com/HenXLu3276/HenXSocial/actions/workflows/ci.yml/badge.svg)](https://github.com/HenXLu3276/HenXSocial/actions/workflows/ci.yml)
[![MediaWiki.org](https://img.shields.io/badge/Docs-MediaWiki.org-3366cc?logo=wikipedia&logoColor=white)](https://www.mediawiki.org/wiki/Extension:HenXSocial)

**English** | [简体中文](README.zh-CN.md)

<br>

<img src="docs/preview-profile-en.jpg" alt="HenXSocial User Profile Preview" width="920">

*Clean, responsive user profile card with HD avatars, 2K Retina cover banners, bidirectional Wikitext bios, pinned badges, threaded board, and 365-day contribution heatmap.*

</div>

---

## At a Glance

**HenXSocial** brings avatars, 2K cover banners, Wikitext user profiles, threaded boards, achievement badges, and contribution heatmaps together in one lightweight extension with zero external JS frameworks:

| Module / Aspect | Highlights |
| :--- | :--- |
| **HD Avatars & Canvas Cropper** | `512 / 256 / 128px` WebP/PNG + drag/zoom/touch HTML5 Canvas cropper + minimalist SVG default avatars |
| **2K Retina Cover Banners** | Up to `2400×600` (4:1) custom cropped banners + 7 built-in gradient presets |
| **Wikitext User Profiles** | Bidirectional sync with native `User:` wikitext; preserves subpages and `?diff=` / `?oldid=` / `?action=history` |
| **Custom Social Links** | Dynamic editor for up to 12 custom URLs or static contact/handle badges |
| **Threaded Message Board** | 2-level replies, pinning, soft-delete, mute list, cooldowns, optional Echo notifications & moderation hook |
| **Achievements, Badges & 100-Level Tiers** | 12 localized milestones + nonlinear Lv.1–100+ curve with 7 color tiers + on-wiki `Special:HenXSocialBadges` admin manager |
| **365-Day Contribution Heatmap** | GitHub-style interactive heatmap + multi-period `Special:HenXSocialLeaderboard` queried directly from `revision`/`actor` |
| **Multi-Skin & Dark Mode** | Native light/dark styling across Vector 2022, Citizen, MinervaNeue, and custom skins |
| **S3 & Wiki Farm Ready (`FileBackend`)** | Delegates to `LocalRepo`'s `public` zone out of the box (local FS, `Extension:AWS` S3/R2/MinIO/COS/OSS, Swift, `img_auth.php`, Miraheze) |

---

## 5-in-1 Features

### 1. HD Avatars & 2K Retina Cover Banners (`FileBackend`)
- Zero-dependency HTML5 Canvas cropper (drag, zoom, touch) with high-quality sampling and single-pass WebP/PNG encoding.
- Stores `512 / 256 / 128px` avatars and up to **`2400×600` (4:1 2K Retina)** cover banners via MediaWiki's native **`LocalRepo` / `FileBackend`** — works out of the box on single servers, **`Extension:AWS`** (Amazon S3, Cloudflare R2, MinIO, Tencent COS, Alibaba OSS), Swift/S3 wiki farms like Miraheze, and `img_auth.php` private wikis, with explicit `Content-Type` headers, atomic in-place overwrites, and zero `HeadObject`/`ListObjects` overhead on page views.
- Refined minimalist line-art SVG silhouette default avatars (neutral slate for guests, deterministic modern gradients for registered users).
- Collision-safe `\wAvatar` compatibility shim (`getAvatarURL`, `getAvatarImage`, `isDefault`) for skins & extensions like `CommentStreams`, plus `{{#henxavatar:Username|m|48}}` parser function.

### 2. Modern Wikitext User Profile Pages
- Takes over root `User:Username` views while leaving user subpages (`User:Username/common.css`, sandboxes) and native `?diff=` / `?oldid=` / `?action=history` views completely untouched.
- Bidirectional sync between the **About** card and the user's native `User:Username` wikitext source (`action=edit` preloads existing bio; saving wikitext updates the card with full MediaWiki parser output).
- Dynamic **Custom Links & Contacts** editor supporting up to **12** user-defined items (clickable `https://` links or static handle/ID badges, strictly sanitized against XSS and protocol spoofing), managed cleanly alongside avatar, cover, bio, and board blocklist on `Special:HenXSocialSettings`.

### 3. Threaded 2-Level Message Board
- Top-level posts, 2-level threaded replies, pin/unpin, soft-delete, per-user mute/blocklist, board toggle, cooldown throttling, and optional **Echo** notifications.
- Built-in `HenXSocialBeforeContentSave` hook lets moderation or AI audit extensions inspect and reject posts/bios server-side.

### 4. Achievements, Badges & 100-Level Tier System
- 12 built-in localized milestone achievements (`en`, `zh-hans`, `zh-hant`, `qqq`) evaluated automatically on edits, new pages, avatar uploads, board posts, and account tenure; pin up to 5 unlocked badges onto the profile header.
- Smooth nonlinear **Lv.1–100+ progression curve** with **7 restrained light/dark visual color tiers** (applied to profile pills, EXP bars, and the leaderboard).
- All-in-one `Special:HenXSocialBadges` admin console (`henxsocial-manage` right): create/grant custom badges **and** visually configure the level curve & up to 50 custom level titles on-wiki (saved to `MediaWiki:HenXSocial-levels.json` with instant site-wide effect — no `LocalSettings.php` edits required).

### 5. Contribution Analytics & Leaderboard
- Queries MediaWiki's native `revision` and `actor` tables directly (cached via `WANObjectCache`, invalidated on `PageSaveComplete`) — zero drift.
- Interactive 365-day GitHub-style contribution heatmap with month/weekday axes and live hover/tap daily readout.
- `Special:HenXSocialLeaderboard` with **All-Time**, **30-Day**, **7-Day**, and **Most Badges** rankings.

---

## Quick Start

1. **Clone** into `extensions/HenXSocial`:
   ```bash
   git clone https://github.com/HenXLu3276/HenXSocial.git extensions/HenXSocial
   ```
2. **Enable** in `LocalSettings.php`:
   ```php
   wfLoadExtension( 'HenXSocial' );
   ```
3. **Run** the database updater (supports MySQL/MariaDB, PostgreSQL, and SQLite):
   ```bash
   php maintenance/run.php update --quick
   ```

> **Note for S3 (`Extension:AWS`) & Wiki Farms:** Leave `$wgHenXSocialFileBackend` empty (`''`, default). HenXSocial delegates directly to `LocalRepo`'s existing `public` zone (`henxsocial/avatars/` and `henxsocial/covers/` inside your existing bucket), requiring zero extra buckets or ACL setup.

---

## Configuration

| Variable | Default | Description |
| :--- | :--- | :--- |
| `$wgHenXSocialFileBackend` | `''` | Optional dedicated MediaWiki `FileBackend` name. Leave empty (recommended) to automatically reuse `LocalRepo`'s `public` zone (local FS, `Extension:AWS` S3/R2/COS/OSS, Swift, or `img_auth.php`). |
| `$wgHenXSocialAvatarMaxBytes` | `5242880` (5 MB) | Maximum upload size in bytes for avatars (covers allow up to 12 MB). |
| `$wgHenXSocialAvatarSizes` | `[ 'l' => 512, 'm' => 256, 's' => 128 ]` | Output square avatar sizes in pixels. |
| `$wgHenXSocialBoardMaxLength` | `1000` | Max characters per board message or reply. |
| `$wgHenXSocialBoardCooldownSeconds` | `10` | Minimum seconds between posts for non-moderators. |
| `$wgHenXSocialMaxPinnedBadges` | `5` | Max showcase badges pinned on the profile header. |
| `$wgHenXSocialBoardPageSize` | `15` | Top-level board messages per page. |
| `$wgHenXSocialLevelTitles` | `[]` | Optional `LocalSettings.php` fallback `[ minLevel => 'Title' ]` map (can also be edited visually on-wiki in `Special:HenXSocialBadges`). |
| `$wgHenXSocialLevelStepIncrement` | `300` | Optional `LocalSettings.php` fallback for extra EXP per level above Lv.10 (also editable on-wiki in `Special:HenXSocialBadges`; `0` for linear). |

---

<details>
<summary><strong>☁️ Using with S3 Object Storage (<code>Extension:AWS</code> / R2 / MinIO / COS / OSS)</strong></summary>

HenXSocial natively integrates with MediaWiki's `LocalRepo` / `FileBackend` layer and works with `Extension:AWS` (`AmazonS3FileBackend`) and any S3-compatible service (Amazon S3, Cloudflare R2, MinIO, Tencent Cloud COS, Alibaba Cloud OSS):

1. **Keep `$wgHenXSocialFileBackend` unset / `''` (recommended):** HenXSocial writes directly under your existing `public` zone prefix (`henxsocial/avatars/` and `henxsocial/covers/`), reusing your bucket and CDN domain (`$wgAWSBucketDomain`) without creating extra containers or buckets. Even if `$wgHenXSocialFileBackend` is explicitly set to the same backend name as `LocalRepo` (e.g. `'AmazonS3'`), HenXSocial automatically falls back to `LocalRepo`'s mapped `public` zone.
2. **Low-latency S3 I/O:**
   - Read-only page views perform **zero** S3 `HeadBucket` / `HeadObject` / `ListObjects` calls (default compat SVGs for `CommentStreams` are cached in `WANObjectCache`).
   - Avatar & cover uploads send explicit `Content-Type` headers (`image/webp`, `image/png`, `image/svg+xml`), overwrite same-format avatars in place, and delete only the previously recorded filename from the database without scanning the bucket.
3. **Custom CDN URL (optional):** Public URLs automatically inherit `LocalRepo::getZoneUrl( 'public' )`. If you serve avatars from a separate CDN prefix, you can optionally set `$wgHenXSocialAvatarUrlPath = 'https://cdn.example.com/henxsocial/avatars';`.

</details>

<details>
<summary><strong>🔌 Content Moderation Hook (<code>HenXSocialBeforeContentSave</code>)</strong></summary>

Hook into `HenXSocialBeforeContentSave` to run custom spam filters or AI moderation before any board message, reply, or profile bio/links update is saved:

```php
public static function onHenXSocialBeforeContentSave(
	\MediaWiki\User\User $actor,
	string $scene, // 'board_message' | 'board_reply' | 'profile_bio'
	string $text,
	\MediaWiki\Status\Status &$status,
	array $context
): bool {
	if ( /* content rejected */ ) {
		$status->fatal( 'rawmessage', 'Rejection reason shown to the user' );
		return false;
	}
	return true;
}
```

</details>

<details>
<summary><strong>🚚 Migrating from SocialProfile</strong></summary>

A CLI maintenance script is included to import existing avatars, profiles, public board messages (private messages are skipped for privacy), and system gifts from SocialProfile:

```bash
php maintenance/run.php HenXSocial:migrateFromSocialProfile --dry-run
php maintenance/run.php HenXSocial:migrateFromSocialProfile --avatars-dir=/path/to/images/avatars
```

</details>

<details>
<summary><strong>🛡️ Security Architecture</strong></summary>

- **Zero raw SQL**: 100% MediaWiki `QueryBuilder` parameterized queries across MySQL, PostgreSQL, and SQLite.
- **Strict Anti-XSS & Scheme Guards**: All server/client outputs escaped, Wikitext rendered through MediaWiki's core `Parser`, custom links & badge icons strictly validated against `javascript:` / `data:` / protocol-relative / control-char / bidi spoofing payloads, and uploaded images re-encoded through PHP GD to strip EXIF/polyglots.
- **CSRF & Access Control**: All mutating endpoints enforce `POST`, MediaWiki CSRF `editToken`, block checks, and owner/moderator rights.

</details>

---

## Documentation & Support

- **MediaWiki.org Manual**: [Extension:HenXSocial](https://www.mediawiki.org/wiki/Extension:HenXSocial) ([中文文档](https://www.mediawiki.org/wiki/Extension:HenXSocial/zh))
- **Bug Reports & Feature Requests**: [GitHub Issues](https://github.com/HenXLu3276/HenXSocial/issues)

If **HenXSocial** helps modernize your MediaWiki community, please consider giving this repository a **⭐ Star**!

---

## License

Licensed under the **GNU General Public License v2.0 or later** (`GPL-2.0-or-later`). See [LICENSE](LICENSE).
