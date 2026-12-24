<?php

namespace App\Services;

use App\Enums\AttachableType;
use App\Models\Attachment;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\LaboratoryEntry;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Archivos adjuntos (D026, #34): almacenamiento PRIVADO con whitelist de entidades y
 * tipos MIME reales (SECURITY.md Archivos).
 * - Entidades: clients|equipment|services|laboratory_entries|budgets (solo lo que los módulos
 *   existentes pueden renderizar).
 * - MIME: se valida el MIME REAL del archivo (no la extensión) + extensión + tamaño máximo
 *   (settings files.allowed_mimes / files.max_size_kb).
 * - Nombre en disco: Str::random(32).{ext} — nunca el nombre del cliente.
 * - Disco 'local' (root storage/app/private): NO expuesto (filesystems serve → true pero el
 *   controller valida autorización previamente; nunca se sirve por URL pública).
 */
class AttachmentService
{
    public function store(string $attachableType, int $attachableId, UploadedFile $file, ?User $user, ?Request $request = null): Attachment
    {
        $modelClass = $this->modelClassFor($attachableType);
        $type = AttachableType::fromModelClass($modelClass);
        if ($type === null) {
            throw new InvalidArgumentException('Tipo de adjunto no permitido (D026).');
        }

        $attachable = $modelClass::findOrFail($attachableId);
        $this->assertBusinessRule($type, $attachable);

        $mime = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $maxKb = (int) Setting::get('files.max_size_kb', 8192);
        $allowed = (array) Setting::get('files.allowed_mimes', ['jpg', 'png', 'pdf']);

        if ($file->getSize() > $maxKb * 1024) {
            throw new InvalidArgumentException("Archivo excede el tamaño máximo de {$maxKb} KB.");
        }

        if (! in_array($extension, $allowed, true)) {
            throw new InvalidArgumentException("Extensión .{$extension} no permitida.");
        }

        if (! in_array($mime, $this->mimeAliases($extension), true)) {
            throw new InvalidArgumentException('El contenido del archivo no coincide con su extensión.');
        }

        $name = Str::random(32).'.'.$extension;
        $path = $file->storeAs("attachments/{$attachableType}/{$attachableId}", $name, 'local');

        $attachment = Attachment::create([
            'attachable_type' => $modelClass,
            'attachable_id' => $attachable->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size' => $file->getSize(),
            'uploaded_by' => $user?->id,
            'created_at' => now(),
        ]);

        AuditLogger::log(
            'attachments.created',
            'attachments',
            $attachment,
            valuesAfter: $attachment->getAttributes(),
            request: $request,
        );

        return $attachment;
    }

    public function stream(Attachment $attachment): StreamedResponse
    {
        return Storage::disk($attachment->disk ?: 'local')
            ->download($attachment->path, $attachment->original_name);
    }

    public function delete(Attachment $attachment, ?Request $request = null): void
    {
        $old = $attachment->getAttributes();

        Storage::disk($attachment->disk ?: 'local')->delete($attachment->path);
        $attachment->delete();

        AuditLogger::log(
            'attachments.deleted',
            'attachments',
            $attachment,
            valuesBefore: $old,
            request: $request,
        );
    }

    protected function mimeAliases(string $extension): array
    {
        return match ($extension) {
            'jpg', 'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png'],
            'pdf' => ['application/pdf'],
            'svg' => ['image/svg+xml'],
            'doc', 'docx' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            default => [],
        };
    }

    protected function modelClassFor(string $type): string
    {
        $map = [
            'client' => Client::class,
            'equipment' => Equipment::class,
            'service' => Service::class,
            'laboratory_entry' => LaboratoryEntry::class,
            'budget' => Budget::class,
        ];

        if (! array_key_exists($type, $map)) {
            throw new InvalidArgumentException('Tipo de adjunto no permitido (D026).');
        }

        return $map[$type];
    }

    protected function assertBusinessRule(AttachableType $type, object $attachable): void
    {
        // Regla de negocio adicional (SECURITY.md): solo se adjuntan archivos a
        // registros que el módulo correspondiente permite ver; la autorización HTTP ya
        // pasa por el middleware permission:{module}.{scope} en el controller.
        $guard = match ($type) {
            AttachableType::Client => 'clients.view',
            AttachableType::Equipment => 'equipment.view',
            AttachableType::Service => 'services.view',
            AttachableType::LaboratoryEntry => 'laboratory.view',
            AttachableType::Budget => 'budgets.view',
        };

        if (! auth()->check() || ! auth()->user()->hasPermissionTo($guard)) {
            throw new AuthorizationException("Sin permiso {$guard} para adjuntar.");
        }
    }
}
