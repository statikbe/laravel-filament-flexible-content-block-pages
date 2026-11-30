<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Http\Controllers\Concerns;

use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\SEOTools;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Settings;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasIntroAttribute;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasPageAttributes;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasSEOAttributes;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasSEORobotsAttributes;

trait HasBasicSeoSupport
{
    protected function getSettingsTitle(): string
    {
        return flexiblePagesSetting(Settings::SETTING_SITE_TITLE, app()->getLocale(), config('app.name'));
    }

    /**
     * @phpstan-param HasSEOAttributes&HasPageAttributes&HasIntroAttribute&object{title: string|null, intro: string|null, seo_keywords: array<string>|null} $page
     */
    protected function setBasicSEO(HasSEOAttributes&HasPageAttributes&HasIntroAttribute $page): void
    {
        $title = $this->getValidText($page->getSEOTitle()) ?? $this->getValidText($page->getTitle()) ?? $this->getSettingsTitle();
        SEOTools::setTitle($title.$this->getSEOTitlePostfix(), false);
        SEOTools::setDescription(($this->getValidText($page->getSEODescription()) ?? strip_tags($page->getIntro())));
        SEOTools::opengraph()->setUrl(url()->current());

        if ($page->seo_keywords) {
            SEOMeta::setKeywords($page->seo_keywords);
        }

        $this->setSEORobots($page);
    }

    /**
     * Sets the robots meta tag for models with the noindex and nofollow SEO fields. When no flag is set,
     * the robots meta tag is left untouched, so the SEOTools default from the config still applies.
     */
    protected function setSEORobots(object $model): void
    {
        if ($model instanceof HasSEORobotsAttributes && $robots = $model->getSEORobots()) {
            SEOMeta::setRobots($robots);
        }
    }

    protected function getValidText(?string $title): ?string
    {
        if (! $title) {
            return null;
        }

        if (empty(trim($title))) {
            return null;
        }

        return trim($title);
    }

    protected function getSEOTitlePostfix(): string
    {
        return sprintf(' | %s', flexiblePagesSetting(Settings::SETTING_SITE_TITLE));
    }
}
