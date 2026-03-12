# SegmentArchivingControl

Allows pausing background archiving for individual segments while retaining full access to historical data.

> **Warning**
>
> This plugin is experimental and was coded using [Claude Code](https://claude.ai).
> It is provided without any warranty regarding quality, stability, or performance.
> This is a community project and is not officially supported by Matomo.

## Description

Solves [matomo-org/matomo#23288](https://github.com/matomo-org/matomo/issues/23288) — provides a middle ground between active archiving and deletion:

- **Pause** background archiving for a segment — the cron archiver skips it, but all existing historical reports remain accessible
- **Resume** at any time to re-enable background archiving
- **Badge** shown next to paused segments in the segment selector so it is clear why fresh data is not being generated
- Automatic cleanup when a segment is deleted

This is useful for campaign-specific or time-limited segments that are no longer active but whose historical data must be preserved.

### How it works

A superuser clicks the ⏸ button next to any segment in the segment dropdown. The segment is recorded in a dedicated table (`matomo_segment_archiving_paused`). On each archiving run, the plugin hooks into `Segments.getKnownSegmentsToArchiveForSite` and `Segments.getKnownSegmentsToArchiveAllSites` to remove paused segments from the queue.

## Requirements

- Matomo >= 5.0
- PHP >= 8.1

## Installation

### Manual Installation
1. Download the latest release from GitHub
2. Extract to your `matomo/plugins/` directory as `SegmentArchivingControl/`
3. Activate the plugin in Administration → Plugins

## Usage

Open the segment selector on any report page. Superusers will see a ⏸ icon next to each saved segment. Click it to pause archiving; click ▶ to resume. Paused segments display an orange **ARCHIVING PAUSED** badge.

## License

GPL v3+. See [LICENSE](LICENSE) for details.
