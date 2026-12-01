<?php

namespace App\Modules\Editorial;

use App\Modules\Media\Media;

final class ArticlePreview
{
    private array $media = [];

    private bool $public = false;

    public function forTenant(int $tenantId, array $document, bool $public = false): self
    {
        $this->public = $public;
        $this->media = Media::where('tenant_id', $tenantId)->whereIn('id', ArticleDocument::mediaIds($document))
            ->get(['id', 'alt', 'credit', 'license', 'variants'])->keyBy('id')->all();

        return $this;
    }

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
            'media' => $this->mediaImage($attrs['id'], $caption),
            'image' => '<figure><img src="'.$src.'" alt="'.$caption.'" loading="lazy" referrerpolicy="no-referrer"><figcaption>'.$caption.'</figcaption></figure>',
            'pdf' => '<p>'.$this->link($attrs['url'], $caption ?: 'Abrir PDF').' (PDF)</p>',
            'video' => '<figure><iframe src="https://www.youtube-nocookie.com/embed/'.$src.'" title="'.$caption.'" loading="lazy" referrerpolicy="no-referrer" sandbox="allow-scripts allow-same-origin allow-presentation" allowfullscreen></iframe><figcaption>'.$caption.'</figcaption></figure>',
            'sponsor' => '<aside><strong>Publicidade</strong><p>'.$this->link($attrs['url'], $caption, sponsored: true).'</p></aside>',
            'box' => '<aside>'.nl2br($caption, false).'</aside>',
            default => '',
        };
    }

    private function mediaImage(int $id, string $caption): string
    {
        $image = $this->media[$id] ?? null;
        if ($image === null) {
            return '';
        }
        $asset = $this->public ? "/imagens/{$id}" : "/admin/midia/{$id}/arquivo";
        $large = $this->variant($image, $asset, 'l', '(min-width: 900px)');
        $medium = $this->variant($image, $asset, 'm', '(min-width: 480px)');
        $smallAvif = isset($image->variants['s']['avif']) ? '<source srcset="'.$asset.'/s/avif" type="image/avif">' : '';

        return '<figure><picture>'.$large.$medium.$smallAvif
            .'<img src="'.$asset.'/s/webp" alt="'.e($image->alt).'" loading="lazy"></picture>'
            .'<figcaption>'.$caption.($caption === '' ? '' : ' · ').'Crédito: '.e($image->credit).' · '.e($image->license).'</figcaption></figure>';
    }

    private function variant(Media $image, string $asset, string $size, string $media): string
    {
        return (isset($image->variants[$size]['avif']) ? '<source media="'.$media.'" srcset="'.$asset.'/'.$size.'/avif" type="image/avif">' : '')
            .'<source media="'.$media.'" srcset="'.$asset.'/'.$size.'/webp" type="image/webp">';
    }

    private function link(string $href, string $text, bool $sponsored = false): string
    {
        $rel = $sponsored ? 'noopener noreferrer sponsored' : 'noopener noreferrer';

        return '<a href="'.e($href).'" target="_blank" rel="'.$rel.'">'.$text.'</a>';
    }
}
