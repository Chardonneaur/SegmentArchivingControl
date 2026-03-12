<?php
/**
 * Matomo - free/libre analytics platform
 * @license GPL-3.0-or-later
 */

namespace Piwik\Plugins\SegmentArchivingControl;

use Piwik\Piwik;
use Piwik\Plugins\SegmentEditor\API as SegmentEditorAPI;

/**
 * @method static API getInstance()
 */
class API extends \Piwik\Plugin\API
{
    /**
     * Returns a list of idsegment values whose background archiving is currently paused.
     * Accessible to any authenticated user (used by the UI to show badges).
     *
     * @return int[]
     */
    public function getPausedSegments(): array
    {
        Piwik::checkUserHasSomeViewAccess();

        $allPausedIds = Model::getPausedSegmentIds();
        if (empty($allPausedIds)) {
            return [];
        }

        // Intersect with segments the current user can actually access,
        // so IDs from other sites/users are not disclosed.
        $accessible = SegmentEditorAPI::getInstance()->getAll();
        $accessibleIds = array_map('intval', array_column($accessible, 'idsegment'));

        return array_values(array_intersect($allPausedIds, $accessibleIds));
    }

    /**
     * Pauses background archiving for the given segment.
     * Existing archived data remains accessible; the cron archiver will skip it.
     *
     * @param int $idSegment
     */
    public function pauseArchiving(int $idSegment): void
    {
        Piwik::checkUserHasSuperUserAccess();
        $this->assertSegmentExists($idSegment);
        Model::pauseSegment($idSegment);
    }

    /**
     * Resumes background archiving for the given segment.
     *
     * @param int $idSegment
     */
    public function resumeArchiving(int $idSegment): void
    {
        Piwik::checkUserHasSuperUserAccess();
        $this->assertSegmentExists($idSegment);
        Model::resumeSegment($idSegment);
    }

    private function assertSegmentExists(int $idSegment): void
    {
        $segment = SegmentEditorAPI::getInstance()->get($idSegment);
        if (empty($segment)) {
            throw new \Exception(Piwik::translate('SegmentArchivingControl_SegmentNotFound'));
        }
    }
}
