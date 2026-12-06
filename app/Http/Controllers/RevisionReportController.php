<?php

namespace App\Http\Controllers;

use App\Models\Revision;
use App\Support\RevisionReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * El informe de una revisión precompra, por el enlace privado que recibe el
 * cliente. No se indexa: es un documento suyo, no una página del sitio.
 */
class RevisionReportController extends Controller
{
    public function show(string $token): Response
    {
        $revision = $this->resolve($token);

        return response()
            ->view('revisions.show', ['report' => new RevisionReport($revision)])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function pdf(string $token): Response
    {
        $revision = $this->resolve($token);

        return $this->renderPdf(new RevisionReport($revision))
            ->stream($revision->pdfFilename())
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Informe de ejemplo para la página del servicio, sin datos del cliente. */
    public function sample(): View
    {
        $revision = Revision::query()->completed()->where('is_sample', true)->latest('completed_at')->firstOrFail();

        return view('revisions.show', ['report' => new RevisionReport($revision, anonymous: true), 'sample' => true]);
    }

    public function samplePdf(): Response
    {
        $revision = Revision::query()->completed()->where('is_sample', true)->latest('completed_at')->firstOrFail();

        return $this->renderPdf(new RevisionReport($revision, anonymous: true))
            ->stream('informe-ejemplo-revision-precompra-pluss-autos.pdf');
    }

    private function resolve(string $token): Revision
    {
        $revision = Revision::query()->where('token', $token)->firstOrFail();

        // Mientras está en curso solo la ve el equipo, para revisar antes de enviar.
        abort_unless($revision->isCompleted() || auth()->user()?->is_admin, 404);

        return $revision;
    }

    private function renderPdf(RevisionReport $report): \Barryvdh\DomPDF\PDF
    {
        // Muchas fotos embebidas: el render puede tomar unos segundos.
        @set_time_limit(120);

        $fontDir = storage_path('fonts');

        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0755, true);
        }

        $pdf = Pdf::loadView('revisions.pdf', ['report' => $report])
            ->setPaper('letter')
            ->setOption([
                'defaultFont' => 'archivo',
                'fontDir' => $fontDir,
                'fontCache' => $fontDir,
                'chroot' => [resource_path('pdf')],
                'isRemoteEnabled' => false,
                'dpi' => 96,
            ]);

        $pdf->render();

        // El total de páginas solo se conoce después de renderizar: dompdf no
        // resuelve counter(pages) en CSS, así que el número va sobre el lienzo.
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('archivo');
        $canvas->page_text(
            $canvas->get_width() - 15 * 72 / 25.4 - 62,
            $canvas->get_height() - 12 * 72 / 25.4 - 3,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $font,
            7,
            [0.31, 0.34, 0.38],
        );

        return $pdf;
    }
}
