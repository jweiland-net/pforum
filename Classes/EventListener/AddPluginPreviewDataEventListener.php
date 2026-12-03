<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/pforum.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Pforum\EventListener;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\Event\PageContentPreviewRenderingEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Domain\Record;

/**
 * Prepares the data of the preview of the Forum plugin in the page module.
 * The preview itself is the Fluid template of page TSconfig
 * "mod.web_layout.tt_content.preview.pforum_forum", rendered by TYPO3. The
 * record of the template gets the property "pforum" with:
 *
 * - settings: the settings of the FlexForm
 * - detailPageTitle: the title of the detail page. The relations of a
 *   FlexForm are not resolved by TYPO3.
 */
#[AsEventListener(
    identifier: 'pforum/add-plugin-preview-data',
    before: 'typo3-backend/fluid-preview/content',
)]
final readonly class AddPluginPreviewDataEventListener
{
    private const CTYPE = 'pforum_forum';

    public function __construct(
        private FlexFormTools $flexFormTools,
    ) {}

    public function __invoke(PageContentPreviewRenderingEvent $event): void
    {
        $record = $event->getRecord();
        if ($event->getTable() !== 'tt_content' || $event->getRecordType() !== self::CTYPE || !$record instanceof Record) {
            return;
        }

        $rawRecord = $record->getRawRecord();
        $settings = $this->getSettings($rawRecord->has('pi_flexform') ? $rawRecord->get('pi_flexform') : '');
        $properties = $record->toArray();
        $properties['pforum'] = [
            'settings' => $settings,
            'detailPageTitle' => $this->getPageTitle($settings['pidOfDetailPage'] ?? 0),
        ];

        $event->setRecord(new Record($rawRecord, $properties, $record->getSystemProperties()));
    }

    /**
     * @return array<string, mixed>
     */
    private function getSettings(mixed $flexForm): array
    {
        $settings = is_string($flexForm) && $flexForm !== ''
            ? $this->flexFormTools->convertFlexFormContentToArray($flexForm)['settings'] ?? []
            : [];

        return is_array($settings) ? $settings : [];
    }

    private function getPageTitle(mixed $uid): string
    {
        $page = is_numeric($uid) && (int)$uid > 0 ? BackendUtility::getRecord('pages', (int)$uid, 'title') : null;

        return (string)($page['title'] ?? '');
    }
}
