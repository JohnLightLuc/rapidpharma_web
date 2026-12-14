<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\Ui;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Activité de l'officine : chiffres, part de chaque membre et journal des actions (RG-11). */
class ActivityController extends Controller
{
    public const PERIODS = ['day' => 'Aujourd\'hui', 'week' => '7 jours', 'month' => '30 jours'];

    public const SECTIONS = ['kpis' => 'Indicateurs clés', 'chart' => 'Évolution des requêtes', 'members' => 'Activité par membre', 'journal' => 'Journal détaillé'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $period = $this->period($request);
        $filters = array_filter(['member' => (int) $request->get('member') ?: null, 'category' => $request->get('category')]);
        $journal = $this->api->get('activity/journal', $filters + ['page' => max(1, (int) $request->get('page', 1))]);

        return view('activity.index', [
            'a' => $this->api->get('activity', ['period' => $period])['data'], 'period' => $period,
            'journal' => $journal['data'], 'meta' => $journal['meta'], 'categories' => $journal['filters'],
            'member' => $filters['member'] ?? null, 'category' => array_key_exists($filters['category'] ?? '', $journal['filters']) ? $filters['category'] : null,
        ]);
    }

    /** Export : CSV (séparateur « ; », lisible par Excel) ou page à imprimer en PDF. */
    public function export(Request $request)
    {
        $data = $request->validate([
            'period' => ['required', 'in:'.implode(',', array_keys(self::PERIODS))],
            'format' => ['required', 'in:pdf,csv'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*' => ['in:'.implode(',', array_keys(self::SECTIONS))],
        ], ['sections.required' => 'Choisissez au moins une rubrique à exporter.']);
        $a = $this->api->get('activity', ['period' => $data['period']])['data'];
        $journal = in_array('journal', $data['sections'], true) ? $this->journalSince($a['from']) : [];
        $name = $request->user('officine')->pharmacy['name'];

        if ($data['format'] === 'pdf') {
            return view('activity.print', ['a' => $a, 'journal' => $journal, 'sections' => $data['sections'], 'periodLabel' => self::PERIODS[$data['period']], 'name' => $name]);
        }

        $rows = [['RapidPharma · '.$name, 'Activité · '.self::PERIODS[$data['period']], 'du '.Ui::day($a['from'], true).' au '.Ui::day($a['to'], true)]];
        if (in_array('kpis', $data['sections'], true)) {
            $f = $a['figures'];
            $rows = [...$rows, [], ['Indicateurs clés'], ['Codes remis', $f['codes']], ['Requêtes reçues', $f['requests']], ['Réponses', $f['responses']],
                ['Délai moyen de réponse', Ui::duration($f['answer_seconds'])], ['Patients orientés', $f['reservations']], ['Mises de côté retirées', $f['pickups']]];
        }
        if (in_array('chart', $data['sections'], true)) {
            $rows = [...$rows, [], ['Évolution des requêtes'], ['Tranche', 'Requêtes reçues', 'Répondues', 'Tout disponible', 'En partie', 'Indisponible', 'Délai moyen', 'Codes remis']];
            foreach ($a['chart'] as $bar) {
                $rows[] = [$bar['label'], $bar['value'], $bar['answered'] ?? '', $bar['all'] ?? '', $bar['partial'] ?? '', $bar['none'] ?? '', Ui::duration($bar['answer_seconds'] ?? null), $bar['codes'] ?? ''];
            }
        }
        if (in_array('members', $data['sections'], true)) {
            $rows = [...$rows, [], ['Activité par membre'], ['Membre', 'Rôle', 'Codes remis', 'Réponses', 'Délai moyen', 'Retraits', 'Messages', 'Articles']];
            foreach ($a['members'] as $m) {
                $rows[] = [$m['name'], Ui::role($m), $m['codes'], $m['responses'], Ui::duration($m['answer_seconds']), $m['pickups'], $m['messages'], $m['articles']];
            }
        }
        if ($journal) {
            $rows = [...$rows, [], ['Journal détaillé'], ['Date', 'Membre', 'Action', 'Détail', 'Appareil']];
            foreach ($journal as $l) {
                $rows[] = [Carbon::parse($l['at'])->timezone(config('app.timezone'))->format('d/m/Y H:i'), $l['member']['name'] ?? '', $l['action'], $l['details'] ?? $l['target'], $l['device']];
            }
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, 'activite-'.$data['period'].'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Lignes du journal depuis le début de la période (le journal arrive du plus récent au plus ancien). */
    private function journalSince(string $from): array
    {
        $rows = [];
        for ($page = 1; $page <= 25; $page++) {
            $list = $this->api->get('activity/journal', ['page' => $page]);
            foreach ($list['data'] as $line) {
                if ($line['at'] < $from) {
                    return $rows;
                }
                $rows[] = $line;
            }
            if ($page >= $list['meta']['last_page']) {
                break;
            }
        }

        return $rows;
    }

    private function period(Request $request): string
    {
        return array_key_exists($request->get('period'), self::PERIODS) ? $request->get('period') : 'week';
    }
}
