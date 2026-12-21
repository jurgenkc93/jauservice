<?php

namespace App\Http\Controllers;

use App\Models\ExampleSite;
use App\Services\ExampleSiteInput;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class ExampleSiteController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'package' => ['nullable', Rule::in(array_keys(ExampleSite::PACKAGES))],
            'status' => ['nullable', Rule::in(array_keys(ExampleSite::STATUSES))],
            'trash' => 'nullable|boolean',
        ]);
        $trash = $request->boolean('trash');
        $query = $trash ? ExampleSite::onlyTrashed() : ExampleSite::query();
        foreach (['package', 'status'] as $key) {
            if (!empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        $sites = $query->latest('updated_at')->orderBy('id')->paginate(15)->withQueryString();

        return view('examples.index', compact('sites', 'trash'));
    }

    public function editor(?int $site = null)
    {
        $site = $site !== null ? ExampleSite::findOrFail($site) : new ExampleSite([
            'package' => 'express', 'status' => 'draft', 'illustration' => 'abstract',
            'primary_color' => '#173b59', 'accent_color' => '#a6ebdb',
            'sections' => array_map(fn ($title) => ['title' => $title, 'content' => ''], ['Presentación', 'Servicios', 'Contacto']),
            'contacts' => ['whatsapp' => 'Escribir por WhatsApp'],
        ]);

        return view('examples.editor', compact('site'));
    }

    private function checkRevision(Request $request, ExampleSite $site): void
    {
        $request->validate(['revision' => 'required|integer|min:1']);
        abort_if($request->integer('revision') !== $site->revision, 409, 'La demo cambió. Actualiza la página antes de continuar.');
    }

    public function save(Request $request, ?int $site = null)
    {
        $record = $site !== null ? ExampleSite::findOrFail($site) : new ExampleSite;
        $data = ExampleSiteInput::validate($request, $record);
        $previous = $record->photos();
        $previousCover = $record->cover;
        $uploads = [];
        try {
            $upload = $request->file('cover')?->store('covers', 'examples');
            if ($upload) {
                $uploads[] = $upload;
            }
            foreach ($data['sections'] as $index => $item) {
                if (isset($item['upload'])) {
                    $path = $item['upload']->store('products', 'examples');
                    $uploads[] = $path;
                    $data['sections'][$index]['photo'] = basename($path);
                }
                unset($data['sections'][$index]['upload']);
            }
            $saved = DB::transaction(function () use ($request, $record, $data, $upload) {
                if ($record->exists) {
                    $record = ExampleSite::lockForUpdate()->findOrFail($record->id);
                    $this->checkRevision($request, $record);
                    $record->revision++;
                }
                $record->cover = $upload ?? ($request->boolean('remove_cover') ? null : $record->cover);
                $record->fill($data)->save();

                return $record;
            });
        } catch (Throwable $error) {
            Storage::disk('examples')->delete($uploads);
            throw $error;
        }
        if ($previousCover && $previousCover !== $saved->cover) {
            Storage::disk('examples')->delete($previousCover);
        }
        foreach (array_diff($previous, $saved->photos()) as $photo) {
            Storage::disk('examples')->delete('products/'.$photo);
        }
        $request->session()->flash('message', 'Demo guardada como '.ExampleSite::STATUSES[$saved->status].'.');

        return response()->json(['id' => $saved->id], $site ? 200 : 201);
    }

    public function destroy(Request $request, int $site)
    {
        $request->validate(['confirm' => 'accepted']);
        DB::transaction(function () use ($request, $site) {
            $record = ExampleSite::lockForUpdate()->findOrFail($site);
            $this->checkRevision($request, $record);
            $record->delete();
        });

        return back()->with('message', 'Demo enviada a la papelera.');
    }

    public function restore(Request $request, int $site)
    {
        DB::transaction(function () use ($request, $site) {
            $record = ExampleSite::onlyTrashed()->lockForUpdate()->findOrFail($site);
            $this->checkRevision($request, $record);
            $record->status = 'draft';
            $record->revision++;
            $record->restore();
        });

        return redirect()->route('examples.index')->with('message', 'Demo recuperada como borrador.');
    }

    private function visible(string $slug): ExampleSite
    {
        return ExampleSite::where('status', 'visible')->where('slug', $slug)->firstOrFail();
    }

    public function show(string $slug, ?string $page = null)
    {
        return $this->page($this->visible($slug), $page);
    }

    public function preview(int $site, ?string $page = null)
    {
        return $this->page(ExampleSite::findOrFail($site), $page, private: true);
    }

    public function previewChanges(Request $request, ?int $site = null)
    {
        $record = $site !== null ? ExampleSite::findOrFail($site) : new ExampleSite;
        $data = ExampleSiteInput::validate($request, $record);
        foreach ($data['sections'] as $index => $item) {
            if (isset($item['upload'])) {
                $data['sections'][$index]['photo'] = $this->dataUri($item['upload']);
                unset($data['sections'][$index]['upload']);
            }
        }
        $record->fill($data);
        if ($file = $request->file('cover')) {
            $record->cover = $this->dataUri($file);
        } elseif ($request->boolean('remove_cover')) {
            $record->cover = null;
        }

        return $this->page($record, private: true, unsaved: true);
    }

    private function dataUri(UploadedFile $file): string
    {
        return 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
    }

    private function page(ExampleSite $site, ?string $page = null, bool $private = false, bool $unsaved = false)
    {
        $paths = $site->package === 'informativo' ? array_column($site->sections, 'path') : [];
        abort_if($page !== null && !in_array($page, $paths, true), 404);
        $current = $page ?? ($paths[0] ?? null);
        $base = $private ? $site->id : $site->slug;
        $pageUrl = fn ($path) => $unsaved ? '#pagina-'.$path : route($private ? 'examples.preview' : 'examples.show', [$base, $path]);
        $cover = $site->cover;
        if ($cover && !str_starts_with($cover, 'data:')) {
            $cover = route($private ? 'examples.preview-cover' : 'examples.cover', $base);
        }
        $photoUrl = fn ($file) => str_starts_with($file, 'data:') ? $file
            : route($private ? 'examples.preview-photo' : 'examples.photo', [$base, $file]);

        return response()->view('examples.page', compact('site', 'cover', 'current', 'pageUrl', 'photoUrl', 'unsaved', 'private'))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Content-Security-Policy', "form-action 'none'; base-uri 'none'; connect-src 'none'");
    }

    public function cover(string $slug)
    {
        return $this->image($this->visible($slug)->cover);
    }

    public function previewCover(int $site)
    {
        return $this->image(ExampleSite::findOrFail($site)->cover);
    }

    public function photo(string $slug, string $photo)
    {
        return $this->productPhoto($this->visible($slug), $photo);
    }

    public function previewPhoto(int $site, string $photo)
    {
        return $this->productPhoto(ExampleSite::findOrFail($site), $photo);
    }

    private function productPhoto(ExampleSite $site, string $photo)
    {
        abort_unless($site->package === 'catalogo' && in_array($photo, $site->photos(), true), 404);

        return $this->image('products/'.$photo);
    }

    private function image(?string $path)
    {
        $disk = Storage::disk('examples');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
