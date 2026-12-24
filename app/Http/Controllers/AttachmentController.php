<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Setting;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Archivos adjuntos (D026): upload/download/delete con AttachmentPolicy.
 * Almacenamiento local PRIVADO (storage/app/private); nada se sirve por URL pública.
 */
class AttachmentController extends Controller
{
    public function store(Request $request, AttachmentService $attachmentService): RedirectResponse
    {
        $data = $request->validate([
            'attachable_type' => ['required', 'string', 'in:client,equipment,service,laboratory_entry,budget'],
            'attachable_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:'.((int) Setting::get('files.max_size_kb', 8192))],
        ]);

        try {
            $attachment = $attachmentService->store(
                $data['attachable_type'],
                (int) $data['attachable_id'],
                $request->file('file'),
                $request->user(),
                $request,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $this->authorize('view', $attachment);

        session()->flash('success', 'Archivo adjuntado correctamente.');

        return back();
    }

    public function download(Request $request, Attachment $attachment, AttachmentService $attachmentService): StreamedResponse
    {
        $this->authorize('view', $attachment);

        return $attachmentService->stream($attachment);
    }

    public function destroy(Request $request, Attachment $attachment, AttachmentService $attachmentService): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        $attachmentService->delete($attachment, $request);

        session()->flash('success', 'Archivo eliminado correctamente.');

        return back();
    }
}
