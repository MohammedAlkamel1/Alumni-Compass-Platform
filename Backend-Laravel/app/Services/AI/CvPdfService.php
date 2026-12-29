<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

class CvPdfService
{
    /**
     * Generate a PDF from an improved structured CV JSON.
     *
     * @param  array       $structured  The improved_structured object from FastAPI
     * @param  string      $template    Blade template name (modern|minimal|executive)
     * @param  string      $targetRole
     * @param  User|null   $user
     * @return DomPdf
     */
    public function generate(
        array $structured,
        string $template = 'modern',
        string $targetRole = 'Professional',
        ?User $user = null,
    ): DomPdf {
        $allowedTemplates = ['modern', 'minimal', 'executive'];
        $template = in_array($template, $allowedTemplates, true) ? $template : 'modern';

        $viewData = [
            'cv'         => $structured,
            'targetRole' => $targetRole,
            'user'       => $user,
            'personal'   => $structured['personal_information'] ?? [],
            'summary'    => $structured['summary'] ?? null,
            'skills'     => $structured['skills'] ?? [],
            'experience' => $structured['experience'] ?? [],
            'education'  => $structured['education'] ?? [],
            'projects'   => $structured['projects'] ?? [],
            'certifications' => $structured['certifications'] ?? [],
            'languages'  => $structured['languages'] ?? [],
        ];

        $pdf = Pdf::loadView("pdf.template-{$template}", $viewData);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('defaultFont', 'DejaVu Sans');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('dpi', 150);

        return $pdf;
    }
}
