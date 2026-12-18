<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers;

class ActivityReports extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'server-report', 'content' => $this->translate('Server report') ],
      [ 'url' => '', 'content' => $this->translate('Activity reports') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:External:WaiBlue:ServerReport/ActivityReports.twig');
  }
}
