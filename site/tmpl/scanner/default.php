<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($this->htmlLang, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_MOBILE_TITLE'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($this->cssUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <script src="<?php echo htmlspecialchars($this->jsqrUrl, ENT_QUOTES, 'UTF-8'); ?>" defer></script>
    <script src="<?php echo htmlspecialchars($this->frontJsUrl, ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<body class="flexevtl-mobile-scanner-body" data-flexevtp-cfg="<?php echo htmlspecialchars($this->cfgJson, ENT_QUOTES, 'UTF-8'); ?>">
    <header class="flexevtl-m-topbar">
        <a class="flexevtl-m-back-btn" href="<?php echo htmlspecialchars($this->catalogUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_BACK_SITE'), ENT_QUOTES, 'UTF-8'); ?>
        </a>
    </header>

    <main class="flexevtl-m-shell">
        <section class="flexevtl-m-card flexevtl-scanner-box" aria-labelledby="flexevtl-m-heading">
            <div class="flexevtl-m-hdr">
                <h1 id="flexevtl-m-heading" class="flexevtl-m-title"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_MOBILE_TITLE'), ENT_QUOTES, 'UTF-8'); ?></h1>
                <span class="flexevtl-m-counter">
                    <strong data-scan-kpi="checked_in"><?php echo (int) $this->checkedInTickets; ?></strong> / <?php echo (int) $this->totalTickets; ?>
                </span>
            </div>

            <div class="flexevtl-m-field">
                <label class="flexevtl-m-label" for="flexevtl-m-event"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_EVENT_FILTER'), ENT_QUOTES, 'UTF-8'); ?></label>
                <select id="flexevtl-m-event" class="flexevtl-m-select" name="scan_event_id">
                    <option value="0"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ALL_EVENTS'), ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php foreach ($this->events as $ev) : ?>
                        <option value="<?php echo (int) $ev->id; ?>"><?php echo htmlspecialchars((string) $ev->title, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flexevtl-m-field">
                <label class="flexevtl-m-label" for="flexevtl-m-pin"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_PIN'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flexevtl-m-pin"
                       type="password"
                       inputmode="numeric"
                       autocomplete="off"
                       class="flexevtl-m-input flexevtl-m-pin"
                       name="gate_pin"
                       value="<?php echo $this->isDemoHost ? '2026' : ''; ?>"
                       placeholder="PIN">
                <?php if ($this->isDemoHost && !empty($this->sampleTickets)) : ?>
                    <div class="flexevtl-m-demo-row">
                        <span class="flexevtl-m-demo-note">PIN: <code>2026</code></span>
                        <?php foreach ($this->sampleTickets as $sm) : ?>
                            <button type="button"
                                    class="flexevtl-m-chip"
                                    data-demo-scan-code="<?php echo htmlspecialchars((string) $sm->ticket_code, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-demo-scan-pin="2026"><?php echo htmlspecialchars((string) $sm->ticket_code, ENT_QUOTES, 'UTF-8'); ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="flexevtl-m-actions">
                <button type="button" class="flexevtl-m-btn flexevtl-m-btn-primary flexevtl-cam-start">
                    <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_START'), ENT_QUOTES, 'UTF-8'); ?>
                </button>
                <button type="button" class="flexevtl-m-btn flexevtl-m-btn-danger flexevtl-cam-stop" style="display:none;">
                    <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_STOP'), ENT_QUOTES, 'UTF-8'); ?>
                </button>
                <label class="flexevtl-m-btn flexevtl-m-btn-secondary flexevtl-m-photo-lbl">
                    <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_PHOTO'), ENT_QUOTES, 'UTF-8'); ?>
                    <input type="file" accept="image/*" capture="environment" class="flexevtl-photo-input" hidden>
                </label>
            </div>

            <div class="flexevtl-video-wrap flexevtl-m-video" style="display:none;">
                <video playsinline muted></video>
                <canvas style="display:none;"></canvas>
            </div>

            <div class="flexevtl-scan-output flexevtl-m-verdict" role="status" aria-live="polite" style="display:none;"></div>

            <div class="flexevtl-m-manual">
                <label class="flexevtl-m-label" for="flexevtl-m-manual-code"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_MANUAL'), ENT_QUOTES, 'UTF-8'); ?></label>
                <div class="flexevtl-m-manual-row">
                    <input id="flexevtl-m-manual-code"
                           type="text"
                           class="flexevtl-m-input"
                           name="manual_code"
                           placeholder="TKT-2026-DEMO01">
                    <button type="button" class="flexevtl-m-btn flexevtl-m-btn-secondary flexevtl-manual-btn">
                        <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_VERIFY'), ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
