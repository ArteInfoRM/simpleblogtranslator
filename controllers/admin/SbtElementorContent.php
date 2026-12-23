<?php
/**
 * Translate only known text fields of IQIT Elementor article layouts.
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2009-2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

final class SbtElementorContent
{
    private const FIELDS = [
        'heading' => ['title'],
        'text-editor' => ['editor'],
        'button' => ['text'],
        'image' => ['caption'],
        'image-box' => ['title_text', 'description_text'],
        'icon-box' => ['title_text', 'description_text'],
        'banner' => ['above_title_text', 'title_text', 'description_text', 'button_text'],
        'alert' => ['alert_title', 'alert_description'],
        'counter' => ['title'],
        'progress' => ['title', 'inner_text'],
        'tec-blog-posts' => ['heading_text'],
    ];
    private const REPEATERS = [
        'tabs' => ['tabs', ['tab_title', 'tab_content']],
        'accordion' => ['tabs', ['tab_title', 'tab_content']],
        'toggle' => ['tabs', ['tab_title', 'tab_content']],
        'icon-list' => ['icon_list', ['text']],
        'testimonial' => ['testimonials_list', ['job', 'content']],
    ];

    // Keep markup, code, shortcodes, URLs and placeholders local and byte-for-byte intact.
    private const PROTECTED_TEXT = <<<'REGEX'
~<!--.*?-->|<(script|style|pre|code|textarea|svg|iframe|template)\b[^>]*>.*?</\1\s*>|<(?:[^<>"']++|"[^"]*"|'[^']*')*>|\[[^\]]*\]|\{[^}]*\}|(?:https?://|www\.)[^\s<>]+|[\w.+-]+@[\w.-]+\.[a-z]+|%(?:\d+\$)?[sdf]|%[\w.-]+%~isu
REGEX;

    private array $texts = [];
    private array $fields = [];
    private int $nodes = 0;
    private int $bytes = 0;

    public static function looksStructured(string $content): bool
    {
        return 1 === preg_match('~^\s*(?:<p\b[^>]*>\s*)?[\[{]~i', $content);
    }

    public static function translate(string $content, callable $translate): string
    {
        if (strlen($content) > 4000000) {
            throw new InvalidArgumentException();
        }
        $json = trim($content);
        $wrapped = preg_match('~^(<p\b[^>]*>)(.*)(</p>)$~isD', $json, $parts);
        $layout = json_decode($wrapped ? $parts[2] : $json, false, 64, JSON_THROW_ON_ERROR);
        $reader = new self();
        if (is_array($layout)) {
            $reader->collect($layout);
        } elseif (is_object($layout) && isset($layout->elType)) {
            $reader->collect([$layout]);
        } else {
            throw new InvalidArgumentException();
        }
        if (!$reader->texts) {
            throw new InvalidArgumentException();
        }

        // Validate every batch before returning a layout to the database writer.
        $translated = [];
        $batch = [];
        $length = 0;
        foreach ($reader->texts as $key => $text) {
            if ($batch && ($length + strlen($text) > 12000 || count($batch) >= 100)) {
                $translated += self::request($batch, $translate);
                $batch = [];
                $length = 0;
            }
            $length += strlen($text);
            $batch[$key] = $text;
        }
        $translated += self::request($batch, $translate);
        foreach ($reader->fields as [$settings, $field, $segments]) {
            $value = $settings->{$field};
            foreach (array_reverse($segments) as [$key, $offset, $size]) {
                $value = substr_replace($value, $translated[$key], $offset, $size);
            }
            $settings->{$field} = $value;
        }
        $result = json_encode($layout, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

        return $wrapped ? $parts[1] . $result . $parts[3] : $result;
    }

    private function collect(array $nodes): void
    {
        foreach ($nodes as $node) {
            if (++$this->nodes > 2000 || !is_object($node)
                || !in_array($node->elType ?? '', ['section', 'column', 'container', 'widget'], true)
                || !is_array($node->elements ?? [])) {
                throw new InvalidArgumentException();
            }
            if ('widget' === $node->elType) {
                $type = $node->widgetType ?? null;
                if (!is_string($type) || !isset($node->settings) || (!is_object($node->settings) && [] !== $node->settings)) {
                    throw new InvalidArgumentException();
                }
                if (is_object($node->settings)) {
                    $this->readFields($node->settings, self::FIELDS[$type] ?? []);
                    if (isset(self::REPEATERS[$type])) {
                        [$list, $keys] = self::REPEATERS[$type];
                        $items = $node->settings->{$list} ?? [];
                        if (!is_array($items)) {
                            throw new InvalidArgumentException();
                        }
                        foreach ($items as $item) {
                            if (!is_object($item)) {
                                throw new InvalidArgumentException();
                            }
                            $this->readFields($item, $keys);
                        }
                    }
                }
            }
            $this->collect($node->elements ?? []);
        }
    }

    private function readFields(stdClass $settings, array $keys): void
    {
        foreach ($keys as $field) {
            $value = $settings->{$field} ?? '';
            if (!is_string($value) || '' === trim($value)) {
                continue;
            }
            $chunks = preg_split(self::PROTECTED_TEXT, $value, -1, PREG_SPLIT_OFFSET_CAPTURE | PREG_SPLIT_NO_EMPTY);
            if (false === $chunks) {
                throw new InvalidArgumentException();
            }
            $segments = [];
            foreach ($chunks as [$chunk, $offset]) {
                $raw = trim($chunk);
                $text = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (!preg_match('/\pL/u', $text)) {
                    continue;
                }
                $this->bytes += strlen($text);
                if (strlen($text) > 12000 || $this->bytes > 96000 || count($this->texts) >= 800 || strpbrk($raw, '<>') !== false) {
                    throw new InvalidArgumentException();
                }
                $key = 't' . count($this->texts);
                $this->texts[$key] = $text;
                $segments[] = [$key, $offset + strlen($chunk) - strlen(ltrim($chunk)), strlen($raw)];
            }
            if ($segments) {
                $this->fields[] = [$settings, $field, $segments];
            }
        }
    }

    private static function request(array $batch, callable $translate): array
    {
        $response = $translate(json_encode($batch, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        if (!is_string($response) || strlen($response) > 150000) {
            throw new UnexpectedValueException();
        }
        $json = preg_replace('/\A```(?:json)?\s*(.*?)\s*```\z/is', '$1', trim($response));
        $values = json_decode($json, true, 4, JSON_THROW_ON_ERROR);
        if (!is_array($values) || count($values) !== count($batch)) {
            throw new UnexpectedValueException();
        }
        foreach ($batch as $key => $original) {
            $text = $values[$key] ?? null;
            if (!is_string($text) || '' === trim($text) || strlen($text) > strlen($original) * 5 + 150
                || preg_match('/[<>\[\]{}\x00-\x1f]|https?:\/\/|www\./i', $text)) {
                throw new UnexpectedValueException();
            }
            $values[$key] = htmlspecialchars(trim($text), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        return $values;
    }
}
