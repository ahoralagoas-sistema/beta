<?php

namespace App\Modules\Editorial;

final class ArticlePreview
{
    public function render(array $node): string
    {
        $children = implode('', array_map($this->render(...), $node['content'] ?? []));
        $attrs = $node['attrs'] ?? [];

        return match ($node['type']) {
            'doc' => $children,
            'text' => $this->text($node),
            'paragraph' => "<p>{$children}</p>",
            'heading' => $this->heading($attrs['level'], $children),
            'blockquote' => "<blockquote>{$children}</blockquote>",
            'bulletList' => "<ul>{$children}</ul>",
            'orderedList' => '<ol start="'.(int) $attrs['start'].'">'.$children.'</ol>',
            'listItem' => "<li>{$children}</li>",
            'hardBreak' => '<br>',
            'horizontalRule' => '<hr>',
            'table' => '<div class="table"><table><tbody>'.$children.'</tbody></table></div>',
            'tableRow' => "<tr>{$children}</tr>",
            'tableCell', 'tableHeader' => $this->cell($node['type'] === 'tableCell' ? 'td' : 'th', $attrs, $children),
            'publisherBlock' => $this->asset($attrs),
            default => '',
        };
    }

    private function text(array $node): string
    {
        $text = e($node['text']);
        foreach ($node['marks'] ?? [] as $mark) {
            $text = match ($mark['type']) {
                'bold' => "<strong>{$text}</strong>",
                'italic' => "<em>{$text}</em>",
                'strike' => "<s>{$text}</s>",
                'underline' => "<u>{$text}</u>",
                'link' => $this->link($mark['attrs']['href'], $text),
                default => $text,
            };
        }

        return $text;
    }

    private function heading(int $level, string $content): string
    {
        $level = max(2, min($level, 6));

        return "<h{$level}>{$content}</h{$level}>";
    }

    private function cell(string $tag, array $attrs, string $content): string
    {
        return '<'.$tag.' colspan="'.(int) $attrs['colspan'].'" rowspan="'.(int) $attrs['rowspan'].'">'.$content.'</'.$tag.'>';
    }

    private function asset(array $attrs): string
    {
        $caption = e($attrs['caption']);
        $src = e($attrs['url'] ?? '');

        return match ($attrs['kind']) {
            'image' => '<figure><img src="'.$src.'" alt="'.$caption.'" loading="lazy" referrerpolicy="no-referrer"><figcaption>'.$caption.'</figcaption></figure>',
            'pdf' => '<p>'.$this->link($attrs['url'], $caption ?: 'Abrir PDF').' (PDF)</p>',
            'video' => '<figure><iframe src="https://www.youtube-nocookie.com/embed/'.$src.'" title="'.$caption.'" loading="lazy" referrerpolicy="no-referrer" sandbox="allow-scripts allow-same-origin allow-presentation" allowfullscreen></iframe><figcaption>'.$caption.'</figcaption></figure>',
            'sponsor' => '<aside><strong>Publicidade</strong><p>'.$this->link($attrs['url'], $caption, sponsored: true).'</p></aside>',
            'box' => '<aside>'.nl2br($caption, false).'</aside>',
            default => '',
        };
    }

    private function link(string $href, string $text, bool $sponsored = false): string
    {
        $rel = $sponsored ? 'noopener noreferrer sponsored' : 'noopener noreferrer';

        return '<a href="'.e($href).'" target="_blank" rel="'.$rel.'">'.$text.'</a>';
    }
}
