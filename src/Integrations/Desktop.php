<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Integrations;

use Hubleto\App\External\WaiBlue\ServerReport\Models\HealthStatus;
use Hubleto\App\External\WaiBlue\ServerReport\Services\Counter;

/**
 * Integration of the Server report app with the Desktop app: items of the app menu, the second sidebar, the badge number in the sidebar and alerts. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Server report app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'server-report/board/health-overview', 'title' => $this->app->translate('Servers: dashboard'), 'icon' => 'fas fa-heart-pulse'],
      ['url' => 'server-report/servers', 'title' => $this->app->translate('Servers'), 'icon' => 'fas fa-server'],
      ['url' => 'server-report/planner', 'title' => $this->app->translate('Server activity planner'), 'icon' => 'fas fa-calendar-check'],
      ['url' => 'server-report/reports', 'title' => $this->app->translate('Server activity reports'), 'icon' => 'fas fa-file-lines'],
    ];
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    /** @var Counter $counter */
    $counter = $this->getService(Counter::class);

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('server-report/servers', 'fas fa-server', 'Servers', $counter->criticalServers()) . '
        ' . $this->app->secondSidebarButton('server-report/board/health-overview', 'fas fa-heart-pulse', 'Dashboard') . '
        ' . $this->app->secondSidebarButton('server-report/board/health-detail', 'fas fa-gauge-high', 'Detailed dashboard') . '
        ' . $this->app->secondSidebarButton('server-report/planner', 'fas fa-calendar-check', 'Planner') . '
        ' . $this->app->secondSidebarButton('server-report/activities', 'fas fa-list-check', 'Planned activities', $counter->overdueActivities()) . '
        ' . $this->app->secondSidebarButton('server-report/reports', 'fas fa-file-lines', 'Activity reports') . '
        ' . $this->app->secondSidebarButton('calendar?show=server-report', 'fas fa-calendar-days', 'Calendar') . '
        ' . $this->app->secondSidebarButton('server-report/health', 'fas fa-notes-medical', 'Health history') . '
        ' . $this->app->secondSidebarButton('server-report/stack', 'fas fa-layer-group', 'Application stack') . '
        ' . $this->app->secondSidebarButton('server-report/providers', 'fas fa-truck-field', 'Hardware providers') . '
        ' . $this->app->secondSidebarButton('server-report/datacenters', 'fas fa-building', 'Datacenters') . '
        ' . $this->app->secondSidebarButton('server-report/activity-templates', 'fas fa-clipboard-list', 'Typical activities') . '
        ' . $this->app->secondSidebarButton('server-report/settings', 'fas fa-cog', 'Settings') . '
      </div>
    ';
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar. Called by the Desktop app.
   *
   * @return int
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter $counter */
    $counter = $this->getService(Counter::class);
    return $counter->criticalServers() + $counter->staleServers() + $counter->overdueActivities();
  }

  /**
   * Renders alerts of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderAlerts(): string
  {
    /** @var Counter $counter */
    $counter = $this->getService(Counter::class);

    $critical = $counter->criticalServers();
    $stale = $counter->staleServers();
    $overdue = $counter->overdueActivities();

    $criticalUrl = $this->env()->projectUrl . '/server-report/servers?filters%5BfServerHealth%5D%5B0%5D=' . HealthStatus::OVERALL_CRITICAL
      . '&filters%5BfServerHealth%5D%5B1%5D=' . HealthStatus::OVERALL_DOWN . '&filters%5BfServerClosed%5D%5B0%5D=0';

    return
      ($critical > 0 ? '
        <a href="' . $criticalUrl . '">'
          . $critical . ' ' . $this->app->translate('servers are in critical state or down')
        . '</a><br/>
      ' : '')
      . ($stale > 0 ? '
        <a href="' . $this->env()->projectUrl . '/server-report/board/health-detail">'
          . $stale . ' ' . $this->app->translate('servers have no recent health check')
        . '</a><br/>
      ' : '')
      . ($overdue > 0 ? '
        <a href="' . $this->env()->projectUrl . '/server-report/activities?filters%5BfActivityWhen%5D%5B0%5D=1">'
          . $overdue . ' ' . $this->app->translate('planned server activities are overdue')
        . '</a><br/>
      ' : '')
    ;
  }

}
