<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketPdfHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

class DisplayController extends BaseController
{
    protected $default_view = 'studio';

    public function display($cachable = false, $urlparams = [])
    {
        TicketStoreHelper::ensureSchema();
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        return parent::display($cachable, $urlparams);
    }

    public function saveEvent(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
        $app = Factory::getApplication();
        TicketStoreHelper::ensureSchema();
        $db    = TicketStoreHelper::db();
        $input = $app->getInput();

        $eventId = $input->getInt('event_id', 0);
        if ($eventId <= 0) {
            $qCnt = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__flexext_evtickets_events'));
            if ((int) $db->setQuery($qCnt)->loadResult() >= 2) {
                $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_ERR_FREE_LIMIT'), 'warning');
                $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=events', false));
                return;
            }
        }

        $title        = trim((string) $input->getString('title', ''));
        $subtitle     = trim((string) $input->getString('subtitle', ''));
        $category     = trim((string) $input->getString('category', 'Conference'));
        $status       = in_array($input->getString('status', 'published'), ['published', 'draft'], true) ? $input->getString('status', 'published') : 'published';
        $eventDate    = trim((string) $input->getString('event_date', ''));
        $endDate      = trim((string) $input->getString('end_date', ''));
        $doorsOpen    = trim((string) $input->getString('doors_open', ''));
        $venue        = trim((string) $input->getString('venue', ''));
        $venueAddress = trim((string) $input->getString('venue_address', ''));
        $organizer    = trim((string) $input->getString('organizer', ''));
        $capacity     = max(1, $input->getInt('capacity', 150));
        $maxPerOrder  = max(1, min(10, $input->getInt('max_per_order', 4)));
        $currency     = strtoupper(trim((string) $input->getString('currency', 'EUR')));
        $gatePin      = trim((string) $input->getString('gate_pin', '2026'));
        $accentColor  = trim((string) $input->getString('accent_color', '#0F56B3'));
        $bannerUrl    = trim((string) $input->getString('banner_url', ''));
        $description  = trim((string) $input->getString('description', ''));
        $ticketNote   = trim((string) $input->getString('ticket_note', ''));

        if ($title === '') {
            $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_ERR_TITLE_REQ'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=editor', false));
            return;
        }

        $row = (object) [
            'title'         => $title,
            'subtitle'      => $subtitle,
            'category'      => $category !== '' ? $category : 'Conference',
            'status'        => $status,
            'event_date'    => $eventDate,
            'end_date'      => $endDate,
            'doors_open'    => $doorsOpen,
            'venue'         => $venue,
            'venue_address' => $venueAddress,
            'organizer'     => $organizer,
            'capacity'      => $capacity,
            'max_per_order' => $maxPerOrder,
            'price'         => 0.00,
            'currency'      => $currency !== '' ? $currency : 'EUR',
            'gate_pin'      => $gatePin !== '' ? $gatePin : '2026',
            'accent_color'  => preg_match('/^#[0-9A-Fa-f]{6}$/', $accentColor) ? $accentColor : '#0F56B3',
            'banner_url'    => $bannerUrl,
            'description'   => $description,
            'ticket_note'   => $ticketNote,
        ];

        if ($eventId > 0) {
            $row->id = $eventId;
            $db->updateObject('#__flexext_evtickets_events', $row, 'id');
        } else {
            $row->created_at = gmdate('Y-m-d H:i:s');
            $db->insertObject('#__flexext_evtickets_events', $row);
        }

        $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_MSG_EVENT_SAVED'), 'message');
        $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=events', false));
    }

    public function deleteEvent(): void
    {
        Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));
        $app     = Factory::getApplication();
        $eventId = $app->getInput()->getInt('event_id', 0);
        if ($eventId > 0) {
            $db = TicketStoreHelper::db();
            $q1 = $db->getQuery(true)->delete($db->quoteName('#__flexext_evtickets_events'))->where('id = ' . (int) $eventId);
            $db->setQuery($q1)->execute();
            $q2 = $db->getQuery(true)->delete($db->quoteName('#__flexext_evtickets_items'))->where('event_id = ' . (int) $eventId);
            $db->setQuery($q2)->execute();
            $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_MSG_EVENT_DELETED'), 'message');
        }
        $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=events', false));
    }

    public function toggleCheckin(): void
    {
        Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));
        $app      = Factory::getApplication();
        $ticketId = $app->getInput()->getInt('ticket_id', 0);
        if ($ticketId > 0) {
            $db = TicketStoreHelper::db();
            $q  = $db->getQuery(true)->select('*')->from($db->quoteName('#__flexext_evtickets_items'))->where('id = ' . (int) $ticketId);
            $tk = $db->setQuery($q)->loadObject();
            if ($tk) {
                $upd = (object) [
                    'id'              => (int) $tk->id,
                    'checked_in_at'   => empty($tk->checked_in_at) ? gmdate('Y-m-d H:i:s') : null,
                    'checked_in_gate' => empty($tk->checked_in_at) ? 'Admin Check-In' : '',
                ];
                $db->updateObject('#__flexext_evtickets_items', $upd, 'id', true);
                $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_MSG_CHECKIN_TOGGLED'), 'message');
            }
        }
        $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=tickets', false));
    }

    public function deleteTicket(): void
    {
        Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));
        $app      = Factory::getApplication();
        $ticketId = $app->getInput()->getInt('ticket_id', 0);
        if ($ticketId > 0) {
            $db = TicketStoreHelper::db();
            $q  = $db->getQuery(true)->delete($db->quoteName('#__flexext_evtickets_items'))->where('id = ' . (int) $ticketId);
            $db->setQuery($q)->execute();
            $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_MSG_TICKET_DELETED'), 'message');
        }
        $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=tickets', false));
    }

    public function exportCsv(): void
    {
        Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));
        $app     = Factory::getApplication();
        $eventId = $app->getInput()->getInt('filter_event', 0);
        $db      = TicketStoreHelper::db();
        $q       = $db->getQuery(true)
            ->select('t.*, e.title AS event_title')
            ->from($db->quoteName('#__flexext_evtickets_items', 't'))
            ->join('LEFT', $db->quoteName('#__flexext_evtickets_events', 'e') . ' ON e.id = t.event_id')
            ->order('t.id DESC');
        if ($eventId > 0) {
            $q->where('t.event_id = ' . (int) $eventId);
        }
        $rows = (array) $db->setQuery($q)->loadObjectList();

        $app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $app->setHeader('Content-Disposition', 'attachment; filename="event-rsvp-' . gmdate('Ymd-His') . '.csv"', true);
        $app->sendHeaders();

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, chr(239) . chr(187) . chr(191));
            fputcsv($out, ['ID', 'Order Ref', 'Ticket Code', 'Event', 'Attendee Name', 'Attendee Email', 'Checked In At', 'Gate', 'Created At']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->id,
                    $r->order_ref,
                    $r->ticket_code,
                    $r->event_title,
                    $r->attendee_name,
                    $r->attendee_email,
                    $r->checked_in_at,
                    $r->checked_in_gate,
                    $r->created_at,
                ]);
            }
            fclose($out);
        }
        $app->close();
    }

    public function saveSettings(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
        $app   = Factory::getApplication();
        $input = $app->getInput();

        $currency    = strtoupper(trim((string) $input->getString('currency', 'EUR')));
        $showCutLine = $input->getInt('show_cut_line', 0) ? '1' : '0';

        TicketStoreHelper::setConfig('currency', $currency !== '' ? $currency : 'EUR');
        TicketStoreHelper::setConfig('show_cut_line', $showCutLine);

        $app->enqueueMessage(Text::_('COM_FLEXEXT_EVENT_TICKETS_MSG_SETTINGS_SAVED'), 'message');
        $this->setRedirect(Route::_('index.php?option=com_flexext_event_tickets&tab=settings', false));
    }
}
