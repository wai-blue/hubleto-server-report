<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers;

use Hubleto\App\External\WaiBlue\ServerReport\Services\OverviewTemplateBuilder;

/**
 * Template builder of the monthly server overview (component ServerReportMonthlyOverviewTemplate).
 */
class MonthlyOverviewTemplate extends \Hubleto\Erp\Controller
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
      [ 'url' => 'server-report/monthly-overview-template', 'content' => $this->translate('Template of the monthly overview') ],
    ]);
  }

  /**
   * Prepares the view: default options of the builder and the existing templates.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();

    /** @var OverviewTemplateBuilder $builder */
    $builder = $this->getService(OverviewTemplateBuilder::class);

    $this->viewParams['defaultOptions'] = $builder->defaultOptions();
    $this->viewParams['templates'] = $builder->getTemplates();
    $this->setView('@Hubleto:App:External:WaiBlue:ServerReport/MonthlyOverviewTemplate.twig');
  }

}
