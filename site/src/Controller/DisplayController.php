<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketPdfHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

class DisplayController extends BaseController
{
    protected $default_view = 'events';

    public function display($cachable = false, $urlparams = [])
    {
        TicketStoreHelper::ensureSchema();
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        return parent::display($cachable, $urlparams);
    }

    public function pdf(): void
    {
        $app = Factory::getApplication();
        TicketStoreHelper::ensureSchema();
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        $input = $app->getInput();
        $code  = strtoupper(trim((string) $input->getString('code', '')));
        $sig   = strtoupper(trim((string) $input->getString('sig', '')));

        $db = TicketStoreHelper::db();
        $q  = $db->getQuery(true)
            ->select('t.*')
            ->from($db->quoteName('#__flexext_evtickets_items', 't'))
            ->where($db->quoteName('t.ticket_code') . ' = ' . $db->quote($code));
        $row = $db->setQuery($q)->loadObject();

        $user    = $app->getIdentity();
        $isAdmin = $user && $user->authorise('core.manage', 'com_flexext_event_tickets');

        if (!$row || (!$isAdmin && !hash_equals(TicketStoreHelper::signTicket($code, (int) $row->event_id), $sig))) {
            $app->setHeader('Status', '403 Forbidden', true);
            $app->sendHeaders();
            echo 'Invalid or unauthorized ticket signature.';
            $app->close();
            return;
        }

        $qEv = $db->getQuery(true)->select('*')->from($db->quoteName('#__flexext_evtickets_events'))->where('id = ' . (int) $row->event_id);
        $ev  = $db->setQuery($qEv)->loadObject();
        if (!$ev) {
            $app->close();
            return;
        }

        $pdfData = TicketStoreHelper::buildTicketPdfRecord($row, $ev);
        $pdf     = TicketPdfHelper::generatePdf($pdfData);

        $app->setHeader('Content-Type', 'application/pdf', true);
        $app->setHeader('Content-Disposition', 'inline; filename="ticket-' . strtolower($code) . '.pdf"', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $app->sendHeaders();
        echo $pdf;
        $app->close();
    }

    public function ics(): void
    {
        $app = Factory::getApplication();
        TicketStoreHelper::ensureSchema();
        $input = $app->getInput();
        $code  = strtoupper(trim((string) $input->getString('code', '')));
        $sig   = strtoupper(trim((string) $input->getString('sig', '')));

        $db = TicketStoreHelper::db();
        $q  = $db->getQuery(true)
            ->select('t.*, e.title AS event_title, e.event_date, e.venue, e.venue_address')
            ->from($db->quoteName('#__flexext_evtickets_items', 't'))
            ->join('LEFT', $db->quoteName('#__flexext_evtickets_events', 'e') . ' ON e.id = t.event_id')
            ->where($db->quoteName('t.ticket_code') . ' = ' . $db->quote($code));
        $row = $db->setQuery($q)->loadObject();

        if (!$row || !hash_equals(TicketStoreHelper::signTicket($code, (int) $row->event_id), $sig)) {
            $app->setHeader('Status', '403 Forbidden', true);
            $app->sendHeaders();
            echo 'Invalid signature.';
            $app->close();
            return;
        }

        $ics = TicketPdfHelper::generateIcs([
            'ticket_code'   => $code,
            'event_title'   => (string) $row->event_title,
            'event_date'    => (string) $row->event_date,
            'venue'         => (string) $row->venue,
            'venue_address' => (string) $row->venue_address,
            'tier_name'     => (string) $row->tier_name,
        ]);

        $app->setHeader('Content-Type', 'text/calendar; charset=utf-8', true);
        $app->setHeader('Content-Disposition', 'attachment; filename="event-' . strtolower($code) . '.ics"', true);
        $app->sendHeaders();
        echo $ics;
        $app->close();
    }

    public function qrsvg(): void
    {
        $app = Factory::getApplication();
        TicketStoreHelper::ensureSchema();
        $input = $app->getInput();
        $code  = strtoupper(trim((string) $input->getString('code', '')));
        $sig   = strtoupper(trim((string) $input->getString('sig', '')));

        $db = TicketStoreHelper::db();
        $q  = $db->getQuery(true)
            ->select('t.*')
            ->from($db->quoteName('#__flexext_evtickets_items', 't'))
            ->where($db->quoteName('t.ticket_code') . ' = ' . $db->quote($code));
        $row = $db->setQuery($q)->loadObject();

        $user    = $app->getIdentity();
        $isAdmin = $user && $user->authorise('core.manage', 'com_flexext_event_tickets');

        if (!$row || (!$isAdmin && !hash_equals(TicketStoreHelper::signTicket($code, (int) $row->event_id), $sig))) {
            $app->setHeader('Status', '403 Forbidden', true);
            $app->sendHeaders();
            echo 'Invalid signature.';
            $app->close();
            return;
        }

        $payload = TicketStoreHelper::buildQrPayload($code, (int) $row->event_id);
        $svg     = TicketPdfHelper::renderSvg($payload, 5);

        $app->setHeader('Content-Type', 'image/svg+xml; charset=utf-8', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache', true);
        $app->sendHeaders();
        echo $svg;
        $app->close();
    }

    public function ajaxDispatch(): void
    {
        $app = Factory::getApplication();
        TicketStoreHelper::ensureSchema();
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        $input  = $app->getInput();
        $action = $input->getCmd('flx_action', '');

        if (!Session::checkToken('post') && !Session::checkToken('get')) {
            $this->sendJson(false, ['message' => Text::_('JINVALID_TOKEN')]);
            return;
        }

        $db = TicketStoreHelper::db();

        if ($action === 'flexevtp_register_ticket') {
            $eventId = $input->getInt('event_id', 0);
            $qty     = max(1, min(10, $input->getInt('qty', 1)));
            $name    = trim((string) $input->getString('attendee_name', ''));
            $email   = trim((string) $input->getString('attendee_email', ''));

            if ($eventId <= 0 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->sendJson(false, ['message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_ERR_CHECKOUT_FIELDS')]);
                return;
            }

            $qEv = $db->getQuery(true)->select('*')->from($db->quoteName('#__flexext_evtickets_events'))->where('id = ' . (int) $eventId);
            $ev  = $db->setQuery($qEv)->loadObject();
            if (!$ev || $ev->status !== 'published') {
                $this->sendJson(false, ['message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_ERR_EVENT_NOT_FOUND')]);
                return;
            }

            $qty = min($qty, max(1, (int) $ev->max_per_order));

            $qSold = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__flexext_evtickets_items'))->where('event_id = ' . (int) $eventId);
            $sold  = (int) $db->setQuery($qSold)->loadResult();
            if (($sold + $qty) > (int) $ev->capacity) {
                $this->sendJson(false, ['message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_ERR_CAPACITY_EXCEEDED')]);
                return;
            }

            $orderRef   = 'ORD-' . gmdate('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $now        = gmdate('Y-m-d H:i:s');
            $langReq    = strtolower(substr((string) $input->getCmd('flx_lang', ''), 0, 2));
            $langSuffix = ($langReq === 'pl' || $langReq === 'en') ? ('&flx_lang=' . $langReq) : '';
            $baseUrl    = rtrim(Uri::root(), '/') . '/index.php?option=com_flexext_event_tickets';

            $created     = [];
            $emailRowSet = [];
            for ($i = 0; $i < $qty; $i++) {
                $code = 'TKT-' . gmdate('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
                $sig  = TicketStoreHelper::signTicket($code, (int) $ev->id);
                $row  = (object) [
                    'event_id'        => (int) $ev->id,
                    'order_ref'       => $orderRef,
                    'ticket_code'     => $code,
                    'tier_name'       => 'Free RSVP Pass',
                    'unit_price'      => 0.00,
                    'currency'        => (string) $ev->currency,
                    'attendee_name'   => $name,
                    'attendee_email'  => $email,
                    'payment_status'  => 'paid',
                    'payment_method'  => 'free_rsvp',
                    'checked_in_at'   => null,
                    'checked_in_gate' => '',
                    'created_at'      => $now,
                ];
                $db->insertObject('#__flexext_evtickets_items', $row);
                $emailRowSet[] = $row;

                $created[] = [
                    'ticket_code' => $code,
                    'tier_name'   => 'Free RSVP Pass',
                    'sector'      => 'General Admission',
                    'seat_id'     => '',
                    'seat_label'  => '',
                    'is_vip'      => false,
                    'qr_svg'      => TicketPdfHelper::renderSvg(TicketStoreHelper::buildQrPayload($code, (int) $ev->id), 4),
                    'pdf_url'     => $baseUrl . '&task=pdf&format=raw&code=' . rawurlencode($code) . '&sig=' . rawurlencode($sig) . $langSuffix,
                    'ics_url'     => $baseUrl . '&task=ics&format=raw&code=' . rawurlencode($code) . '&sig=' . rawurlencode($sig) . $langSuffix,
                ];
            }

            $emailSent = TicketStoreHelper::sendTicketConfirmationEmail($emailRowSet, $ev);

            $this->sendJson(true, [
                'order_ref'      => $orderRef,
                'event_title'    => $ev->title,
                'event_date'     => $ev->event_date,
                'venue'          => $ev->venue,
                'attendee_name'  => $name,
                'attendee_email' => $email,
                'email_sent'     => $emailSent,
                'total_fmt'      => '0.00 ' . $ev->currency,
                'tickets'        => $created,
            ]);
            return;
        }

        if ($action === 'flexevtp_verify_qr') {
            $raw     = trim((string) $input->getString('qr_payload', ''));
            $pin     = trim((string) $input->getString('gate_pin', ''));
            $eventId = $input->getInt('event_id', 0);

            if ($raw === '') {
                $this->sendJson(false, ['status' => 'invalid', 'message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ERR_EMPTY')]);
                return;
            }

            $code = '';
            $sig  = '';
            if (strpos($raw, 'FLXTKT1:') === 0) {
                $parts = explode(':', $raw);
                $code  = strtoupper(trim($parts[1] ?? ''));
                $sig   = strtoupper(trim($parts[2] ?? ''));
            } else {
                $code = strtoupper(trim($raw));
            }

            $q = $db->getQuery(true)
                ->select('t.*, e.title AS event_title, e.event_date, e.venue, e.gate_pin AS event_pin')
                ->from($db->quoteName('#__flexext_evtickets_items', 't'))
                ->join('LEFT', $db->quoteName('#__flexext_evtickets_events', 'e') . ' ON e.id = t.event_id')
                ->where($db->quoteName('t.ticket_code') . ' = ' . $db->quote($code));
            $tk = $db->setQuery($q)->loadObject();

            if (!$tk) {
                $this->sendJson(false, ['status' => 'not_found', 'message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ERR_NOT_FOUND')]);
                return;
            }

            if ($eventId > 0 && (int) $tk->event_id !== $eventId) {
                $this->sendJson(false, ['status' => 'wrong_event', 'message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ERR_WRONG_EVENT')]);
                return;
            }

