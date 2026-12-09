<?php
declare(strict_types=1);

/**
 * Exemple autonome tc-lib-pdf 8.x : certificat + liste de participants avec en-tête et pied de page.
 * Usage (depuis la racine du projet) : php examples/pdf_exemple.php
 * Prérequis : composer install ET génération des polices (voir composer.json, script "tc-lib-pdf-fonts").
 */

use Com\Tecnick\Pdf\TextHAlign;
use Com\Tecnick\Pdf\TextVAlign;

require dirname(__DIR__) . '/vendor/autoload.php';

$polices = realpath(dirname(__DIR__) . '/vendor/tecnickcom/tc-lib-pdf-font/target/fonts');
if ($polices === false) {
    fwrite(STDERR, "Polices PDF absentes : lancez « composer run tc-lib-pdf-fonts ».\n");
    exit(1);
}
define('K_PATH_FONTS', $polices . '/');

/** PDF avec en-tête (titre + date) et pied de page (copyright + numéro de page) sur chaque page. */
final class DocumentPdf extends \Com\Tecnick\Pdf\Tcpdf
{
    private const MARGE = 10.0;
    private string $titreEntete = '';
    private string $copyright = '';

    public function setTextes(string $titre, string $copyright): void
    {
        $this->titreEntete = $titre;
        $this->copyright = $copyright;
    }

    public function defaultPageContent(int $pid = -1): string
    {
        if ($pid < 0) {
            $pid = $this->page->getPageId();
        }
        if ($this->defaultfont === null) {
            $this->defaultfont = $this->font->insert($this->pon, 'helvetica', '', 9);
        }
        $page = $this->page->getPage($pid);
        $largeur = $page['width'] - 2 * self::MARGE;
        $bas = $page['height'] - self::MARGE - 10.0;
        $trait = ['lineWidth' => 0.25, 'lineCap' => 'butt', 'lineJoin' => 'miter',
                  'dashArray' => [], 'dashPhase' => 0, 'lineColor' => '#555555'];

        $out = $this->graph->getStartTransform() . $this->defaultfont['out'] . $this->color->getPdfColor('#1a3a6b');
        $out .= $this->getTextCell($this->titreEntete, self::MARGE, self::MARGE, $largeur * 0.7, 10.0, 0, 0,
            TextVAlign::Center, TextHAlign::Left);
        $out .= $this->color->getPdfColor('#555555');
        $out .= $this->getTextCell(date('d/m/Y'), self::MARGE + $largeur * 0.7, self::MARGE, $largeur * 0.3, 10.0, 0, 0,
            TextVAlign::Center, TextHAlign::Right);
        $out .= $this->graph->getLine(self::MARGE, self::MARGE + 10.0, self::MARGE + $largeur, self::MARGE + 10.0, $trait);
        $out .= $this->graph->getLine(self::MARGE, $bas, self::MARGE + $largeur, $bas, $trait);
        $out .= $this->getTextCell($this->copyright . ' – page ' . ($pid + 1), self::MARGE, $bas, $largeur, 10.0, 0, 0,
            TextVAlign::Center, TextHAlign::Center);

        return $out . $this->graph->getStopTransform();
    }
}

function nouveauPdf(string $titre): DocumentPdf
{
    $pdf = new DocumentPdf();
    $pdf->setCreator('Gestionnaire d\'événements');
    $pdf->setTitle($titre);
    $pdf->setTextes('Gestionnaire d\'événements universitaires', '© Polytech Lyon');
    $pdf->enableDefaultPageContent();

    return $pdf;
}

/** Certificat : une page, texte centré. */
function certificat(string $nom, string $evenement, string $date): string
{
    $pdf = nouveauPdf('Certificat de participation');
    $police = $pdf->font->insert($pdf->pon, 'helvetica', '', 14);
    $pdf->addPage();
    $pdf->page->addContent($police['out']);
    $html = '<h1 style="text-align:center">Certificat de participation</h1>'
          . '<p style="text-align:center">Nous certifions que</p>'
          . '<h2 style="text-align:center">' . htmlspecialchars($nom, ENT_QUOTES) . '</h2>'
          . '<p style="text-align:center">a participé à l\'événement</p>'
          . '<h2 style="text-align:center">' . htmlspecialchars($evenement, ENT_QUOTES) . '</h2>'
          . '<p style="text-align:center">le ' . htmlspecialchars($date, ENT_QUOTES) . '</p>';
    $pdf->addHTMLCell(html: $html, posx: 20, posy: 50, width: 170);

    return $pdf->getOutPDFString();
}

/** Liste de participants : tableau HTML, plusieurs pages si nécessaire. */
function listeParticipants(string $evenement, array $participants): string
{
    $pdf = nouveauPdf('Participants – ' . $evenement);
    $police = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
    $pdf->addPage(['margin' => ['PL' => 10.0, 'PR' => 10.0, 'CT' => 25.0, 'CB' => 25.0]]);
    $pdf->page->addContent($police['out']);
    $lignes = '';
    foreach ($participants as $p) {
        $lignes .= '<tr><td>' . htmlspecialchars($p['nom'], ENT_QUOTES) . '</td><td>'
                 . htmlspecialchars($p['email'], ENT_QUOTES) . '</td><td>'
                 . htmlspecialchars($p['date'], ENT_QUOTES) . '</td></tr>';
    }
    $html = '<h2>Participants – ' . htmlspecialchars($evenement, ENT_QUOTES) . '</h2>'
          . '<table border="1" cellpadding="4"><tr><th><b>Nom</b></th><th><b>E-mail</b></th><th><b>Inscription</b></th></tr>'
          . $lignes . '</table>';
    $pdf->addHTMLCell(html: $html, posx: 10, posy: 25, width: 190);

    return $pdf->getOutPDFString();
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $dossier = dirname(__DIR__) . '/storage/pdf';
    is_dir($dossier) || mkdir($dossier, 0775, true);
    file_put_contents($dossier . '/certificat.pdf', certificat('Zoë Ñandú', 'Journée portes ouvertes', '12/03/2027'));
    $faux = [];
    for ($i = 1; $i <= 60; $i++) {
        $faux[] = ['nom' => "Étudiant $i", 'email' => "etudiant$i@univ.example", 'date' => '01/03/2027'];
    }
    file_put_contents($dossier . '/participants.pdf', listeParticipants('Journée portes ouvertes', $faux));
    echo "OK : storage/pdf/certificat.pdf et storage/pdf/participants.pdf\n";
}
