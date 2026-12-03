<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Administrator\View\Studio;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketPdfHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

class HtmlView extends BaseHtmlView
{
    public array $events = [];
    public array $tickets = [];
    public ?object $editEvent = null;
    public string $activeTab = 'events';
    public string $currency = 'EUR';
    public int $showCutLine = 1;

    public function display($tpl = null): void
    {
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        ToolbarHelper::title(Text::_('COM_FLEXEXT_EVENT_TICKETS'), 'ticket-alt');

        $app   = Factory::getApplication();
        $input = $app->getInput();
        $doc   = $app->getDocument();
        $wa    = $doc->getWebAssetManager();
        $wa->registerAndUseStyle('com_flexext_event_tickets.css', 'media/com_flexext_event_tickets/css/tickets.css', ['version' => '1.3.5']);
        $wa->registerAndUseScript('com_flexext_event_tickets.admin', 'media/com_flexext_event_tickets/js/tickets-admin.js', ['version' => '1.3.5'], ['defer' => true]);

        $db  = TicketStoreHelper::db();
        $qEv = $db->getQuery(true)
            ->select('e.*, (SELECT COUNT(*) FROM ' . $db->quoteName('#__flexext_evtickets_items', 'ti') . ' WHERE ti.event_id = e.id) AS sold_count')
            ->from($db->quoteName('#__flexext_evtickets_events', 'e'))
            ->order('e.id ASC');
        $this->events = (array) $db->setQuery($qEv)->loadObjectList();

        $fEvent = $input->getInt('filter_event', 0);
        $fQuery = trim((string) $input->getString('q', ''));
        $qTk    = $db->getQuery(true)
            ->select('t.*, e.title AS event_title')
            ->from($db->quoteName('#__flexext_evtickets_items', 't'))
            ->join('LEFT', $db->quoteName('#__flexext_evtickets_events', 'e') . ' ON e.id = t.event_id')
            ->order('t.id DESC');
        if ($fEvent > 0) {
            $qTk->where('t.event_id = ' . (int) $fEvent);
        }
        if ($fQuery !== '') {
            $like = $db->quote('%' . $db->escape($fQuery, true) . '%');
            $qTk->where('(t.ticket_code LIKE ' . $like . ' OR t.attendee_name LIKE ' . $like . ' OR t.attendee_email LIKE ' . $like . ' OR t.order_ref LIKE ' . $like . ')');
        }
        $this->tickets = (array) $db->setQuery($qTk, 0, 150)->loadObjectList();

        $this->currency    = TicketStoreHelper::getConfig('currency', 'EUR');
        $this->showCutLine = (int) TicketStoreHelper::getConfig('show_cut_line', '1');

        $editId = $input->getInt('edit_event', 0);
        if ($editId > 0) {
            foreach ($this->events as $ev) {
                if ((int) $ev->id === $editId) {
                    $this->editEvent = $ev;
                    break;
                }
            }
        }

        $reqTab = $input->getCmd('tab', '');
        if ($editId > 0 && $reqTab === '') {
            $this->activeTab = 'editor';
        } else {
            $this->activeTab = $reqTab !== '' ? $reqTab : 'events';
        }

        parent::display($tpl);
    }
}
