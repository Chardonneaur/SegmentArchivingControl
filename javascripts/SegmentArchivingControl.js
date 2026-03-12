/*!
 * Matomo - free/libre analytics platform
 * @license GPL-3.0-or-later
 */

$(document).ready(function () {
    // Only superusers can pause/resume archiving
    if (!window.piwik || !piwik.hasSuperUserAccess) {
        return;
    }

    var pausedIds = [];
    var loaded = false;

    // -------------------------------------------------------------------------
    // Load the current list of paused segment IDs from the API.
    // Must use ajaxHelper (not plain $.ajax) so that token_auth + force_api_session
    // are included — Matomo's API module does not use browser sessions without them.
    // -------------------------------------------------------------------------
    function loadPausedSegments(callback) {
        var ajaxHandler = new ajaxHelper();
        ajaxHandler.addParams({
            'module' : 'API',
            'format' : 'json',
            'method' : 'SegmentArchivingControl.getPausedSegments'
        }, 'GET');
        ajaxHandler.setCallback(function (response) {
            pausedIds = Array.isArray(response) ? response.map(Number) : [];
            loaded = true;
            if (callback) { callback(); }
        });
        ajaxHandler.setErrorCallback(function () {
            loaded = true;
            if (callback) { callback(); }
        });
        ajaxHandler.send();
    }

    // -------------------------------------------------------------------------
    // Handle a pause/resume toggle for a given segment item
    // Bound directly on the button so stopPropagation fires BEFORE the li
    // click delegation in Segmentation.js (which would select the segment).
    // -------------------------------------------------------------------------
    function handlePauseClick(e) {
        e.stopPropagation();
        e.preventDefault();

        var $btn      = $(this);
        var $li       = $btn.closest('li[data-idsegment]');
        var idSegment = parseInt($btn.attr('data-segment-id'), 10);
        var isPaused  = $btn.attr('data-paused') === '1';
        var method    = isPaused ? 'resumeArchiving' : 'pauseArchiving';

        var ajaxHandler = new ajaxHelper();
        ajaxHandler.addParams({
            'module'    : 'API',
            'format'    : 'json',
            'method'    : 'SegmentArchivingControl.' + method,
            'idSegment' : idSegment
        }, 'POST');
        ajaxHandler.setCallback(function () {
            if (isPaused) {
                pausedIds = pausedIds.filter(function (id) { return id !== idSegment; });
            } else {
                pausedIds.push(idSegment);
            }
            renderSegmentItem($li, idSegment, !isPaused);
        });
        // No useCallbackInCaseOfError(): on API failure the default error
        // notification is shown and the UI state is NOT changed.
        ajaxHandler.send();

        return false;
    }

    // -------------------------------------------------------------------------
    // Render the pause button + badge for a single <li data-idsegment> element
    // -------------------------------------------------------------------------
    function renderSegmentItem($li, idSegment, isPaused) {
        $li.find('.pauseArchivingBtn').remove();
        $li.find('.segmentArchivingPausedBadge').remove();
        $li.toggleClass('archivingPaused', isPaused);

        var title = isPaused
            ? _pk_translate('SegmentArchivingControl_ResumeArchiving')
            : _pk_translate('SegmentArchivingControl_PauseArchiving');

        var iconClass = isPaused ? 'icon-play' : 'icon-pause';

        // Use HTML attributes (not .data()) so the value survives re-selection
        var $btn = $('<button class="pauseArchivingBtn"></button>')
            .attr('title', title)
            .attr('data-segment-id', idSegment)
            .attr('data-paused', isPaused ? '1' : '0')
            .append($('<span>').addClass('icon ' + iconClass));

        // Bind DIRECTLY on the element — not via document delegation.
        // This fires at the button level, before self.target's delegated 'li' handler,
        // so stopPropagation() actually prevents segment selection.
        $btn.on('click', handlePauseClick);

        $li.append($btn);

        if (isPaused) {
            var $badge = $('<span class="segmentArchivingPausedBadge"></span>')
                .text(_pk_translate('SegmentArchivingControl_ArchivingPaused'));
            $li.find('.segname').after($badge);
        }
    }

    function enhanceSegmentItem($li) {
        var idSegment = parseInt($li.attr('data-idsegment'), 10);
        if (!idSegment) { return; } // skip the "All visits" entry
        renderSegmentItem($li, idSegment, pausedIds.indexOf(idSegment) !== -1);
    }

    function enhanceAllVisible() {
        $('li[data-idsegment]').each(function () {
            enhanceSegmentItem($(this));
        });
    }

    // -------------------------------------------------------------------------
    // MutationObserver: enhance segment list items whenever they appear in DOM.
    // Must be inside $(document).ready() because document.body is null in <head>.
    // -------------------------------------------------------------------------
    var observer = new MutationObserver(function (mutations) {
        if (!loaded) { return; }
        mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
                if (node.nodeType !== 1) { return; }
                var $node = $(node);
                $node.find('li[data-idsegment]')
                     .add($node.filter('li[data-idsegment]'))
                     .each(function () { enhanceSegmentItem($(this)); });
            });
        });
    });

    observer.observe(document.body, { childList: true, subtree: true });

    // Enhance any items already in the DOM once data is loaded
    loadPausedSegments(enhanceAllVisible);
});
