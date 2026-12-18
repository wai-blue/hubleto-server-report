<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers;

use Hubleto\App\External\WaiBlue\ServerReport\Services\Overview;

/**
 * Home of the app (route `server-report`): square buttons leading to the parts of the app.
 */
class Home extends \Hubleto\Erp\Controller
{

  /**
   * Returns the breadcrumbs of the view.
   *
   * @return array
   */
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'server-report', 'content' => $this->translate('Server report') ],
    ]);
  }

  /**
   * Prepares the view.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();

    /** @var Overview $overview */
    $overview = $this->getService(Overview::class);

    $idUser = $overview->resolveUserId($this->router()->urlParamAsString('userEmail'));

    $data = $overview->buildHealthOverview($idUser);
    $this->viewParams['servers'] = $data['servers'];
    $this->viewParams['summary'] = $data['summary'];
    $this->viewParams['total'] = $data['total'];

    $this->setView('@Hubleto:App:External:WaiBlue:ServerReport/Home.twig');
  }

}
