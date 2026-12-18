<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers;

class Providers extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'server-report', 'content' => $this->translate('Server report') ],
      [ 'url' => '', 'content' => $this->translate('Hardware providers') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:External:WaiBlue:ServerReport/Providers.twig');
  }
}
