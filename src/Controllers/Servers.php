<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers;

class Servers extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'server-report', 'content' => $this->translate('Server report') ],
      [ 'url' => 'server-report/servers', 'content' => $this->translate('Servers') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:External:WaiBlue:ServerReport/Servers.twig');
  }
}
