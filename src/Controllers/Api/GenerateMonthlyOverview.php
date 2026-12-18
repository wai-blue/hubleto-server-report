<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers\Api;

use Hubleto\App\Community\Documents\Generator;
use Hubleto\App\External\WaiBlue\ServerReport\Models\Server;
use Hubleto\App\External\WaiBlue\ServerReport\Services\DefaultData;
use Hubleto\App\External\WaiBlue\ServerReport\Services\Reporting;

/**
 * Generates the PDF monthly overview of a server with Documents\Generator (the same principle as the invoices).
 * Activities and health history in the overview are of the given month (see Reporting::buildServerReportVars()).
 * Each month has its own document of the server, named "Monthly server overview <server> <month> <year>". Each generated
 * overview is a new version of that document, with the month and the year in its notes. Server.id_document is the latest document.
 */
class GenerateMonthlyOverview extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  public array $parameters = [
    'idServer' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the server.'],
    'year' => ['type' => 'integer', 'required' => true, 'description' => 'Year of the overview, e.g. 2026.'],
    'month' => ['type' => 'integer', 'required' => true, 'description' => 'Month of the overview (1 - 12). The month must not be in the future.'],
  ];

  /**
   * Generates the overview.
   *
   * @return array{status: string, message?: string, idDocument?: int, file?: string}
   */
  public function renderJson(): array
  {
    $idServer = $this->router()->urlParamAsInteger('idServer');
    $year = $this->router()->urlParamAsInteger('year');
    $month = $this->router()->urlParamAsInteger('month');

    if ($year < 2000 || $month < 1 || $month > 12 || sprintf('%04d-%02d', $year, $month) > date('Y-m')) {
      return ['status' => 'error', 'message' => $this->translate('Select a valid year and month, not in the future.')];
    }

    try {
      /** @var Server $mServer */
      $mServer = $this->getModel(Server::class);
      $t = $mServer->table;

      // reading through prepareReadQuery() checks that the current user may see the server
      $server = $mServer->record->prepareReadQuery()->where($t . '.id', $idServer)->first();
      if (!$server) return ['status' => 'error', 'message' => $this->translate('Server was not found or you have no access to it.')];

      /** @var DefaultData $defaultData */
      $defaultData = $this->getService(DefaultData::class);
      $defaultData->ensure();

      // the template selected in the server, otherwise the newest template of the monthly overview
      // (created by the template builder, or the default one by ensure() above)
      $idTemplate = (int) $server->id_template;
      if ($idTemplate <= 0) $idTemplate = $defaultData->getReportTemplateId();
      if ($idTemplate <= 0) return ['status' => 'error', 'message' => $this->translate('Template of the monthly overview was not found.')];

      /** @var Generator $generator */
      $generator = $this->getService(Generator::class);

      /** @var Reporting $reporting */
      $reporting = $this->getService(Reporting::class);

      $period = sprintf('%04d-%02d', $year, $month);
      $periodLabel = $reporting->monthLabel($year, $month);
      $documentName = $this->translate('Monthly server overview') . ' ' . $server->name . ' ' . $periodLabel;
      $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $server->name)), '-');
      $file = 'monthly-overview-' . ($slug === '' ? 'server' : $slug) . '-' . $period . '-' . date('Ymd-His') . '.pdf';

      // the same as Generator::getPreviewVars(), only with the period of the overview
      $vars = $reporting->buildServerReportVars($idServer, $year, $month);
      $vars['hubleto'] = $generator;
      $vars['user'] = $this->authProvider()->getUser();
      $vars['now'] = date('Y-m-d H:i:s');

      $idDocument = $generator->generatePdfDocumentFromTemplate($documentName, Server::class, $idServer, $idTemplate, $file, $vars, true, true, $periodLabel);

      if ($idDocument > 0) {
        $mServer->record->where($t . '.id', $idServer)->update([
          'id_document' => $idDocument,
          'pdf' => $file,
        ]);
      }
    } catch (\Throwable $e) {
      return ['status' => 'error', 'message' => $e->getMessage()];
    }

    return ['status' => 'success', 'idDocument' => $idDocument, 'file' => $file];
  }
}