            $expectedPin = trim((string) ($tk->event_pin ?? '2026'));
            if ($pin === '' || !hash_equals($expectedPin !== '' ? $expectedPin : '2026', $pin)) {
                $this->sendJson(false, ['status' => 'bad_pin', 'message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ERR_PIN')]);
                return;
            }

            if ($sig !== '' && !hash_equals(TicketStoreHelper::signTicket($code, (int) $tk->event_id), $sig)) {
                $this->sendJson(false, ['status' => 'bad_sig', 'message' => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ERR_SIG')]);
                return;
            }

            if (!empty($tk->checked_in_at)) {
                $this->sendJson(false, [
                    'status'         => 'already_used',
                    'message'        => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_ERR_USED') . ' (' . $tk->checked_in_at . ')',
                    'ticket_code'    => $tk->ticket_code,
                    'attendee_name'  => $tk->attendee_name,
                    'tier_name'      => $tk->tier_name,
                    'sector'         => 'General Admission',
                    'seat_id'        => '',
                    'seat_label'     => '',
                    'event_title'    => $tk->event_title,
                    'checked_in_at'  => $tk->checked_in_at,
                ]);
                return;
            }

            $now = gmdate('Y-m-d H:i:s');
            $upd = (object) [
                'id'              => (int) $tk->id,
                'checked_in_at'   => $now,
                'checked_in_gate' => 'Entrance Gate',
            ];
            $db->updateObject('#__flexext_evtickets_items', $upd, 'id');

            $this->sendJson(true, [
                'status'          => 'admitted',
                'message'         => Text::_('COM_FLEXEXT_EVENT_TICKETS_SCAN_OK_ADMITTED'),
                'ticket_code'     => $tk->ticket_code,
                'attendee_name'   => $tk->attendee_name,
                'attendee_email'  => $tk->attendee_email,
                'tier_name'       => $tk->tier_name,
                'sector'          => 'General Admission',
                'seat_id'         => '',
                'seat_label'      => '',
                'is_vip'          => false,
                'event_title'     => $tk->event_title,
                'checked_in_at'   => $now,
                'checked_in_gate' => 'Entrance Gate',
            ]);
            return;
        }

        $this->sendJson(false, ['message' => 'Unknown action.']);
    }

    private function sendJson(bool $success, array $data): void
    {
        $app = Factory::getApplication();
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->sendHeaders();
        echo json_encode(['success' => $success, 'data' => $data]);
        $app->close();
    }
}
