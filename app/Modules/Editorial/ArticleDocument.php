<?php

namespace App\Modules\Editorial;

use App\Modules\Media\Media;
use Illuminate\Validation\ValidationException;

final class ArticleDocument
{
    private const BLOCKS = ['paragraph', 'heading', 'blockquote', 'bulletList', 'orderedList', 'table', 'horizontalRule', 'publisherBlock'];

    private const CONTAINER_CHILDREN = [
        'doc' => self::BLOCKS,
        'paragraph' => ['text', 'hardBreak'],
        'heading' => ['text', 'hardBreak'],
        'blockquote' => self::BLOCKS,
        'bulletList' => ['listItem'],
        'orderedList' => ['listItem'],
        'listItem' => self::BLOCKS,
        'table' => ['tableRow'],
        'tableRow' => ['tableCell', 'tableHeader'],
        'tableCell' => self::BLOCKS,
        'tableHeader' => self::BLOCKS,
    ];

    private const MARKS = ['bold', 'italic', 'strike', 'underline', 'link'];

    private int $nodes = 0;

    public function __construct(private readonly string $portalHost, private readonly int $tenantId) {}

    public function validate(array $input): array
    {
        $encoded = json_encode($input);
        if ($encoded === false || strlen($encoded) > 250000 || ($input['type'] ?? null) !== 'doc') {
            $this->invalid();
        }

        $content = $this->node($input, 0);
        $media = array_values(array_unique(self::mediaIds($content)));
        if ($media !== [] && (count($media) > 64 || Media::query()->where('tenant_id', $this->tenantId)->whereIn('id', $media)->count() !== count($media))) {
            $this->invalid();
        }

        return $content;
    }

    public static function mediaIds(array $node): array
    {
        if (($node['type'] ?? null) === 'publisherBlock' && ($node['attrs']['kind'] ?? null) === 'media') {
            return [$node['attrs']['id']];
        }

        return array_merge([], ...array_map(self::mediaIds(...), $node['content'] ?? []));
    }

    private function node(array $input, int $depth): array
    {
        $type = $input['type'];
        if (++$this->nodes > 2500 || $depth > 20) {
            $this->invalid();
        }
        if ($type === 'text') {
            return $this->text($input);
        }

        $attrs = is_array($input['attrs'] ?? null) ? $input['attrs'] : [];
        $result = ['type' => $type];
        $nodeAttrs = match ($type) {
            'heading' => ['level' => $this->integer($attrs['level'] ?? 2, 1, 6)],
            'orderedList' => ['start' => $this->integer($attrs['start'] ?? 1, 1, 10000)],
            'tableCell', 'tableHeader' => [
                'colspan' => $this->integer($attrs['colspan'] ?? 1, 1, 20),
                'rowspan' => $this->integer($attrs['rowspan'] ?? 1, 1, 50),
                'colwidth' => null,
            ],
            'publisherBlock' => $this->publisherBlock($attrs),
            default => [],
        };
        if ($nodeAttrs !== []) {
            $result['attrs'] = $nodeAttrs;
        }

        $children = $input['content'] ?? [];
        if (! is_array($children) || ! array_is_list($children)) {
            $this->invalid();
        }
        if (in_array($type, ['doc', 'blockquote', 'bulletList', 'orderedList', 'listItem', 'table', 'tableRow', 'tableCell', 'tableHeader'], true)
            && $children === []) {
            $this->invalid();
        }
        if ($type === 'listItem' && ($children[0]['type'] ?? null) !== 'paragraph') {
            $this->invalid();
        }

        foreach ($children as $child) {
            if (! is_array($child) || ! in_array($child['type'] ?? null, self::CONTAINER_CHILDREN[$type] ?? [], true)) {
                $this->invalid();
            }
            $result['content'][] = $this->node($child, $depth + 1);
        }

        return $result;
    }

    private function text(array $input): array
    {
        $text = $input['text'] ?? null;
        $marks = $input['marks'] ?? [];
        if (! is_string($text) || $text === '' || ! is_array($marks) || ! array_is_list($marks) || count($marks) > 5) {
            $this->invalid();
        }

        $result = ['type' => 'text', 'text' => $text];
        foreach ($marks as $mark) {
            if (! is_array($mark) || ! in_array($mark['type'] ?? null, self::MARKS, true)) {
                $this->invalid();
            }
            $clean = ['type' => $mark['type']];
            if ($mark['type'] === 'link') {
                $clean['attrs'] = ['href' => $this->httpsUrl($mark['attrs']['href'] ?? null)];
            }
            $result['marks'][] = $clean;
        }

        return $result;
    }

    private function publisherBlock(array $attrs): array
    {
        $kind = $attrs['kind'] ?? null;
        $caption = $attrs['caption'] ?? '';
        if ($kind === 'media' && is_string($caption) && mb_strlen($caption) <= 500) {
            return ['kind' => 'media', 'caption' => $caption, 'id' => $this->integer($attrs['id'] ?? null, 1, PHP_INT_MAX)];
        }
        if (! in_array($kind, ['image', 'pdf', 'video', 'sponsor', 'box'], true) ||
            ! is_string($caption) || mb_strlen($caption) > 500 || ($kind !== 'pdf' && trim($caption) === '')) {
            $this->invalid();
        }

        $url = $attrs['url'] ?? null;
        if ($kind === 'video') {
            if (! is_string($url) || ! preg_match('/^[a-zA-Z0-9_-]{11}$/D', $url)) {
                $this->invalid();
            }
        } elseif ($kind === 'box') {
            $url = null;
        } else {
            $url = $this->httpsUrl($url);
            $allowedHosts = array_map('trim', explode(',', (string) config('publisher.media_hosts')));
            $allowedHosts[] = $this->portalHost;
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            if (! in_array($host, array_map('strtolower', $allowedHosts), true)) {
                $this->invalid();
            }
        }

        return ['kind' => $kind, 'caption' => $caption, 'url' => $url];
    }

    private function integer(mixed $value, int $min, int $max): int
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            $this->invalid();
        }

        return $value;
    }

    private function httpsUrl(mixed $value): string
    {
        if (! is_string($value) || strlen($value) > 2048 || str_contains($value, '\\') ||
            filter_var($value, FILTER_VALIDATE_URL) === false ||
            parse_url($value, PHP_URL_SCHEME) !== 'https' || parse_url($value, PHP_URL_USER) !== null) {
            $this->invalid();
        }

        return $value;
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages([
            'content' => 'Revise o conteúdo. Use blocos permitidos, links HTTPS e arquivos em domínios autorizados.',
        ]);
    }
}
