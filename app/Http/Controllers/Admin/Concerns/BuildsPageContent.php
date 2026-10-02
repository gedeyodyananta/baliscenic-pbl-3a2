<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;

trait BuildsPageContent
{
    protected function cleanRepeater(?array $rows): array
    {
        if (!$rows) {
            return [];
        }

        return array_values(array_filter(array_map(function ($row) {
            if (!is_array($row)) {
                return null;
            }

            return array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row);
        }, $rows), fn ($row) => $row && array_filter($row, fn ($v) => $v !== '' && $v !== null)));
    }

    protected function linesFromRequest(?string $text): array
    {
        return $this->linesToArray($text);
    }

    protected function applySeoPatch(array &$patch, Request $request): void
    {
        if ($request->has('seo_title')) {
            $patch['seo']['title'] = $request->input('seo_title');
        }
        if ($request->has('seo_description')) {
            $patch['seo']['meta_description'] = $request->input('seo_description');
        }
    }

    protected function applyIntroPatch(array &$patch, Request $request): void
    {
        foreach (['intro_label' => 'label', 'intro_title' => 'title', 'intro_subtitle' => 'subtitle', 'intro_hero_image' => 'hero_image', 'intro_tagline' => 'tagline'] as $field => $key) {
            if ($request->has($field)) {
                $patch['intro'][$key] = $request->input($field);
            }
        }
    }

    protected function applyFaqsPatch(array &$patch, Request $request): void
    {
        if ($request->has('faqs')) {
            $patch['faqs'] = $this->cleanRepeater($request->input('faqs'));
        }
    }

    protected function applySectionHeaders(array &$patch, Request $request, array $map): void
    {
        foreach ($map as $section => $fields) {
            foreach ($fields as $field => $key) {
                if ($request->has($field)) {
                    $patch[$section][$key] = $request->input($field);
                }
            }
        }
    }

    protected function buildHomePatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);
        $this->applyIntroPatch($patch, $request);

        foreach (['hero_video' => 'video', 'hero_title_line1' => 'title_line1', 'hero_title_line2' => 'title_line2', 'hero_title_gold' => 'title_gold'] as $field => $key) {
            if ($request->has($field)) {
                $patch['hero'][$key] = $request->input($field);
            }
        }
        if ($request->has('intro_subtitle')) {
            $patch['hero']['subtitle'] = $request->input('intro_subtitle');
        }
        if ($request->has('intro_label')) {
            $patch['hero']['label'] = $request->input('intro_label');
        }

        if ($request->has('stats')) {
            $patch['stats'] = $this->cleanRepeater($request->input('stats'));
        }

        $aboutFields = [
            'about_label' => 'label', 'about_title' => 'title', 'about_lead' => 'lead',
            'about_text' => 'text', 'about_story' => 'story', 'about_badge_num' => 'badge_num',
            'about_badge_txt' => 'badge_txt', 'about_award_txt' => 'award_txt',
            'about_award_sub' => 'award_sub', 'about_image_main' => 'image_main',
            'about_image_accent' => 'image_accent',
        ];
        foreach ($aboutFields as $field => $key) {
            if ($request->has($field)) {
                $patch['about'][$key] = $request->input($field);
            }
        }
        if ($request->has('pillars')) {
            $patch['about']['pillars'] = $this->cleanRepeater($request->input('pillars'));
        }

        $this->applySectionHeaders($patch, $request, [
            'services' => ['services_label' => 'label', 'services_title' => 'title', 'services_subtitle' => 'subtitle'],
            'commitment' => ['commitment_label' => 'label', 'commitment_title' => 'title', 'commitment_subtitle' => 'subtitle'],
            'why' => ['why_label' => 'label', 'why_title' => 'title', 'why_subtitle' => 'subtitle'],
            'featured_tours' => ['featured_tours_label' => 'label', 'featured_tours_title' => 'title', 'featured_tours_subtitle' => 'subtitle'],
            'day_tours' => ['day_tours_label' => 'label', 'day_tours_title' => 'title', 'day_tours_subtitle' => 'subtitle'],
            'destinations' => ['destinations_label' => 'label', 'destinations_title' => 'title', 'destinations_subtitle' => 'subtitle'],
            'experiences' => ['experiences_label' => 'label', 'experiences_title' => 'title', 'experiences_subtitle' => 'subtitle'],
            'testimonials' => ['testimonials_label' => 'label', 'testimonials_title' => 'title'],
            'gallery' => ['gallery_label' => 'label', 'gallery_title' => 'title', 'gallery_subtitle' => 'subtitle'],
            'cta' => ['cta_label' => 'label', 'cta_title' => 'title', 'cta_subtitle' => 'subtitle'],
        ]);

        $repeaters = [
            'services' => 'services',
            'commitment' => 'commitments',
            'why' => 'why_items',
            'destinations' => 'destination_cards',
            'experiences' => 'experience_cards',
            'testimonials' => 'testimonials',
            'gallery' => 'gallery',
        ];
        foreach ($repeaters as $section => $input) {
            if ($request->has($input)) {
                $patch[$section]['items'] = $this->cleanRepeater($request->input($input));
            }
        }

        if ($request->has('testimonials_bg')) {
            $patch['testimonials']['background'] = $request->input('testimonials_bg');
        }
        if ($request->has('cta_image')) {
            $patch['cta']['image'] = $request->input('cta_image');
        }
        if ($request->has('cta_trust')) {
            $rows = $this->cleanRepeater($request->input('cta_trust'));
            $patch['cta']['trust'] = array_values(array_filter(array_column($rows, 'text')));
        }

        return $patch;
    }

    protected function buildAboutPatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);
        $this->applyIntroPatch($patch, $request);

        if ($request->has('stats')) {
            $patch['stats'] = $this->cleanRepeater($request->input('stats'));
        }

        $storyFields = [
            'story_heading' => 'heading', 'story_quote' => 'quote', 'story_quote_author' => 'quote_author',
            'story_established' => 'established', 'story_image_main' => 'images.main', 'story_image_accent' => 'images.accent',
        ];
        foreach ($storyFields as $field => $key) {
            if ($request->has($field)) {
                if (str_contains($key, '.')) {
                    [$a, $b] = explode('.', $key);
                    $patch['story'][$a][$b] = $request->input($field);
                } else {
                    $patch['story'][$key] = $request->input($field);
                }
            }
        }
        if ($request->has('story_paragraphs')) {
            $patch['story']['paragraphs'] = $this->linesFromRequest($request->input('story_paragraphs'));
        }

        $founderFields = [
            'founder_name' => 'name', 'founder_role' => 'role', 'founder_experience' => 'experience',
            'founder_image' => 'image', 'founder_quote' => 'quote',
        ];
        foreach ($founderFields as $field => $key) {
            if ($request->has($field)) {
                $patch['founder'][$key] = $request->input($field);
            }
        }
        if ($request->has('founder_bio')) {
            $patch['founder']['bio'] = $this->linesFromRequest($request->input('founder_bio'));
        }

        foreach (['mission', 'vision'] as $block) {
            foreach (['title', 'subtitle', 'text'] as $key) {
                $field = "{$block}_{$key}";
                if ($request->has($field)) {
                    $patch[$block][$key] = $request->input($field);
                }
            }
            $pointsField = "{$block}_points";
            if ($request->has($pointsField)) {
                $patch[$block]['points'] = $this->linesFromRequest($request->input($pointsField));
            }
        }

        $this->applySectionHeaders($patch, $request, [
            'services' => ['services_title' => 'title', 'services_heading' => 'heading', 'services_subtitle' => 'subtitle'],
            'commitments' => ['commitments_title' => 'title', 'commitments_heading' => 'heading', 'commitments_subtitle' => 'subtitle'],
            'why_us' => ['why_us_title' => 'title', 'why_us_heading' => 'heading', 'why_us_subtitle' => 'subtitle'],
            'network' => ['network_title' => 'title', 'network_heading' => 'heading', 'network_subtitle' => 'subtitle'],
            'cta' => ['cta_title' => 'title', 'cta_subtitle' => 'subtitle'],
        ]);

        if ($request->has('service_cards')) {
            $patch['services']['items'] = $this->cleanRepeater($request->input('service_cards'));
        }
        if ($request->has('commitment_cards')) {
            $patch['commitments']['items'] = $this->cleanRepeater($request->input('commitment_cards'));
        }
        if ($request->has('why_us_cards')) {
            $patch['why_us']['items'] = $this->cleanRepeater($request->input('why_us_cards'));
        }
        if ($request->has('network_items')) {
            $patch['network']['items'] = $this->cleanRepeater($request->input('network_items'));
        }
        if ($request->has('cta_image')) {
            $patch['cta']['image'] = $request->input('cta_image');
        }
        if ($request->has('cta_trust')) {
            $rows = $this->cleanRepeater($request->input('cta_trust'));
            $patch['cta']['trust'] = array_values(array_filter(array_column($rows, 'text')));
        }

        return $patch;
    }

    protected function buildContactPatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);
        $this->applyIntroPatch($patch, $request);
        $this->applyFaqsPatch($patch, $request);

        foreach (['office_title' => 'title', 'office_description' => 'description', 'office_hours_title' => 'hours_title', 'office_hours' => 'hours', 'office_hours_note' => 'hours_note', 'office_map_embed' => 'map_embed', 'office_side_image' => 'side_image'] as $field => $key) {
            if ($request->has($field)) {
                $patch['office'][$key] = $request->input($field);
            }
        }

        if ($request->has('whatsapp_title')) {
            $patch['whatsapp']['title'] = $request->input('whatsapp_title');
        }
        if ($request->has('whatsapp_text')) {
            $patch['whatsapp']['text'] = $request->input('whatsapp_text');
        }

        if ($request->has('trust_items')) {
            $patch['trust'] = $this->cleanRepeater($request->input('trust_items'));
        }

        return $patch;
    }

    protected function buildPlanPatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);
        $this->applyIntroPatch($patch, $request);
        $this->applyFaqsPatch($patch, $request);

        if ($request->has('success_title')) {
            $patch['success']['title'] = $request->input('success_title');
        }
        if ($request->has('success_message')) {
            $patch['success']['message'] = $request->input('success_message');
        }

        foreach (['sidebar_title' => 'title', 'sidebar_image' => 'image', 'sidebar_quote' => 'quote', 'sidebar_quote_author' => 'quote_author'] as $field => $key) {
            if ($request->has($field)) {
                $patch['sidebar'][$key] = $request->input($field);
            }
        }

        if ($request->has('interests')) {
            $patch['interests'] = $this->linesFromRequest($request->input('interests'));
        }

        return $patch;
    }

    protected function buildJourneysPatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);
        $this->applyFaqsPatch($patch, $request);

        if ($request->has('intro_title')) {
            $patch['intro']['title'] = $request->input('intro_title');
        }
        if ($request->has('intro_subtitle')) {
            $patch['intro']['subtitle'] = $request->input('intro_subtitle');
        }
        if ($request->has('intro_hero_image')) {
            $patch['intro']['hero_image'] = $request->input('intro_hero_image');
        }

        if ($request->has('stats')) {
            $patch['stats'] = $this->cleanRepeater($request->input('stats'));
        }
        if ($request->has('featured_slugs')) {
            $patch['featured_slugs'] = $this->linesFromRequest($request->input('featured_slugs'));
        }

        if ($request->has('why_us_items')) {
            $patch['why_us'] = $this->cleanRepeater($request->input('why_us_items'));
        }

        return $patch;
    }

    protected function buildExperiencesPatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);

        if ($request->has('intro_title')) {
            $patch['intro']['title'] = $request->input('intro_title');
        }
        if ($request->has('intro_subtitle')) {
            $patch['intro']['subtitle'] = $request->input('intro_subtitle');
        }

        if ($request->has('why_us_items')) {
            $patch['why_us'] = $this->cleanRepeater($request->input('why_us_items'));
        }

        return $patch;
    }

    protected function buildDestinationsPatch(Request $request): array
    {
        $patch = [];
        $this->applySeoPatch($patch, $request);
        $this->applyIntroPatch($patch, $request);

        if ($request->has('why_visit')) {
            $patch['why_visit'] = $this->cleanRepeater($request->input('why_visit'));
        }

        return $patch;
    }

    protected function buildPatchForSlug(string $slug, Request $request): array
    {
        return match ($slug) {
            'home' => $this->buildHomePatch($request),
            'about' => $this->buildAboutPatch($request),
            'contact' => $this->buildContactPatch($request),
            'plan' => $this->buildPlanPatch($request),
            'journeys' => $this->buildJourneysPatch($request),
            'experiences' => $this->buildExperiencesPatch($request),
            'destinations' => $this->buildDestinationsPatch($request),
            default => [],
        };
    }
}
