<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_lyra\local\section;

use local_lyra\local\render_context;
use local_lyra\local\schema;

/**
 * Base class of a Lyra section type.
 *
 * A section type consists of three parts:
 *
 * 1. a class extending this base class (logic and data),
 * 2. a Mustache template (default: <component>/sections/<type>),
 * 3. a JSON schema describing the settings (default: <componentdir>/schemas/<type>.json).
 *
 * Third party plugins register their section classes through the hook
 * \local_lyra\hook\register_sections.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /** @var string Output can be cached for everybody (per language). */
    public const CACHE_SITE = 'site';

    /** @var string Output depends on the user and is never cached. */
    public const CACHE_NONE = 'none';

    /** @var array<string, array> Schema cache per class. */
    private static array $schemas = [];

    /**
     * Constructor.
     *
     * @param array $settings Normalised settings.
     * @param string $variant Layout variant.
     * @param render_context $context Render context.
     */
    public function __construct(
        /** @var array Normalised settings */
        protected array $settings,
        /** @var string Layout variant */
        protected string $variant,
        /** @var render_context Render context */
        protected render_context $context,
    ) {
    }

    /**
     * Section type identifier (lower case letters and digits).
     *
     * @return string
     */
    abstract public static function get_type(): string;

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    abstract public function export_for_template(\renderer_base $output): array;

    /**
     * Frankenstyle component that owns the section (for strings, templates and schema).
     *
     * @return string
     */
    public static function get_component(): string {
        return 'local_lyra';
    }

    /**
     * Human readable name.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('section_' . static::get_type(), static::get_component());
    }

    /**
     * The JSON schema of the settings.
     *
     * @return array Decoded schema with "variants" and "properties".
     */
    public static function get_schema(): array {
        $class = static::class;
        if (!isset(self::$schemas[$class])) {
            $dir = \core_component::get_component_directory(static::get_component());
            $file = $dir . '/schemas/' . static::get_type() . '.json';
            $schema = is_readable($file) ? json_decode(file_get_contents($file), true) : null;
            if (!is_array($schema)) {
                throw new \coding_exception('Missing or invalid schema for section ' . static::get_type());
            }
            self::$schemas[$class] = $schema;
        }
        return self::$schemas[$class];
    }

    /**
     * Available layout variants (first is the default).
     *
     * @return string[]
     */
    public static function get_variants(): array {
        return static::get_schema()['variants'] ?? ['default'];
    }

    /**
     * Normalise settings for this type.
     *
     * @param mixed $settings Raw settings.
     * @return array
     */
    public static function normalise_settings($settings): array {
        return schema::normalise(static::get_schema()['properties'] ?? [], $settings);
    }

    /**
     * Caching scope of the rendered output.
     *
     * @return string One of the CACHE_* constants.
     */
    public function get_cache_scope(): string {
        return self::CACHE_SITE;
    }

    /**
     * Extra cache key parts (beyond revision, section and language).
     *
     * @return array Scalars.
     */
    public function get_cache_key_parts(): array {
        return [];
    }

    /**
     * Whether the section needs a capability to be added (for example custom HTML).
     *
     * @return string|null Capability or null.
     */
    public static function get_required_capability(): ?string {
        return null;
    }

    /**
     * AMD modules with an init() function that this section needs on the page.
     *
     * The renderer requires them on every render, also when the section HTML
     * comes from the cache. Do not use {{#js}} blocks in section templates for
     * this: they are lost on cached renders.
     *
     * @return string[] Module names, for example local_lyra/tabs.
     */
    public function get_amd_modules(): array {
        return [];
    }

    /**
     * Template name.
     *
     * @return string
     */
    public function get_template(): string {
        return static::get_component() . '/sections/' . static::get_type();
    }

    /**
     * Heading tag for the main heading of this section (h1 for the first section of a builder page).
     *
     * @return string "h1" or "h2".
     */
    protected function heading_tag(): string {
        return $this->context->firstheading ? 'h1' : 'h2';
    }

    /**
     * Format plain text from the settings for output (multilang aware, escaped).
     *
     * @param string $text Text.
     * @return string
     */
    protected function text(string $text): string {
        return format_string($text, true, ['context' => $this->context->context]);
    }

    /**
     * Format rich text from the settings (cleaned by the HTML purifier).
     *
     * @param string $html HTML.
     * @return string
     */
    protected function html(string $html): string {
        return format_text($html, FORMAT_HTML, ['context' => $this->context->context, 'noclean' => false, 'para' => false]);
    }

    /**
     * Resolve a URL or image setting.
     *
     * @param string $value Setting value.
     * @return string Absolute URL or ''.
     */
    protected function url(string $value): string {
        return schema::resolve_url($value, static::get_component());
    }

    /**
     * Common header context (eyebrow, heading, intro) used by most section templates.
     *
     * @return array
     */
    protected function header_context(): array {
        $heading = $this->text($this->settings['heading'] ?? '');
        return [
            'eyebrow' => $this->text($this->settings['eyebrow'] ?? ''),
            'heading' => $heading,
            'hasheading' => $heading !== '',
            'headingtag' => $this->heading_tag(),
            'headingid' => $this->context->uid . '-h',
            'intro' => $this->text($this->settings['intro'] ?? ''),
        ];
    }

    /**
     * Button context for a label/url pair.
     *
     * @param string $labelkey Setting with the label.
     * @param string $urlkey Setting with the URL.
     * @return array|null
     */
    protected function button(string $labelkey, string $urlkey): ?array {
        $label = $this->text($this->settings[$labelkey] ?? '');
        $url = $this->url($this->settings[$urlkey] ?? '');
        return ($label !== '' && $url !== '') ? ['label' => $label, 'url' => $url] : null;
    }
}
