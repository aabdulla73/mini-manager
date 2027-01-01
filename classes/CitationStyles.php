<?php

/**
 * @file plugins/generic/miniManager/classes/CitationStyles.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class CitationStyles
 *
 * The citation styles of the OJS plugin «Citation Style Language», used by HowToCite while that plugin is off: the same class, the
 * same files and the same settings, but it is not registered, so that it adds nothing to any page by itself.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\plugins\generic\citationStyleLanguage\CitationStyleLanguagePlugin;
use PKP\core\PKPString;

class CitationStyles extends CitationStyleLanguagePlugin
{
    public function __construct(string $dir)
    {
        parent::__construct();
        $this->pluginPath = $dir;
        $this->pluginCategory = 'generic';
        $this->addLocaleData();
        $this->_registerTemplateResource();
    }

    /** Settings are kept under this name. */
    public function getName()
    {
        return HowToCite::OLD;
    }

    /** OJS 3.4 leaves the authors out of the citations of a journal that never saved these settings. */
    public function getAuthorGroups(int $contextId): array
    {
        return $this->roles($contextId, 'groupAuthor', false);
    }

    public function getTranslatorGroups(int $contextId): array
    {
        return $this->roles($contextId, 'groupTranslator', true);
    }

    private function roles(int $cid, string $name, bool $translators): array
    {
        $l = $this->getSetting($cid, $name);
        return is_array($l) ? array_map('intval', $l) : array_keys(array_filter(HowToCite::groups($cid), fn ($g) => ($g[1] === 'default.groups.name.translator') === $translators));
    }

    /** The styles a reader may choose, the first one first. */
    public function ids(int $cid): array
    {
        $first = $this->getPrimaryStyleName($cid);
        return array_values(array_unique(array_merge([$first], $this->mapCitationIds($this->getEnabledCitationStyles($cid)))));
    }

    public function fileIds(int $cid): array
    {
        return array_values($this->mapCitationIds($this->getEnabledCitationDownloads($cid)));
    }

    /** id => title, of styles and files. */
    public function names(): array
    {
        return array_column(array_merge($this->getCitationStyles(), $this->getCitationDownloads()), 'title', 'id');
    }

    /** File id => its ending. */
    public function ext(): array
    {
        return array_column($this->getCitationDownloads(), 'fileExtension', 'id');
    }

    /** Everything set in the journal that changes a citation. */
    public function key(int $cid): array
    {
        return [$this->ids($cid), $this->fileIds($cid), $this->getSetting($cid, 'publisherLocation'), $this->getAuthorGroups($cid), $this->getTranslatorGroups($cid), @filemtime($this->getPluginPath() . '/version.xml')];
    }

    public function write($request, $art, $pub, $issue, string $id): string
    {
        return trim((string) PKPString::stripUnsafeHtml($this->getCitation($request, $art, $id, $issue ?: null, $pub)));
    }

    /** As downloadCitation() of the plugin writes the file. */
    public function text($request, $art, $pub, $issue, string $id): string
    {
        return str_replace('\n', "\n", trim(PKPString::html2text($this->getCitation($request, $art, $id, $issue ?: null, $pub))));
    }

    /** Does this citation name the day it was read? Such a one is written again on another day. */
    public function dated(string $id, string $html): bool
    {
        $c = $this->getCitationStyleConfig($id);
        return $c && empty($c['useTemplate']) && str_contains((string) $this->loadStyle($c), 'variable="accessed"') && preg_match('/\b0?' . date('j') . '\b/', strip_tags($html)) && str_contains($html, date('Y'));
    }
}
