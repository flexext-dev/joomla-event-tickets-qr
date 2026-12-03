<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketPdfHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

$basePage = Route::_('index.php?option=com_flexext_event_tickets&view=events', false);
$joinCh   = strpos($basePage, '?') !== false ? '&' : '?';
$langSuf  = $this->flxLang !== '' ? '&flx_lang=' . rawurlencode($this->flxLang) : '';
?>
<div class="flexevtp-catalog-wrap">
    <div class="flexevtp-subpage-bar">
        <div>
            <h2 style="margin:0;"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_HEADING'), ENT_QUOTES, 'UTF-8'); ?></h2>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($this->scannerUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_OPEN_SCANNER'), ENT_QUOTES, 'UTF-8'); ?></a>
            <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($basePage . $joinCh . 'flx_lang=en', ENT_QUOTES, 'UTF-8'); ?>">EN</a>
            <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($basePage . $joinCh . 'flx_lang=pl', ENT_QUOTES, 'UTF-8'); ?>">PL</a>
        </div>
    </div>

    <?php if (!empty($this->categories)) : ?>
    <div class="flexevtp-cat-pills">
        <button type="button" class="flexevtp-cat-pill is-active" data-cat="all"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_ALL_CATS'), ENT_QUOTES, 'UTF-8'); ?></button>
        <?php foreach ($this->categories as $cat) : ?>
            <button type="button" class="flexevtp-cat-pill" data-cat="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="flexevtp-events-grid">
    <?php foreach ($this->events as $ev) :
        $rem    = max(0, (int) $ev->capacity - (int) ($ev->sold_count ?? 0));
        $accBg  = !empty($ev->accent_color) ? (string) $ev->accent_color : '#0F56B3';
        $accFg  = TicketPdfHelper::readableTextColor($accBg);
        $evUrl  = Route::_('index.php?option=com_flexext_event_tickets&view=events&event_id=' . (int) $ev->id . $langSuf, false) . '#flexevtp-checkout';
        $banUrl = TicketStoreHelper::resolvePublicGraphicUrl((string) ($ev->banner_url ?? ''));
    ?>
        <div class="flexevtp-event-card" data-cat="<?php echo htmlspecialchars((string) $ev->category, ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($banUrl !== '') : ?>
                <div class="flexevtp-card-cover">
                    <img src="<?php echo htmlspecialchars($banUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string) $ev->title, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                </div>
            <?php endif; ?>
            <div class="flexevtp-event-card-top" style="background-color:<?php echo htmlspecialchars($accBg, ENT_QUOTES, 'UTF-8'); ?>;color:<?php echo htmlspecialchars($accFg, ENT_QUOTES, 'UTF-8'); ?>;">
                <div style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;"><?php echo htmlspecialchars((string) $ev->category . ' • ' . $ev->event_date, ENT_QUOTES, 'UTF-8'); ?></div>
                <h3 style="margin:6px 0 0;font-size:17px;color:inherit;"><?php echo htmlspecialchars((string) $ev->title, ENT_QUOTES, 'UTF-8'); ?></h3>
            </div>
            <div class="flexevtp-event-card-body">
                <div>
                    <div class="flexevtl-muted" style="font-size:13.5px;margin-bottom:8px;"><?php echo htmlspecialchars((string) $ev->venue, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php if (!empty($ev->description)) : ?>
                        <p style="margin:0 0 12px;font-size:13.5px;"><?php echo htmlspecialchars((string) $ev->description, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding-top:10px;border-top:1px solid var(--flexevtl-border);">
                    <div>
                        <div style="font-weight:800;font-size:15px;">
                            <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_FREE'), ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="flexevtl-muted" style="font-size:12px;"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_SEATS_LEFT') . ' ' . $rem, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <a class="flexevtl-btn flexevtl-btn-sm" href="<?php echo htmlspecialchars($evUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_CHOOSE'), ENT_QUOTES, 'UTF-8'); ?></a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<?php if ($this->selectedEvent) :
    $sel = $this->selectedEvent;
?>
<div id="flexevtp-checkout" class="flexevtl-box">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:16px;">
        <div>
            <span class="flexevtl-badge flexevtl-badge-info"><?php echo htmlspecialchars((string) $sel->category . ' • ' . $sel->event_date, ENT_QUOTES, 'UTF-8'); ?></span>
            <h3 style="margin:8px 0 4px;font-size:21px;"><?php echo htmlspecialchars((string) $sel->title, ENT_QUOTES, 'UTF-8'); ?></h3>
            <div class="flexevtl-muted"><?php echo htmlspecialchars((string) $sel->venue . (!empty($sel->venue_address) ? ' — ' . $sel->venue_address : ''), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    </div>

    <form class="flexevtl-reg-form"
          data-currency="<?php echo htmlspecialchars((string) $sel->currency, ENT_QUOTES, 'UTF-8'); ?>"
          data-seating-mode="general"
          data-max-per-order="<?php echo max(1, (int) $sel->max_per_order); ?>">
        <input type="hidden" name="event_id" value="<?php echo (int) $sel->id; ?>">
        <input type="hidden" name="tier_index" value="0">

        <h4><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_SELECT_TIER'), ENT_QUOTES, 'UTF-8'); ?></h4>
        <div class="flexevtp-tier-cards">
            <div class="flexevtp-tier-option is-selected">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                    <div><strong>Free RSVP Pass</strong></div>
                    <strong><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_FREE'), ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div class="flexevtl-muted" style="font-size:12.5px;margin-top:6px;">General Admission RSVP</div>
            </div>
        </div>

        <div class="flexevtp-grid-3">
            <div class="flexevtl-field">
                <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_NAME'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input type="text" class="flexevtl-input" name="attendee_name" required placeholder="Emily Carter">
            </div>
            <div class="flexevtl-field">
                <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_EMAIL'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input type="email" class="flexevtl-input" name="attendee_email" required placeholder="emily.carter@company.com">
            </div>
            <div class="flexevtl-field">
                <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_QTY'), ENT_QUOTES, 'UTF-8'); ?></label>
                <select class="flexevtl-select" name="qty">
                <?php for ($q = 1; $q <= max(1, (int) $sel->max_per_order); $q++) : ?>
                    <option value="<?php echo $q; ?>"><?php echo $q; ?></option>
                <?php endfor; ?>
                </select>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:12px;padding-top:14px;border-top:1px solid var(--flexevtl-border);">
            <div style="font-size:17px;font-weight:800;">
                <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_TOTAL'), ENT_QUOTES, 'UTF-8'); ?> <span class="flexevtp-live-total">0.00 <?php echo htmlspecialchars((string) $sel->currency, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <button type="submit" class="flexevtl-btn"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FE_SUBMIT'), ENT_QUOTES, 'UTF-8'); ?></button>
        </div>
    </form>
    <div class="flexevtl-pass-output" style="display:none;"></div>
</div>
<?php endif; ?>
