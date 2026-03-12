<?php
/**
 * Matomo - free/libre analytics platform
 * @license GPL-3.0-or-later
 */

namespace Piwik\Plugins\SegmentArchivingControl;

use Piwik\Common;
use Piwik\Db;

class Model
{
    private static function table(): string
    {
        return Common::prefixTable('segment_archiving_paused');
    }

    /**
     * Returns a sequential array of idsegment values whose archiving is paused.
     */
    public static function getPausedSegmentIds(): array
    {
        $rows = Db::fetchAll("SELECT `idsegment` FROM `" . self::table() . "`");
        return array_values(array_map('intval', array_column($rows, 'idsegment')));
    }

    /**
     * Returns the segment definition strings for all paused (and non-deleted) segments.
     * Used to filter them out of the archiving queue.
     */
    public static function getPausedSegmentDefinitions(): array
    {
        $segmentTable = Common::prefixTable('segment');
        $pausedTable  = self::table();
        $rows = Db::fetchAll(
            "SELECT s.`definition`
               FROM `$segmentTable` s
         INNER JOIN `$pausedTable` p ON s.`idsegment` = p.`idsegment`
              WHERE s.`deleted` = 0"
        );
        return array_column($rows, 'definition');
    }

    public static function isPaused(int $idSegment): bool
    {
        $result = Db::fetchOne(
            "SELECT `idsegment` FROM `" . self::table() . "` WHERE `idsegment` = ?",
            [$idSegment]
        );
        return !empty($result);
    }

    public static function pauseSegment(int $idSegment): void
    {
        Db::query(
            "INSERT IGNORE INTO `" . self::table() . "` (`idsegment`) VALUES (?)",
            [$idSegment]
        );
    }

    public static function resumeSegment(int $idSegment): void
    {
        Db::query(
            "DELETE FROM `" . self::table() . "` WHERE `idsegment` = ?",
            [$idSegment]
        );
    }
}
