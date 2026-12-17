<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Integrations;

use Hubleto\App\External\WaiBlue\ServerReport\Controllers\Boards\HealthDetail;
use Hubleto\App\External\WaiBlue\ServerReport\Controllers\Boards\HealthOverview;

/**
 * Boards of the Server report app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the Dashboards app.
   *
   * @param \Hubleto\Erp\App $app The Server report app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Dashboards\Services\Integrations */
    $boards = $this->getService(\Hubleto\App\Community\Dashboards\Services\Integrations::class);
    $boards->addBoard($this->app, $this->app->translate('Servers: health overview'), 'server-report/board/health-overview', HealthOverview::class);
    $boards->addBoard($this->app, $this->app->translate('Servers: detailed health and activities'), 'server-report/board/health-detail', HealthDetail::class);
  }

}
