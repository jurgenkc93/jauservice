<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\PortfolioDocument;
use App\Support\PortfolioHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortfolioController extends Controller
{
    private const HEADERS = [
        'Cache-Control' => 'private, no-store',
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'no-referrer',
        'Content-Security-Policy' => "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' blob:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
    ];

    private function record(bool $lock = false): object
    {
        $query = DB::table('portfolios')->where('id', 1);

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function unlocked(Request $request, object $row): bool
    {
        return $row->published && $row->access_version
            && $request->session()->get('portfolio_access') === $row->access_version;
    }

    public function show(Request $request)
    {
        $row = $this->record();
        if (! $this->unlocked($request, $row)) {
            return response()->view('portfolio.gate', ['available' => (bool) $row->published], 200, self::HEADERS);
        }

        return response()->view('portfolio.page', [
            'editing' => false, 'document' => json_decode($row->published, true),
        ], 200, self::HEADERS);
    }

    public function unlock(Request $request)
    {
        $row = $this->record();
        $password = $request->input('password');
        abort_unless($row->published && $row->password_hash, 404);
        if (! is_string($password) || strlen($password) > 72 || ! Hash::check($password, $row->password_hash)) {
            return response()->view('portfolio.gate', ['available' => true, 'invalid' => true], 422, self::HEADERS);
        }
        $request->session()->migrate(true);
        $request->session()->put('portfolio_access', $row->access_version);

        return redirect()->route('portfolio.show')->withHeaders(self::HEADERS);
    }

    public function lock(Request $request)
    {
        $request->session()->forget('portfolio_access');

        return redirect()->route('portfolio.show')->withHeaders(self::HEADERS);
    }

    public function image(Request $request, string $file)
    {
        $row = $this->record();
        $editing = $request->routeIs('portfolio.draft-image');
        abort_unless($editing || $this->unlocked($request, $row), 404);
        $document = $editing ? $row->draft : $row->published;
        abort_unless($document && in_array($file, PortfolioDocument::images(json_decode($document, true)), true), 404);
        $disk = Storage::disk('portfolio');
        abort_unless($disk->exists($file), 404);

        return response($disk->get($file), 200, self::HEADERS + ['Content-Type' => $disk->mimeType($file)]);
    }

    private function editorState(object $row): array
    {
        return [
            'editing' => true,
            'document' => $row->draft ? json_decode($row->draft, true) : PortfolioDocument::initial(),
            'revision' => (int) $row->revision,
            'published' => (bool) $row->published,
            'pending' => $row->published && $row->published !== $row->draft,
        ];
    }

    public function edit()
    {
        return response()->view('portfolio.page', $this->editorState($this->record()), 200, self::HEADERS);
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['html' => 'nullable|string|max:20000']);

        return response()->json(['html' => PortfolioHtml::clean($data['html'] ?? '')]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'document' => 'required|string|max:500000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
        ], [
            'document.max' => 'El portafolio supera los 500 000 caracteres.',
            'image.*' => 'Usa una imagen JPG, PNG o WebP de hasta 5 MB y 4096 × 4096 px.',
        ]);
        $file = $data['image'] ?? null;
        $path = $file ? Str::uuid().'.'.$file->extension() : null;

        return $this->change($request, 'saved', function ($row) use ($data, $file, $path) {
            $images = $row->draft ? PortfolioDocument::images(json_decode($row->draft, true)) : [];
            $document = PortfolioDocument::validate($data['document'], $images, $path);
            if ($file) {
                Storage::disk('portfolio')->putFileAs('', $file, $path);
            }

            return ['draft' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        }, $path);
    }

    public function publish(Request $request)
    {
        $request->validate(['password' => 'nullable|string|min:8|max:72'], [
            'password.*' => 'Usa una contraseña de al menos 8 caracteres y hasta 72 bytes.',
        ]);

        return $this->change($request, 'published', function ($row) use ($request) {
            $draft = json_decode($row->draft ?? '[]', true);
            if (($draft['profile']['title'] ?? '') === '') {
                throw ValidationException::withMessages(['document' => 'Completa tu nombre en el perfil antes de publicar.']);
            }

            $changes = ['published' => $row->draft, 'published_at' => now()];
            $password = $request->input('password');
            if (! $row->password_hash || $password !== null) {
                if (! $password || strlen($password) > 72 || trim($password) === '' || str_contains($password, "\0")) {
                    throw ValidationException::withMessages(['password' => 'Define una contraseña de 8 caracteres como mínimo y hasta 72 bytes.']);
                }
                $changes['password_hash'] = Hash::make($password);
                $changes['access_version'] = (string) Str::uuid();
            }

            return $changes;
        });
    }

    public function unpublish(Request $request)
    {
        return $this->change($request, 'unpublished', fn () => [
            'published' => null, 'published_at' => null, 'password_hash' => null, 'access_version' => null,
        ]);
    }

    private function files(object $row): array
    {
        return array_merge(
            PortfolioDocument::images(json_decode($row->draft ?? 'null', true)),
            PortfolioDocument::images(json_decode($row->published ?? 'null', true))
        );
    }

    private function change(Request $request, string $action, callable $build, ?string $upload = null)
    {
        $request->validate(['revision' => 'required|integer|min:0']);
        try {
            [$row, $unused] = DB::transaction(function () use ($request, $build) {
                $row = $this->record(true);
                abort_unless((int) $row->revision === $request->integer('revision'), 409,
                    'Otra sesión cambió el portafolio. Copia tu texto y recarga la página antes de continuar.');
                $before = $this->files($row);
                $changes = $build($row) + ['revision' => $row->revision + 1, 'updated_at' => now()];
                DB::table('portfolios')->where('id', 1)->update($changes);
                $updated = (object) array_replace((array) $row, $changes);

                return [$updated, array_diff($before, $this->files($updated))];
            });
        } catch (\Throwable $error) {
            if ($upload) {
                $this->removeImages([$upload]);
            }
            throw $error;
        }
        $this->removeImages($unused);
        Audit::write('portfolio.'.$action, ['actor_id' => $request->user()->id, 'revision' => $row->revision]);
        $state = $this->editorState($row);

        return response()->json($state + ['html' => view('portfolio.document', $state)->render()]);
    }

    private function removeImages(array $files): void
    {
        if ($files) {
            try {
                Storage::disk('portfolio')->delete(array_unique($files));
            } catch (\Throwable) {
                Audit::write('portfolio.image.cleanup_failed', [], 'warning');
            }
        }
    }
}
