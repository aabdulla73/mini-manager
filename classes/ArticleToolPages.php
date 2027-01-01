<?php

/**
 * @file plugins/generic/miniManager/classes/ArticleToolPages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ArticleToolPages
 *
 * The pages of four tools that need few settings or none: what each does, and what it finds in the journal. They change nothing but the one setting of the reader.
 */

namespace APP\plugins\generic\miniManager\classes;

trait ArticleToolPages
{
    public function reader($args, $request)
    {
        return $this->show($request, PdfReader::class, fn ($cid) => PdfReader::body($this->plugin, $request, $cid));
    }

    public function highlights($args, $request)
    {
        return $this->show($request, Highlights::class, function ($cid) use ($request) {
            [$body, $css] = Highlights::body($this->plugin, $request, $cid);
            $this->readerCss($request, $css);
            return $body;
        });
    }

    public function crossref($args, $request)
    {
        return $this->show($request, CrossrefReady::class, fn () => CrossrefReady::body($this->plugin, $request));
    }

    public function affiliations($args, $request)
    {
        return $this->show($request, Affiliations::class, fn () => Affiliations::body());
    }

    private function show($request, string $class, callable $body)
    {
        if (!$class::on($this->plugin)) {
            return $this->first($request);
        }
        if (!$this->isManager()) {
            http_response_code(403);
            exit;
        }
        return $this->page($request, $class === CrossrefReady::class ? CrossrefReady::t('title') : $class::title(), $body((int) $request->getContext()->getId()));
    }
}
