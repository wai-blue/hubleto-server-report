<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Integrations;

use Hubleto\App\External\WaiBlue\ServerReport\Services\DefaultData;
use Hubleto\App\External\WaiBlue\ServerReport\Workflow as AppWorkflow;

/**
 * Workflows of the Server report app (Workflow app). Initialized by the Workflow app when it needs it.
 */
class Workflow extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers workflow groups of the app in the Workflow app.
   *
   * @param \Hubleto\Erp\App $app The Server report app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Workflow\Services\Integrations */
    $workflowIntegrations = $this->getService(\Hubleto\App\Community\Workflow\Services\Integrations::class);
    $workflowIntegrations->addWorkflowGroup($this->app, DefaultData::WORKFLOW_GROUP, AppWorkflow::class);
  }

}
