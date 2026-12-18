<?php

namespace Hubleto\App\External\WaiBlue\ServerReport;

/**
 * Routes of the Server report app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Server report app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('server-report/servers', Controllers\Servers::class);
    $this->router()->crud('server-report/providers', Controllers\Providers::class);
    $this->router()->crud('server-report/datacenters', Controllers\Datacenters::class);
    $this->router()->crud('server-report/tags', Controllers\Tags::class);
    $this->router()->crud('server-report/server-has-tags', Controllers\ServerHasTags::class);
    $this->router()->crud('server-report/stack', Controllers\StackItems::class);
    $this->router()->crud('server-report/health', Controllers\HealthStatuses::class);
    $this->router()->crud('server-report/activity-templates', Controllers\ActivityTemplates::class);
    $this->router()->crud('server-report/activities', Controllers\ServerActivities::class);
    $this->router()->crud('server-report/reports', Controllers\ActivityReports::class);

    $this->router()->get([
      '/^server-report\/?$/' => Controllers\Home::class,
      '/^server-report\/settings\/?$/' => Controllers\Settings::class,
      '/^server-report\/planner\/?$/' => Controllers\Planner::class,
      '/^server-report\/monthly-overview-template\/?$/' => Controllers\MonthlyOverviewTemplate::class,

      '/^server-report\/board\/health-overview\/?$/' => Controllers\Boards\HealthOverview::class,
      '/^server-report\/board\/health-detail\/?$/' => Controllers\Boards\HealthDetail::class,

      '/^server-report\/api\/get-server-overview\/?$/' => Controllers\Api\GetServerOverview::class,
      '/^server-report\/api\/generate-monthly-overview\/?$/' => Controllers\Api\GenerateMonthlyOverview::class,
      '/^server-report\/api\/create-monthly-overview-template\/?$/' => Controllers\Api\CreateMonthlyOverviewTemplate::class,
      '/^server-report\/api\/get-planner-data\/?$/' => Controllers\Api\GetPlannerData::class,
      '/^server-report\/api\/plan-activities\/?$/' => Controllers\Api\PlanActivities::class,
      '/^server-report\/api\/log-activity\/?$/' => Controllers\Api\LogActivity::class,
      '/^server-report\/api\/create-report-from-activity\/?$/' => Controllers\Api\CreateReportFromActivity::class,
    ]);
  }

}
