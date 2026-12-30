<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class AboutText
{
    public static function parse(?string $json, string $plain): ?array
    {
        if (!$json || $plain === '') {
            return null;
        }
        $ops = json_decode($json, true);
        $invalid = fn () => ValidationException::withMessages(['about' => 'ទម្រង់អត្ថបទមិនត្រឹមត្រូវ។']);
        if (!is_array($ops) || !array_is_list($ops)) {
            throw $invalid();
        }
        foreach ($ops as $op) {
            if (!is_string($op['insert'] ?? null) || !is_array($op['attributes'] ?? [])) {
                throw $invalid();
            }
            foreach ($op['attributes'] ?? [] as $key => $value) {
                if (!match ($key) {
                    'bold' => $value === true,
                    'list' => in_array($value, ['ordered', 'bullet'], true),
                    'align' => in_array($value, ['center', 'right', 'justify'], true),
                    default => false,
                }) {
                    throw $invalid();
                }
            }
        }
        $text = implode('', array_column($ops, 'insert'));
        if (trim($text) !== trim(str_replace("\r\n", "\n", $plain)) || !str_ends_with($text, "\n")) {
            throw $invalid();
        }
        return $ops;
    }

    public static function render(array $ops): HtmlString
    {
        $html = $line = $list = '';
        foreach ($ops as $op) {
            $attrs = $op['attributes'] ?? [];
            foreach (explode("\n", $op['insert']) as $i => $text) {
                if ($i > 0) {
                    $next = match ($attrs['list'] ?? null) {
                        'ordered' => 'ol', 'bullet' => 'ul', default => '',
                    };
                    if ($next !== $list) {
                        $html .= ($list ? "</$list>" : '').($next ? "<$next>" : '');
                        $list = $next;
                    }
                    $tag = $list ? 'li' : 'p';
                    $html .= '<'.$tag.' class="align-'.e($attrs['align'] ?? 'left').'">'
                        .($line === '' ? '<br>' : $line)."</$tag>";
                    $line = '';
                }
                if ($text !== '') {
                    $line .= !empty($attrs['bold']) ? '<strong>'.e($text).'</strong>' : e($text);
                }
            }
        }
        return new HtmlString($html.($list ? "</$list>" : ''));
    }
}
