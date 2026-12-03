<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Site\View\Events;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketPdfHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

class HtmlView extends BaseHtmlView
{
    public array $events = [];
    public ?object $selectedEvent = null;
    public array $categories = [];
    public string $flxLang = '';
    public string $defaultLogo = '';
    public string $scannerUrl = '';

    public function display($tpl = null): void
    {
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        $app               = Factory::getApplication();
        $input             = $app->getInput();
        $this->flxLang     = strtolower(substr((string) $input->getCmd('flx_lang', ''), 0, 2));
        $this->defaultLogo = TicketStoreHelper::getConfig('default_logo', 'media/com_flexext_event_tickets/images/default-logo.png');
        $langSuffix        = $this->flxLang !== '' ? '&flx_lang=' . rawurlencode($this->flxLang) : '';
        $this->scannerUrl  = TicketStoreHelper::resolveSiteRoute('com_flexext_event_tickets', 'scanner', $langSuffix);

        $doc = $app->getDocument();
        $wa  = $doc->getWebAssetManager();
        $wa->registerAndUseStyle('com_flexext_event_tickets.css', 'media/com_flexext_event_tickets/css/tickets.css', ['version' => '1.3.5']);
        $wa->registerAndUseScript('com_flexext_event_tickets.front', 'media/com_flexext_event_tickets/js/tickets-front.js', ['version' => '1.3.5'], ['defer' => true]);

        $ajaxUrl = rtrim(Uri::root(), '/') . '/index.php?option=com_flexext_event_tickets&task=ajaxDispatch&format=raw';
        $cfgJson = json_encode([
            'ajaxUrl'  => $ajaxUrl,
            'csrfName' => Session::getFormToken(),
            'flxLang'  => $this->flxLang,
        ], JSON_UNESCAPED_SLASHES);
        $wa->addInlineScript('window.flexevtpFront = ' . $cfgJson . ';', ['position' => 'before'], [], ['com_flexext_event_tickets.front']);

        $db  = TicketStoreHelper::db();
        $qEv = $db->getQuery(true)
            ->select('e.*, (SELECT COUNT(*) FROM ' . $db->quoteName('#__flexext_evtickets_items', 'ti') . ' WHERE ti.event_id = e.id) AS sold_count')
            ->from($db->quoteName('#__flexext_evtickets_events', 'e'))
            ->where($db->quoteName('e.status') . ' = ' . $db->quote('published'))
            ->order('e.id ASC');
        $this->events = (array) $db->setQuery($qEv)->loadObjectList();

        $cats = [];
        foreach ($this->events as $ev) {
            $c = trim((string) $ev->category);
            if ($c !== '' && !in_array($c, $cats, true)) {
                $cats[] = $c;
            }
        }
        $this->categories = $cats;

        $selId = $input->getInt('event_id', 0);
        foreach ($this->events as $ev) {
            if ((int) $ev->id === $selId) {
                $this->selectedEvent = $ev;
                break;
            }
        }
        if (!$this->selectedEvent && !empty($this->events)) {
            $this->selectedEvent = $this->events[0];
        }

        if ($this->selectedEvent) {
            $selDesc = trim((string) ($this->selectedEvent->description ?? ''));
            if ($selDesc !== '') {
                $doc->setDescription($selDesc);
                $doc->setMetaData('og:description', $selDesc, 'property');
            }
            $doc->setMetaData('og:title', (string) $this->selectedEvent->title, 'property');
            $doc->setMetaData('og:type', 'website', 'property');
            $selImg = TicketStoreHelper::resolvePublicGraphicUrl((string) ($this->selectedEvent->banner_url ?? ''));
            if ($selImg !== '') {
                $doc->setMetaData('og:image', $selImg, 'property');
            }
        }
        $schemaJson = TicketStoreHelper::buildEventsSchemaJson($this->events);
        if ($schemaJson !== '' && method_exists($doc, 'addCustomTag')) {
            $doc->addCustomTag('<script type="application/ld+json">' . $schemaJson . '</script>');
        }

        parent::display($tpl);
    }
}
