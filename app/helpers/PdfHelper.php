<?php

namespace App\Helpers;

class PdfHelper
{
    public static function genererReleve(array $etudiant, array $semesters): string
    {
        $html = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Relevé de notes</title>' .
            '<style>body{font-family:Arial,Helvetica,sans-serif;color:#0F172A;background:#F8FAFC;padding:24px}' .
            '.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}' .
            '.card{background:#FFFFFF;border:1px solid #E2E8F0;border-radius:14px;padding:20px;margin-bottom:16px}' .
            '.title{font-size:18px;font-weight:700;margin-bottom:8px}' .
            '.subtitle{font-size:13px;color:#64748B;margin-bottom:16px}' .
            'table{width:100%;border-collapse:collapse;margin-top:12px}' .
            'thead th{background:#F8FAFC;color:#0F172A;text-align:left;padding:10px;border-bottom:1px solid #E2E8F0}' .
            'tbody td{padding:10px;border-bottom:1px solid #E2E8F0}' .
            '.badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:11px}' .
            '.badge-success{background:#DCFCE7;color:#166534}' .
            '.badge-warning{background:#FEF3C7;color:#92400E}' .
            '.badge-danger{background:#FEE2E2;color:#991B1B}' .
            '</style></head><body>' .
            '<div class="header"><div><div class="title">Relevé de notes</div><div class="subtitle">' . htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) . ' — ' . htmlspecialchars($etudiant['matricule'] ?? '') . '</div></div>' .
            '<div><strong>Filière :</strong> ' . htmlspecialchars($etudiant['filiere_libelle'] ?? '') . '<br>' .
            '<strong>Promotion :</strong> ' . htmlspecialchars($etudiant['promotion_libelle'] ?? '') . '</div></div>';

        foreach ($semesters as $semester) {
            $label = htmlspecialchars('Semestre ' . $semester['semestre'] . ' - ' . $semester['annee_libelle']);
            $status = $semester['statut'];
            $badge = 'badge-warning';
            if ($status === 'validé') {
                $badge = 'badge-success';
            } elseif ($status === 'ajourné') {
                $badge = 'badge-danger';
            }
            $html .= '<div class="card"><div class="title">' . $label . '</div>' .
                '<div class="subtitle">Moyenne semestre : ' . number_format($semester['moyenne_semestre'], 2) . '/20 — Crédits : ' . $semester['credits'] . '/' . CREDITS_PAR_SEMESTRE . ' — <span class="badge ' . $badge . '">' . ucfirst($status) . '</span></div>';

            foreach ($semester['ues'] as $ue) {
                $ueStatus = $ue['valide'] ? 'validé' : ($ue['compense'] ? 'compensé' : 'ajourné');
                $ueBadge = $ue['valide'] ? 'badge-success' : ($ue['compense'] ? 'badge-warning' : 'badge-danger');
                $html .= '<div style="margin-bottom:16px"><strong>' . htmlspecialchars($ue['ue_code'] . ' — ' . $ue['ue_libelle']) . '</strong> (' . intval($ue['ue_credits']) . ' ECTS) <span class="badge ' . $ueBadge . '">' . ucfirst($ueStatus) . '</span></div>';
                $html .= '<table><thead><tr><th>EC</th><th>Note</th><th>Coef</th><th>Session</th></tr></thead><tbody>';
                foreach ($ue['ecs'] as $ec) {
                    foreach ($ec['notes'] as $note) {
                        $html .= '<tr><td>' . htmlspecialchars($note['ec_code'] . ' - ' . $note['ec_libelle']) . '</td>' .
                            '<td>' . number_format($note['valeur'], 2) . '</td>' .
                            '<td>' . number_format($note['ec_coefficient'], 2) . '</td>' .
                            '<td>' . htmlspecialchars($note['session']) . '</td></tr>';
                    }
                }
                $html .= '</tbody></table></div>';
            }
            $html .= '</div>';
        }

        $html .= '</body></html>';

        if (class_exists(\Mpdf\Mpdf::class)) {
            $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
            $mpdf->WriteHTML($html);
            return $mpdf->Output('', 'S');
        }

        return $html;
    }
}
