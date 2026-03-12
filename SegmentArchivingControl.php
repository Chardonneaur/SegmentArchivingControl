<?php
/**
 * Matomo - free/libre analytics platform
 * @license GPL-3.0-or-later
 */

namespace Piwik\Plugins\SegmentArchivingControl;

use Piwik\Common;
use Piwik\Db;
use Piwik\Plugin;

class SegmentArchivingControl extends Plugin
{
    public function registerEvents(): array
    {
        return [
            'Segments.getKnownSegmentsToArchiveAllSites' => 'filterPausedSegmentsAllSites',
            'Segments.getKnownSegmentsToArchiveForSite'  => 'filterPausedSegmentsForSite',
            'SegmentEditor.deactivate'                   => 'onSegmentDeactivate',
            'Translate.getClientSideTranslationKeys'     => 'getClientSideTranslationKeys',
            'AssetManager.getJavaScriptFiles'            => 'getJsFiles',
            'AssetManager.getStylesheetFiles'            => 'getCssFiles',
            'Db.getTablesInstalled'                      => 'getTablesInstalled',
        ];
    }

    public function getJsFiles(array &$jsFiles): void
    {
        $jsFiles[] = 'plugins/SegmentArchivingControl/javascripts/SegmentArchivingControl.js';
    }

    public function getCssFiles(array &$cssFiles): void
    {
        $cssFiles[] = 'plugins/SegmentArchivingControl/stylesheets/SegmentArchivingControl.css';
    }

    public function getTablesInstalled(array &$tables): void
    {
        $tables[] = Common::prefixTable('segment_archiving_paused');
    }

    public function install(): void
    {
        $sql = sprintf(
            "CREATE TABLE IF NOT EXISTS `%s` (
                `idsegment` INT(11) NOT NULL,
                PRIMARY KEY (`idsegment`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            Common::prefixTable('segment_archiving_paused')
        );
        try {
            Db::exec($sql);
        } catch (\Exception $e) {
            if (Db::get()->isErrNo($e, 1050)) {
                return; // table already exists
            }
            throw $e;
        }
    }

    public function uninstall(): void
    {
        Db::dropTables([Common::prefixTable('segment_archiving_paused')]);
    }

    /**
     * Remove paused segments from the all-sites archiving queue.
     */
    public function filterPausedSegmentsAllSites(&$segments): void
    {
        $this->removePausedFromList($segments);
    }

    /**
     * Remove paused segments from the per-site archiving queue.
     */
    public function filterPausedSegmentsForSite(&$segments, $idSite): void
    {
        $this->removePausedFromList($segments);
    }

    /**
     * Clean up our table when a segment is deleted in the SegmentEditor.
     */
    public function onSegmentDeactivate($idSegment): void
    {
        Model::resumeSegment((int) $idSegment);
    }

    public function getClientSideTranslationKeys(array &$result): void
    {
        $result[] = 'SegmentArchivingControl_ArchivingPaused';
        $result[] = 'SegmentArchivingControl_PauseArchiving';
        $result[] = 'SegmentArchivingControl_ResumeArchiving';
    }

    private function removePausedFromList(array &$segments): void
    {
        $paused = Model::getPausedSegmentDefinitions();
        if (!empty($paused)) {
            $segments = array_values(array_diff($segments, $paused));
        }
    }
}
