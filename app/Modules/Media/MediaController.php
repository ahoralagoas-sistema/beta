<?php

namespace App\Modules\Media;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MediaController
{
    public function index(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'folder' => ['nullable', 'string', 'max:120'],
            'tag' => ['nullable', 'string', 'max:60'],
        ]);
        $manager = $request->user()->hasTenantPermission($tenant, 'portal.manage');
        $items = $this->query($request)
            ->when(isset($filters['q']), fn ($assets) => $assets->whereLike('name', '%'.$filters['q'].'%'))
            ->when(isset($filters['folder']), fn ($assets) => $assets->where('folder', $filters['folder']))
            ->when(isset($filters['tag']), fn ($assets) => $assets->whereJsonContains('tags', $filters['tag']))
            ->latest('id')->paginate(24)->withQueryString()->through(fn (Media $image) => [
                'id' => $image->id,
                'name' => $image->name,
                ...$image->only($image->getFillable()),
                'editable' => $manager || $image->uploaded_by === $request->user()->id,
                'width' => $image->width,
                'height' => $image->height,
                'crop' => $image->crop,
                'avif' => isset($image->variants['l']['avif']),
                'stamp' => $image->updated_at->timestamp,
            ]);

        return Inertia::render('Media/Library', [
            'portal' => $tenant->name, 'canManage' => $manager,
            'assets' => $items, 'filters' => $filters, 'status' => $request->session()->get('status'),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $input = $request->validate(['q' => ['nullable', 'string', 'max:120']]);

        return response()->json($this->query($request)
            ->when(isset($input['q']), fn ($assets) => $assets->where(function ($match) use ($input): void {
                $match->whereLike('name', '%'.$input['q'].'%')->orWhereLike('alt', '%'.$input['q'].'%');
            }))
            ->latest('id')->limit(30)->get(['id', 'name', 'alt']));
    }

    public function store(Request $request, ImageVariants $processor): RedirectResponse
    {
        $request->validate(['files' => ['required', 'array', 'list', 'min:1', 'max:8'], 'files.*' => ['required', 'file', 'max:5120']]);
        $data = $this->metadata($request);
        $tenant = $request->attributes->get(Tenant::class);
        $paths = [];
        $duplicates = 0;

        try {
            DB::transaction(function () use ($request, $tenant, $processor, $data, &$paths, &$duplicates): void {
                abort_if(Tenant::where('active', true)->lockForUpdate()->find($tenant->id) === null, 404);
                foreach ($request->file('files') as $file) {
                    $bytes = $file->get();
                    abort_if($bytes === false, 422);
                    $hash = hash('sha256', $bytes);
                    if ($this->query($request)->where('hash', $hash)->exists()) {
                        $duplicates++;

                        continue;
                    }

                    $image = $processor->decode($bytes);
                    $directory = 'media/'.$tenant->id.'/'.Str::uuid();
                    $original = $processor->put($directory.'/source.bin', $bytes, $paths);
                    $variants = $processor->generate($image, $directory.'/initial', $paths);
                    $item = new Media($data);
                    $item->forceFill([
                        'name' => Str::limit($file->getClientOriginalName(), 180, ''),
                        'tenant_id' => $tenant->id,
                        'uploaded_by' => $request->user()->id,
                        'hash' => $hash,
                        'original' => $original,
                        'original_preview' => $variants['m']['webp'],
                        'variants' => $variants,
                        'width' => imagesx($image),
                        'height' => imagesy($image),
                    ])->save();
                    unset($image);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        $created = count($request->file('files')) - $duplicates;

        return redirect()->route('media.library')->with('status', "Imagens cadastradas: {$created}. Duplicadas: {$duplicates}.");
    }

    public function update(Request $request, int $asset): RedirectResponse
    {
        $item = $this->editable($request, $asset);
        $item->update($this->metadata($request));

        return redirect()->route('media.library')->with('status', 'Metadados atualizados.');
    }

    public function crop(Request $request, int $asset, ImageVariants $processor): RedirectResponse
    {
        $input = $request->validate([
            'x' => ['required', 'numeric', 'min:0', 'max:99'],
            'y' => ['required', 'numeric', 'min:0', 'max:99'],
            'width' => ['required', 'numeric', 'min:1', 'max:100'],
            'height' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);
        if ($input['x'] + $input['width'] > 100 || $input['y'] + $input['height'] > 100) {
            throw ValidationException::withMessages(['crop' => 'O recorte precisa permanecer dentro da imagem.']);
        }

        $paths = [];
        try {
            $prior = DB::transaction(function () use ($request, $asset, $processor, $input, &$paths): array {
                $item = $this->editable($request, $asset, lock: true);
                $bytes = Storage::disk('local')->get($item->original);
                abort_if($bytes === null, 404);
                $image = $processor->decode($bytes);
                $base = fn (string $key, int $dimension) => (int) floor($dimension * $input[$key] / 100);
                $crop = imagecrop($image, [
                    'x' => $base('x', imagesx($image)), 'y' => $base('y', imagesy($image)),
                    'width' => max(1, $base('width', imagesx($image))),
                    'height' => max(1, $base('height', imagesy($image))),
                ]);
                if ($crop === false) {
                    throw ValidationException::withMessages(['crop' => 'Não foi possível gerar este recorte.']);
                }

                $prior = array_merge(...array_map('array_values', array_values($item->variants)));
                $new = $processor->generate($crop, dirname($item->original).'/'.Str::uuid(), $paths);
                $item->forceFill(['crop' => $input, 'variants' => $new])->save();

                return array_diff($prior, [$item->original_preview]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        Storage::disk('local')->delete(array_values($prior));

        return redirect()->route('media.library')->with('status', 'Recorte aplicado.');
    }

    public function file(Request $request, int $asset, string $size, string $format): BinaryFileResponse
    {
        $item = $this->query($request)->findOrFail($asset);
        $path = $size === 'recorte' && $format === 'webp'
            ? $item->original_preview
            : ($item->variants[$size][$format] ?? null);
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'image/'.$format,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function metadata(Request $request): array
    {
        $input = $request->validate([
            'alt' => ['required', 'string', 'max:300'],
            'credit' => ['required', 'string', 'max:180'],
            'license' => ['required', 'string', 'max:180'],
            'folder' => ['nullable', 'string', 'max:120'],
            'tags' => ['sometimes', 'array', 'list', 'max:20'],
            'tags.*' => ['required', 'string', 'distinct:ignore_case', 'max:60'],
        ], [
            'alt.required' => 'Informe o texto alternativo.',
            'credit.required' => 'Informe o crédito.',
            'license.required' => 'Informe a licença ou autorização de uso.',
        ]);

        return $input + ['tags' => [], 'folder' => null];
    }

    private function query(Request $request): Builder
    {
        return Media::where('tenant_id', $request->attributes->get(Tenant::class)->id);
    }

    private function editable(Request $request, int $id, bool $lock = false): Media
    {
        $item = $this->query($request)->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        abort_unless($item->uploaded_by === $request->user()->id || $request->user()->hasTenantPermission($request->attributes->get(Tenant::class), 'portal.manage'), 403);

        return $item;
    }
}
